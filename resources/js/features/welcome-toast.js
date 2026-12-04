const toast = document.querySelector('[data-welcome-toast]');
if (toast) {
    const dismiss = toast.querySelector('[data-welcome-dismiss]');
    const removeToast = () => {
        toast.classList.add('is-leaving');
        window.setTimeout(() => toast.remove(), 240);
    };
    dismiss?.addEventListener('click', removeToast, { once: true });
    window.setTimeout(removeToast, 8500);
}
