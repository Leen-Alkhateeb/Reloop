const panel = document.querySelector('[data-hub-map-panel]');
const mapElement = panel?.querySelector('[data-hub-map]');
const statusElement = panel?.querySelector('[data-hub-location-status]');
const locationButton = panel?.querySelector('[data-use-my-location]');
const searchInput = document.querySelector('[data-hub-search]');
const searchEmpty = document.querySelector('[data-hub-search-empty]');

if (panel && mapElement && statusElement && locationButton) {
    const hubs = JSON.parse(mapElement.dataset.hubs || '[]');
    const markers = new Map();
    const cards = [...document.querySelectorAll('[data-hub-card]')];
    let map;
    let Leaflet;
    let userMarker;
    let pendingPosition;

    const showStatus = (message) => {
        statusElement.textContent = message;
    };

    const filterHubCards = () => {
        const query = searchInput?.value.trim().toLocaleLowerCase(document.documentElement.lang) || '';
        let visibleCount = 0;

        cards.forEach((card) => {
            const matches = card.textContent.toLocaleLowerCase(document.documentElement.lang).includes(query);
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

    (async () => {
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
    })();
}
