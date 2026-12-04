const lists = [...document.querySelectorAll('[data-lazy-list]')];

if (lists.length && 'IntersectionObserver' in window) {
    const busy = new WeakSet();
    const isArabic = (document.documentElement.lang || '').startsWith('ar');
    const loadingText = isArabic
        ? '\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u0645\u0632\u064a\u062f\u2026'
        : 'Loading more…';

    const loadNext = async (list, pager, observer) => {
        if (busy.has(pager)) return;
        const next = pager.querySelector('a[rel="next"]');
        if (!next) { observer.unobserve(pager); return; }

        busy.add(pager);
        list.setAttribute('aria-busy', 'true');
        pager.dataset.loading = 'true';
        let status = pager.querySelector('[data-lazy-status]');
        if (!status) {
            status = document.createElement('p');
            status.dataset.lazyStatus = '';
            status.className = 'py-3 text-center text-sm text-zinc-500';
            status.setAttribute('role', 'status');
            pager.append(status);
        }
        status.textContent = loadingText;

        try {
            const response = await fetch(next.href, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const key = list.dataset.lazyList;
            const incomingList = page.querySelector(`[data-lazy-list="${CSS.escape(key)}"]`);
            const incomingPager = page.querySelector(`[data-lazy-pagination="${CSS.escape(key)}"]`);
            if (!incomingList || !incomingPager) throw new Error('The next page did not include the expected list.');

            [...incomingList.children].forEach((item) => list.append(document.importNode(item, true)));
            pager.innerHTML = incomingPager.innerHTML;
            if (pager.querySelector('a[rel="next"]')) observer.observe(pager);
            else observer.unobserve(pager);
        } catch (error) {
            status.textContent = isArabic
                ? '\u062a\u0639\u0630\u0631 \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u0645\u0632\u064a\u062f. \u0627\u0633\u062a\u062e\u062f\u0645 \u0631\u0627\u0628\u0637 \u0627\u0644\u0635\u0641\u062d\u0629 \u0627\u0644\u062a\u0627\u0644\u064a\u0629.'
                : 'Could not load more items. Use the next page link.';
            console.error('Lazy page loading failed:', error);
        } finally {
            list.setAttribute('aria-busy', 'false');
            pager.dataset.loading = 'false';
            busy.delete(pager);
        }
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const pager = entry.target;
            const list = lists.find((candidate) => candidate.dataset.lazyList === pager.dataset.lazyPagination);
            if (list) loadNext(list, pager, observer);
        });
    }, { rootMargin: '500px 0px' });

    lists.forEach((list) => {
        const pager = document.querySelector(`[data-lazy-pagination="${CSS.escape(list.dataset.lazyList)}"]`);
        if (pager?.querySelector('a[rel="next"]')) observer.observe(pager);
    });
}
