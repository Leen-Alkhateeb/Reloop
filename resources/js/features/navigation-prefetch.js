const prefetched = new Set([window.location.href]);
const saveData = navigator.connection?.saveData === true;

const prefetch = (link) => {
    if (saveData || !link || link.target || link.hasAttribute('download')) return;

    let destination;
    try {
        destination = new URL(link.href, window.location.href);
    } catch {
        return;
    }

    if (destination.origin !== window.location.origin || destination.hash && destination.pathname === window.location.pathname) return;
    if (/\.(?:png|jpe?g|webp|svg|pdf|zip)$/i.test(destination.pathname)) return;

    const url = destination.href;
    if (prefetched.has(url)) return;
    prefetched.add(url);

    const hint = document.createElement('link');
    hint.rel = 'prefetch';
    hint.href = url;
    document.head.append(hint);
};

document.addEventListener('pointerover', (event) => prefetch(event.target.closest('a[href]')), { passive: true });
document.addEventListener('focusin', (event) => prefetch(event.target.closest('a[href]')));
