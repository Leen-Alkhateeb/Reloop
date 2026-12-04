const videos = [...document.querySelectorAll('video[data-lazy-video]')];

const loadVideo = (video) => {
    if (video.dataset.lazyLoaded === 'true') return;
    video.dataset.lazyLoaded = 'true';
    video.querySelectorAll('source[data-src]').forEach((source) => {
        source.src = source.dataset.src;
        source.removeAttribute('data-src');
    });
    video.load();
    if (video.autoplay) video.play().catch(() => {});
};

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            loadVideo(entry.target);
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '400px 0px' });
    videos.forEach((video) => observer.observe(video));
} else {
    videos.forEach(loadVideo);
}
