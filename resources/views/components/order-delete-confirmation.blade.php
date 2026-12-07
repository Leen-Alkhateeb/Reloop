<dialog class="order-delete-dialog" aria-labelledby="order-delete-title" aria-describedby="order-delete-message" data-order-delete-dialog>
    <div class="order-delete-dialog-content">
        <span class="order-delete-dialog-icon material-symbols-outlined" aria-hidden="true">delete</span>
        <h2 id="order-delete-title">{{ __('ui.confirm_delete_order_title') }}</h2>
        <p id="order-delete-message">{{ __('ui.confirm_delete_order') }}</p>
        <div class="order-delete-dialog-actions">
            <button type="button" class="order-delete-cancel" data-order-delete-cancel autofocus>{{ __('ui.cancel') }}</button>
            <button type="button" class="order-delete-accept" data-order-delete-accept>{{ __('ui.delete_order') }}</button>
        </div>
    </div>
</dialog>
@push('scripts')
<script>
(() => {
    const dialog = document.querySelector('[data-order-delete-dialog]');
    if (!dialog) return;

    let pendingForm = null;
    dialog.addEventListener('close', () => { pendingForm = null; });

    document.querySelectorAll('form[data-order-delete-form]').forEach(form => {
        form.addEventListener('submit', event => {
            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }

            event.preventDefault();
            pendingForm = form;
            dialog.showModal();
        });
    });

    dialog.querySelector('[data-order-delete-cancel]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-order-delete-accept]').addEventListener('click', () => {
        if (!pendingForm) {
            dialog.close();
            return;
        }

        const form = pendingForm;
        form.dataset.confirmed = 'true';
        dialog.close();
        form.requestSubmit();
    });
})();
</script>
@endpush
