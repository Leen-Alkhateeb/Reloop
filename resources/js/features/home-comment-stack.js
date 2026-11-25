const stack = document.querySelector('[data-home-comment-stack]');
const toggle = document.querySelector('[data-comment-stack-toggle]');

if (stack && toggle) {
    const setExpanded = (expanded) => {
        stack.classList.toggle('is-expanded', expanded);
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.textContent = expanded ? toggle.dataset.collapseLabel : toggle.dataset.expandLabel;
    };

    toggle.addEventListener('click', () => {
        setExpanded(toggle.getAttribute('aria-expanded') !== 'true');
    });

    stack.addEventListener('focusin', () => setExpanded(true));
    stack.addEventListener('focusout', (event) => {
        if (!stack.contains(event.relatedTarget) && !stack.matches(':hover')) {
            setExpanded(false);
        }
    });

    if (window.matchMedia('(hover: none)').matches) {
        stack.addEventListener('click', (event) => {
            if (!event.target.closest('a, button')) {
                setExpanded(!stack.classList.contains('is-expanded'));
            }
        });
    }
}
