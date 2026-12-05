if (document.body.classList.contains('admin-area')) {
    const warmed = new Set([window.location.href]);
    const warm = (link) => {
        if (!link || link.origin !== window.location.origin || !link.pathname.startsWith('/admin/')) return;
        const url = link.href;
        if (warmed.has(url)) return;
        warmed.add(url);
        const hint = document.createElement('link');
        hint.rel = 'prefetch';
        hint.href = url;
        document.head.append(hint);
    };

    document.addEventListener('pointerover', (event) => warm(event.target.closest('a[href]')), { passive: true });
    document.addEventListener('focusin', (event) => warm(event.target.closest('a[href]')));
}
