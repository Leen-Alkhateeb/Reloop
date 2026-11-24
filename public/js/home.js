(() => {
    // صور بديلة للأجهزة إذا تعذر تحميل الصور المحلية.
    window.reloopDevicePhotos = {
        phone: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=1000&q=72',
        laptop: 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=1000&q=72',
        tablet: 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=1000&q=72',
        router: 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?auto=format&fit=crop&w=1000&q=72',
        tv: 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?auto=format&fit=crop&w=1000&q=72',
        monitor: 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=1000&q=72',
        camera: 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=1000&q=72',
        gaming: 'https://images.unsplash.com/photo-1486572788966-cfd3df1f5b42?auto=format&fit=crop&w=1000&q=72',
        console: 'https://images.unsplash.com/photo-1486572788966-cfd3df1f5b42?auto=format&fit=crop&w=1000&q=72',
        headphones: 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=1000&q=72',
        cables: 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=1000&q=72',
        accessories: 'https://images.unsplash.com/photo-1498049794561-7780e7231661?auto=format&fit=crop&w=1000&q=72',
        battery: 'https://images.unsplash.com/photo-1609592806596-b43bada2f90b?auto=format&fit=crop&w=1000&q=72',
        default: 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1000&q=72',
    };

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const heroStage = document.getElementById('hero-stage');

    // تبديل صور الهيرو صورةً بعد صورة.
    if (heroStage && !reduceMotion) {
        const layers = [...heroStage.querySelectorAll('[data-hero-layer]')];
        const sourceCards = [...document.querySelectorAll(
            '.device-marquee-group:not([aria-hidden="true"]) .device-ticker-card'
        )];

        const heroName = document.querySelector('[data-hero-name]');
        const heroIcon = document.querySelector('[data-hero-icon]');
        const heroCurrent = document.querySelector('[data-hero-current]');
        const heroProgress = document.querySelector('[data-hero-progress]');

        if (layers.length === 2 && sourceCards.length > 1) {
            let currentIndex = 0;
            let activeLayer = layers.findIndex((layer) =>
                layer.classList.contains('is-active')
            );
            let timerId = null;
            let paused = false;

            if (activeLayer < 0) activeLayer = 0;

            function getPhoto(index) {
                const card = sourceCards[index];
                const image = card?.querySelector('img');
                const name =
                    card?.querySelector('.device-ticker-title')
                        ?.textContent?.trim() || 'Featured device';
                const icon =
                    card?.querySelector('.device-ticker-photo .material-symbols-outlined')
                        ?.textContent?.trim() || 'devices';
                const slug = image?.dataset.deviceSlug || 'default';
                const fallback =
                    image?.dataset.fallbackImage ||
                    window.reloopDevicePhotos[slug] ||
                    window.reloopDevicePhotos.default;

                const loadedImage =
                    image?.complete && image.naturalWidth > 0
                        ? image.currentSrc || image.src
                        : '';

                return {
                    name,
                    icon,
                    slug,
                    fallback,
                    src: loadedImage || fallback,
                };
            }

            function updateLabel(photo, index) {
                if (heroName) heroName.textContent = photo.name;
                if (heroIcon) heroIcon.textContent = photo.icon;

                if (heroCurrent) {
                    heroCurrent.textContent = String(index + 1).padStart(2, '0');
                }

                if (heroProgress) {
                    heroProgress.style.width =
                        `${((index + 1) / sourceCards.length) * 100}%`;
                }
            }

            function showPhoto(index) {
                const photo = getPhoto(index);
                const nextLayerIndex = activeLayer === 0 ? 1 : 0;
                const nextLayer = layers[nextLayerIndex];
                const preloader = new Image();

                preloader.decoding = 'async';

                preloader.onload = () => {
                    nextLayer.src = preloader.src;
                    nextLayer.alt = photo.name;
                    nextLayer.dataset.deviceSlug = photo.slug;
                    nextLayer.dataset.fallbackImage = photo.fallback;
                    nextLayer.removeAttribute('aria-hidden');
                    nextLayer.classList.add('is-active');

                    layers[activeLayer].classList.remove('is-active');
                    layers[activeLayer].setAttribute('aria-hidden', 'true');

                    activeLayer = nextLayerIndex;
                    currentIndex = index;
                    updateLabel(photo, index);
                };

                preloader.onerror = () => {
                    const defaultImage = window.reloopDevicePhotos.default;

                    if (preloader.src !== defaultImage) {
                        preloader.src = defaultImage;
                    }
                };

                preloader.src = photo.src;
            }

            function showNextPhoto() {
                const nextIndex = (currentIndex + 1) % sourceCards.length;
                showPhoto(nextIndex);
            }

            function startRotation() {
                window.clearInterval(timerId);

                if (!paused) {
                    timerId = window.setInterval(showNextPhoto, 5200);
                }
            }

            // تحميل الصورة التالية مسبقًا لتقليل وقت الانتظار.
            const nextPhoto = getPhoto((currentIndex + 1) % sourceCards.length);
            const warmImage = new Image();
            warmImage.src = nextPhoto.src;

            heroStage.addEventListener('mouseenter', () => {
                paused = true;
                window.clearInterval(timerId);
            });

            heroStage.addEventListener('mouseleave', () => {
                paused = false;
                startRotation();
            });

            startRotation();
        }
    }

    // إيقاف شريط الفئات عند التنقل إليه بلوحة المفاتيح.
    const categoryStrip = document.querySelector('.device-marquee');
    const categoryTrack = categoryStrip?.querySelector('.device-track');

    if (categoryStrip && categoryTrack) {
        categoryStrip.addEventListener('focusin', () => {
            categoryTrack.style.animationPlayState = 'paused';
        });

        categoryStrip.addEventListener('focusout', () => {
            categoryTrack.style.animationPlayState = '';
        });
    }

    // جعل بطاقات التقييم قابلة للتفاعل بالنقر.
    document
        .querySelectorAll('[data-review-stack] .review-card')
        .forEach((card) => {
            card.addEventListener('click', () => card.focus());
        });
})();