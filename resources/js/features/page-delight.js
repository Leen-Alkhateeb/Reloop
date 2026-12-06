const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const pageRoots = [...document.querySelectorAll('main')];
const heroSelector = [
    '.marketplace-hero', '.ai-studio-hero', '.hubs-hero', '.about-v3-hero',
    '.instant-repair-hero', '.reviews-community-hero', '.hero-fullbleed',
    '.technician-page-hero',
].join(',');
document.documentElement.classList.toggle('reloop-reduced-motion', reduceMotion.matches);
reduceMotion.addEventListener?.('change', (event) => {
    document.documentElement.classList.toggle('reloop-reduced-motion', event.matches);
});
document.addEventListener('visibilitychange', () => {
    document.documentElement.classList.toggle('reloop-page-hidden', document.hidden);
});

const countUp = (element) => {
    if (reduceMotion.matches || element.dataset.countDone === 'true') return;
    const original = element.textContent;
    const numericMatch = original.match(/[0-9٠-٩۰-۹][0-9٠-٩۰-۹,.]*/)?.[0] ?? '';
    const numericValue = (element.dataset.countTarget ?? numericMatch).replace(/[٠-٩۰-۹]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit) >= 0 ? '٠١٢٣٤٥٦٧٨٩'.indexOf(digit) : '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit))).replace(/,/g, '');
    const target = Number(numericValue);
    if (!Number.isFinite(target)) return;
    element.dataset.countDone = 'true';
    const match = original.match(/^([^\d-]*)([\d,.]+)(.*)$/);
    const prefix = match?.[1] ?? '';
    const suffix = match?.[3] ?? '';
    const decimals = (match?.[2]?.split('.')[1] ?? '').length;
    const locale = document.documentElement.lang || 'en';
    const start = performance.now();
    const duration = 760;
    const draw = (now) => {
        if (document.hidden) {
            requestAnimationFrame(draw);
            return;
        }
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - ((1 - progress) ** 3);
        const value = target * eased;
        element.textContent = `${prefix}${new Intl.NumberFormat(locale, { maximumFractionDigits: decimals }).format(value)}${suffix}`;
        if (progress < 1) requestAnimationFrame(draw);
        else element.textContent = original;
    };
    requestAnimationFrame(draw);
};

const observeCount = (root = document) => {
    root.querySelectorAll?.('[data-count-up], .about-v3-stat strong, .admin-stat strong').forEach((node) => {
        if (!node.hasAttribute('data-count-up')) {
            node.dataset.countTarget = node.textContent.replace(/[^\d.-]/g, '');
            node.dataset.countUp = '';
        }
        if (reduceMotion.matches || !('IntersectionObserver' in window)) countUp(node);
        else countObserver.observe(node);
    });
};

const countObserver = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries, observer) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        countUp(entry.target);
        observer.unobserve(entry.target);
    }), { threshold: 0.35 })
    : null;

const heroObserver = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => entries.forEach((entry) => {
        entry.target.classList.toggle('delight-active', entry.isIntersecting);
    }), { threshold: 0.02 })
    : null;

document.querySelectorAll(heroSelector).forEach((hero) => {
    hero.dataset.pageHero = '';
    heroObserver?.observe(hero);
    const heading = hero.querySelector('h1');
    heading?.classList.add('delight-heading');
});
document.querySelectorAll('main h1').forEach((heading) => heading.classList.add('delight-heading'));

pageRoots.forEach((root) => {
    observeCount(root);
});

if (!reduceMotion.matches && window.matchMedia('(pointer: fine)').matches) {
    document.querySelectorAll(heroSelector).forEach((hero) => {
        const art = hero.querySelector('.marketplace-hero-art, .hubs-hero-mark, .about-v3-visual, .instant-repair-stage');
        if (!art) return;
        let frame = 0;
        hero.addEventListener('pointermove', (event) => {
            if (!hero.classList.contains('delight-active')) return;
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const bounds = hero.getBoundingClientRect();
                const x = ((event.clientX - bounds.left) / bounds.width - 0.5) * 8;
                const y = ((event.clientY - bounds.top) / bounds.height - 0.5) * 8;
                art.style.setProperty('--hero-parallax-x', `${x.toFixed(1)}px`);
                art.style.setProperty('--hero-parallax-y', `${y.toFixed(1)}px`);
            });
        }, { passive: true });
        hero.addEventListener('pointerleave', () => {
            art.style.setProperty('--hero-parallax-x', '0px');
            art.style.setProperty('--hero-parallax-y', '0px');
        }, { passive: true });
    });
}

