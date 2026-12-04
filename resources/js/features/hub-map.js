const panel = document.querySelector('[data-hub-map-panel]');
const mapElement = panel?.querySelector('[data-hub-map]');
const statusElement = panel?.querySelector('[data-hub-location-status]');
const locationButton = panel?.querySelector('[data-use-my-location]');
const searchInput = document.querySelector('[data-hub-search]');
const searchEmpty = document.querySelector('[data-hub-search-empty]');
const cityFilter = document.querySelector('[data-hub-city-filter]');
const openFilter = document.querySelector('[data-hub-open-filter]');
const mapPanel = document.querySelector('[data-hub-map-panel-view]');
const listPanel = document.querySelector('[data-hub-list-panel]');

if (panel && mapElement && statusElement && locationButton) {
    const hubs = JSON.parse(mapElement.dataset.hubs || '[]');
    const markers = new Map();
    const cards = [...document.querySelectorAll('[data-hub-card]')];
    let map;
    let Leaflet;
    let userMarker;
    let pendingPosition;
    let mapLoading;

    const dayIndex = { sun: 0, mon: 1, tue: 2, wed: 3, thu: 4, fri: 5, sat: 6 };
    const openAt = (schedule, now = new Date()) => {
        const match = schedule?.match(/(Sun|Mon|Tue|Wed|Thu|Fri|Sat)(?:\s*[-–]\s*(Sun|Mon|Tue|Wed|Thu|Fri|Sat))?\s+(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})/i);
        if (!match) return null;
        const startDay = dayIndex[match[1].slice(0, 3).toLowerCase()];
        const endDay = dayIndex[(match[2] || match[1]).slice(0, 3).toLowerCase()];
        const day = now.getDay();
        const dayMatches = startDay <= endDay ? day >= startDay && day <= endDay : day >= startDay || day <= endDay;
        const toMinutes = (value) => { const [hour, minute] = value.split(':').map(Number); return hour * 60 + minute; };
        const current = now.getHours() * 60 + now.getMinutes();
        const from = toMinutes(match[3]);
        const until = toMinutes(match[4]);
        return dayMatches && (from <= until ? current >= from && current < until : current >= from || current < until);
    };

    const cityNames = [...new Set(cards.map((card) => card.dataset.hubCity).filter(Boolean))].sort((a, b) => a.localeCompare(b));
    cityNames.forEach((city) => {
        const option = document.createElement('option'); option.value = city.toLocaleLowerCase(); option.textContent = city; cityFilter?.append(option);
    });
    cards.forEach((card) => {
        const badge = card.querySelector('[data-hub-open-status]');
        const isOpen = openAt(card.dataset.hubHours);
        card.dataset.isOpen = isOpen === null ? 'unknown' : String(isOpen);
        if (badge) {
            badge.textContent = isOpen === null ? 'Hours unavailable' : isOpen ? 'Open now' : 'Closed';
            badge.classList.add(isOpen ? 'is-open' : isOpen === false ? 'is-closed' : 'is-unknown');
        }
    });

    const showStatus = (message) => {
        statusElement.textContent = message;
    };

    const filterHubCards = () => {
        const query = searchInput?.value.trim().toLocaleLowerCase(document.documentElement.lang) || '';
        const selectedCity = cityFilter?.value || '';
        let visibleCount = 0;

        cards.forEach((card) => {
            const matches = card.textContent.toLocaleLowerCase(document.documentElement.lang).includes(query)
                && (!selectedCity || card.dataset.hubCity.toLocaleLowerCase() === selectedCity)
                && (!openFilter?.checked || card.dataset.isOpen === 'true');
            card.hidden = !matches;
            visibleCount += Number(matches);
        });

        if (searchEmpty) {
            searchEmpty.hidden = visibleCount > 0;
            searchEmpty.classList.toggle('hidden', visibleCount > 0);
        }
    };

    const showHub = (hubId) => {
        const marker = markers.get(String(hubId));
        const card = cards.find((element) => element.dataset.hubCard === String(hubId));

        if (card?.hidden && searchInput) {
            searchInput.value = '';
            filterHubCards();
        }

        if (marker && map) {
            map.setView(marker.getLatLng(), Math.max(map.getZoom(), 13));
            marker.openPopup();
        }

        if (card) {
            card.scrollIntoView({
                block: 'nearest',
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            });
            card.focus({ preventScroll: true });
        }
    };

    const displayUserPosition = (position) => {
        if (!map || !Leaflet) {
            pendingPosition = position;
            return;
        }

        const coordinates = [position.latitude, position.longitude];
        userMarker?.remove();
        userMarker = Leaflet.circleMarker(coordinates, {
            radius: 9,
            color: '#ffffff',
            weight: 3,
            fillColor: '#2563eb',
            fillOpacity: 1,
        }).addTo(map);
        userMarker.bindPopup(panel.dataset.locationMarker);

        if (!hubs.length) {
            map.setView(coordinates, 13);
            showStatus(panel.dataset.locationNoHubs);
            return;
        }

        const radians = (degrees) => degrees * Math.PI / 180;
        const distanceKm = (hub) => {
            const latitudeDelta = radians(hub.latitude - position.latitude);
            const longitudeDelta = radians(hub.longitude - position.longitude);
            const value = Math.min(1, Math.max(0,
                Math.sin(latitudeDelta / 2) ** 2
                + Math.cos(radians(position.latitude))
                * Math.cos(radians(hub.latitude))
                * Math.sin(longitudeDelta / 2) ** 2,
            ));

            return 6371 * 2 * Math.atan2(Math.sqrt(value), Math.sqrt(1 - value));
        };
        const sortedHubs = hubs.map((hub) => ({ hub, distance: distanceKm(hub) }))
            .sort((first, second) => first.distance - second.distance);
        const cardById = new Map(cards.map((card) => [card.dataset.hubCard, card]));
        const sortedCardIds = new Set();
        const sortedCards = [];

        sortedHubs.forEach(({ hub, distance }, index) => {
            const card = cardById.get(String(hub.id));

            if (!card) {
                return;
            }

            sortedCardIds.add(String(hub.id));
            sortedCards.push(card);

            const nearestLabel = card.querySelector('[data-hub-nearest]');
            const distanceLabel = card.querySelector('[data-hub-distance]');
            if (nearestLabel) {
                nearestLabel.hidden = index !== 0;
                nearestLabel.classList.toggle('hidden', index !== 0);
            }
            card.classList.toggle('is-nearest', index === 0);

            if (distanceLabel) {
                const formattedDistance = new Intl.NumberFormat(document.documentElement.lang, {
                    maximumFractionDigits: 1,
                }).format(distance);
                distanceLabel.textContent = panel.dataset.distanceTemplate
                    .replace('__DISTANCE__', formattedDistance);
            }
        });

        const cardList = cards[0]?.parentElement;
        const cardsWithoutCoordinates = cards.filter((card) => !sortedCardIds.has(card.dataset.hubCard));
        cardList?.append(...sortedCards, ...cardsWithoutCoordinates);

        const nearestHub = sortedHubs[0]?.hub;
        if (nearestHub) {
            const nearestCoordinates = [nearestHub.latitude, nearestHub.longitude];
            map.fitBounds(Leaflet.latLngBounds([coordinates, nearestCoordinates]), {
                padding: [32, 32],
                maxZoom: 13,
            });
        } else {
            map.setView(coordinates, 13);
        }
        userMarker.openPopup();
        showStatus(panel.dataset.locationSorted);
    };

    searchInput?.addEventListener('input', filterHubCards);
    cityFilter?.addEventListener('change', filterHubCards);
    openFilter?.addEventListener('change', filterHubCards);
    document.querySelectorAll('[data-hub-view]').forEach((button) => button.addEventListener('click', () => {
        const showMap = button.dataset.hubView === 'map';
        mapPanel?.classList.toggle('hidden', !showMap);
        listPanel?.classList.toggle('hidden', showMap);
        document.querySelectorAll('[data-hub-view]').forEach((toggle) => {
            const active = toggle === button;
            toggle.setAttribute('aria-pressed', String(active));
            toggle.classList.toggle('is-active', active);
        });
        if (showMap) {
            if (!map && !mapLoading) mapLoading = initializeMap();
            if (map) setTimeout(() => map.invalidateSize(), 0);
        }
    }));

    document.querySelectorAll('[data-hub-select]').forEach((button) => {
        button.addEventListener('click', () => showHub(button.dataset.hubSelect));
    });

    locationButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            showStatus(panel.dataset.locationNotSupported);
            return;
        }

        locationButton.disabled = true;
        showStatus(panel.dataset.locationPending);
        try {
            navigator.geolocation.getCurrentPosition(
                ({ coords }) => {
                    locationButton.disabled = false;
                    displayUserPosition({ latitude: coords.latitude, longitude: coords.longitude });
                },
                (error) => {
                    locationButton.disabled = false;
                    const message = error.code === 1
                        ? panel.dataset.locationDenied
                        : error.code === 3
                            ? panel.dataset.locationTimeout
                            : panel.dataset.locationUnavailable;
                    showStatus(message);
                },
                { enableHighAccuracy: false, maximumAge: 60000, timeout: 10000 },
            );
        } catch (error) {
            locationButton.disabled = false;
            console.error('Unable to request the current location.', error);
            showStatus(panel.dataset.locationUnavailable);
        }
    });

    const initializeMap = async () => {
        try {
            const leafletModule = await import('leaflet');
            Leaflet = leafletModule.default;
            await import('leaflet/dist/leaflet.css');

            map = Leaflet.map(mapElement, { scrollWheelZoom: false });
            const tiles = Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            tiles.on('tileerror', () => showStatus(panel.dataset.mapUnavailable));

            hubs.forEach((hub) => {
                const popup = document.createElement('div');
                const name = document.createElement('strong');
                const address = document.createElement('p');
                const hours = document.createElement('p');
                name.textContent = hub.name;
                address.textContent = `${hub.address}, ${hub.city}`;
                hours.textContent = hub.hours || '';
                popup.append(name, address, hours);

                const marker = Leaflet.circleMarker([hub.latitude, hub.longitude], {
                    radius: 9,
                    color: '#171923',
                    weight: 2,
                    fillColor: '#a3e635',
                    fillOpacity: 1,
                }).addTo(map).bindPopup(popup);
                marker.on('click', () => showHub(hub.id));
                markers.set(String(hub.id), marker);
            });

            if (hubs.length === 1) {
                map.setView([hubs[0].latitude, hubs[0].longitude], 13);
            } else if (hubs.length > 1) {
                map.fitBounds(Leaflet.latLngBounds(hubs.map((hub) => [hub.latitude, hub.longitude])), {
                    padding: [24, 24],
                    maxZoom: 13,
                });
            } else {
                map.setView([0, 0], 2);
            }

            if (pendingPosition) {
                const position = pendingPosition;
                pendingPosition = null;
                displayUserPosition(position);
            }
        } catch (error) {
            console.error('Unable to load the hub map.', error);
            mapElement.textContent = panel.dataset.mapUnavailable;
            mapElement.classList.add('hub-map-load-error');
            showStatus(panel.dataset.mapUnavailable);
        }
    };
}
