document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-safety-commission-form], [data-safety-ban-form]');
    if (!form) return;
    event.preventDefault();
    const message = document.querySelector('[data-safety-message]');
    const button = form.querySelector('button[type="submit"]');
    const payload = new FormData(form);
    payload.delete('_token');
    payload.delete('_method');
    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    if (message) message.classList.add('hidden');
    try {
        const response = await fetch(form.action, {
            method: form.querySelector('input[name="_method"]')?.value || form.method,
            body: payload,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': form.querySelector('input[name="_token"]')?.value || '' },
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'The update could not be saved.');
        if (message) {
            message.textContent = result.message;
            message.className = 'mt-4 rounded-xl border border-lime-200 bg-lime-50 p-3 text-sm font-semibold text-lime-900';
        }
        if (form.matches('[data-safety-ban-form]')) {
            const badge = document.createElement('span');
            badge.className = 'font-semibold text-red-700';
            badge.textContent = result.message;
            form.replaceWith(badge);
        }
    } catch (error) {
        if (message) {
            message.textContent = error.message;
            message.className = 'mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-semibold text-red-800';
        }
    } finally {
        button.disabled = false;
        form.removeAttribute('aria-busy');
        message?.classList.remove('hidden');
    }
});
