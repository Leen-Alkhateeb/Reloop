@extends('layouts.app')
@section('title', __('admin.orders_sales'))
@section('content')
<section class="admin-workspace-page admin-page mx-auto max-w-7xl px-4 py-8 sm:py-12" data-admin-module="orders">
    <span class="section-kicker">{{ __('admin.finance') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.orders_sales') }}</h1>
    <section class="mt-7">
        <h2 class="text-xl font-bold">{{ __('admin.orders') }}</h2>
        <div class="mt-4 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_14rem_auto]">
            <input type="search" name="q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-admin-search>
            <select name="status" aria-label="{{ __('admin.status') }}" data-admin-filter="status"><option value="all">{{ __('admin.all_statuses') }}</option><option value="pending">{{ __('admin.status_pending') }}</option><option value="paid">{{ __('admin.status_paid') }}</option><option value="completed">{{ __('admin.status_completed') }}</option><option value="cancelled">{{ __('admin.status_cancelled') }}</option></select>
            <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-admin-search-button>{{ __('admin.filter') }}</button>
        </div>
        <div class="mt-3" data-admin-message role="status" aria-live="polite"></div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2" data-admin-results aria-busy="true"></div>
        <nav class="mt-5 flex items-center justify-between gap-3" data-admin-pagination aria-label="{{ __('admin.pagination') }}"></nav>
    </section>
    <section class="mt-10">
        <h2 class="text-xl font-bold">{{ __('admin.immutable_sales') }}</h2>
        <p class="mt-2 text-sm text-zinc-600">{{ __('admin.financial_immutability_notice') }}</p>
        <div class="mt-4 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_auto]">
            <input type="search" name="sales_q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-sales-search>
            <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-sales-search-button>{{ __('admin.filter') }}</button>
        </div>
        <div class="mt-3" data-sales-message role="status" aria-live="polite"></div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2" data-sales-results aria-busy="true"></div>
        <nav class="mt-5 flex items-center justify-between gap-3" data-sales-pagination aria-label="{{ __('admin.pagination') }}"></nav>
    </section>
    <dialog class="w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-zinc-200 p-0 shadow-2xl backdrop:bg-black/50" data-sale-adjustment-dialog>
        <form class="space-y-4 p-5 sm:p-7" data-sale-adjustment-form>
            <div class="flex items-center justify-between gap-3"><h2 class="text-2xl font-bold">{{ __('admin.record_sale_adjustment') }}</h2><button type="button" class="rounded-lg border px-3 py-1.5" data-sale-adjustment-cancel>{{ __('admin.cancel') }}</button></div>
            <p class="text-sm text-zinc-600">{{ __('admin.sale_adjustment_notice') }}</p>
            <label class="block text-sm font-semibold">{{ __('admin.sale_delta') }}<input type="number" name="sale_delta" step="0.01" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.commission_delta') }}<input type="number" name="commission_delta" step="0.01" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.seller_net_delta') }}<input type="number" name="seller_net_delta" step="0.01" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.reason') }}<textarea name="reason" maxlength="500" required rows="3" class="mt-1 w-full rounded-xl border-zinc-300"></textarea></label>
            <div data-sale-adjustment-errors class="text-sm text-red-700" role="alert"></div>
            <button type="submit" class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('admin.save_adjustment') }}</button>
        </form>
    </dialog>
    <dialog class="admin-order-note-dialog" data-order-note-dialog aria-labelledby="admin-order-note-title">
        <form class="admin-order-note-dialog__form" data-order-note-form>
            <div class="admin-order-note-dialog__heading">
                <div><span class="material-symbols-outlined" aria-hidden="true">chat</span><h2 id="admin-order-note-title">{{ __('admin.send_order_note') }}</h2></div>
                <button type="button" data-order-note-close aria-label="{{ __('admin.cancel') }}"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
            </div>
            <p class="admin-order-note-dialog__order">{{ __('admin.order') }} <strong data-order-note-number></strong></p>
            <label for="admin-order-note-message">{{ __('admin.order_note') }}</label>
            <textarea id="admin-order-note-message" name="note" rows="5" maxlength="2000" required></textarea>
            <p class="admin-order-note-dialog__help">{{ __('admin.order_note_help') }}</p>
            <div class="admin-order-note-dialog__error" data-order-note-errors role="alert"></div>
            <div class="admin-order-note-dialog__actions">
                <button type="button" data-order-note-cancel>{{ __('admin.cancel') }}</button>
                <button type="submit">{{ __('admin.send_note') }}</button>
            </div>
        </form>
    </dialog>
</section>
@include('admin.partials.api-config')
@push('scripts')
<script>
(() => {
    const results = document.querySelector('[data-admin-results]');
    const configNode = document.getElementById('admin-api-config');
    if (!results || !configNode) return;
    const config = JSON.parse(configNode.textContent);

    const linkBuyerEmails = () => {
        results.querySelectorAll('dt').forEach((label) => {
            if (label.textContent.trim() !== @json(__('admin.buyer_email'))) return;
            const value = label.parentElement?.querySelector('dd');
            if (!value || value.querySelector('a')) return;

            const email = value.textContent.trim();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return;

            const link = document.createElement('a');
            link.href = `mailto:${email}`;
            link.className = 'admin-order-contact-link admin-order-contact-link--email';
            link.dir = 'ltr';
            link.textContent = email;
            value.replaceChildren(link);
        });
    };

    const showReviewedState = (footer, orderId) => {
        footer.closest('.admin-order-card')?.classList.add('is-reviewed');
        const state = document.createElement('button');
        state.type = 'button';
        state.className = 'admin-order-reviewed';
        state.dataset.orderUnread = String(orderId);
        state.setAttribute('aria-label', config.labels.mark_order_unread);
        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = 'task_alt';
        state.append(icon, document.createTextNode(config.labels.order_reviewed));
        const action = footer.querySelector('[data-order-reviewed], [data-order-unread]');
        if (action) action.replaceWith(state);
        else footer.prepend(state);
        state.addEventListener('click', async () => {
            state.disabled = true;
            try {
                const reviewUrl = config.paths.orders.reviewed.replace('__id__', encodeURIComponent(orderId));
                const result = await request(reviewUrl, 'PATCH', { is_read: false });
                showUnreadState(footer, orderId);
                showMessage(result.message || config.labels.order_marked_unread);
            } catch (error) {
                state.disabled = false;
                showMessage(error.message || config.labels.request_failed, true);
            }
        });
    };

    let toastTimer = null;
    const showToast = (text, isError = false) => {
        if (!text) return;
        window.clearTimeout(toastTimer);
        document.querySelector('[data-admin-toast]')?.remove();

        const toast = document.createElement('div');
        toast.className = `admin-order-toast${isError ? ' is-error' : ''}`;
        toast.dataset.adminToast = '';
        toast.setAttribute('role', isError ? 'alert' : 'status');
        toast.setAttribute('aria-live', isError ? 'assertive' : 'polite');

        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined admin-order-toast__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = isError ? 'error' : 'task_alt';

        const message = document.createElement('span');
        message.className = 'admin-order-toast__text';
        message.textContent = text;
        toast.append(icon, message);
        document.body.append(toast);
        requestAnimationFrame(() => toast.classList.add('is-visible'));

        if (!isError) {
            toastTimer = window.setTimeout(() => {
                toast.classList.add('is-leaving');
                window.setTimeout(() => toast.remove(), 350);
            }, 2200);
        }
    };
    const showMessage = (text, isError = false) => showToast(text, isError);
    window.addEventListener('reloop:admin-toast', (event) => {
        showToast(event.detail?.text, event.detail?.isError === true);
    });

    const request = async (url, method = 'GET', body = null) => {
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        };
        const options = {
            method,
            credentials: 'same-origin',
            headers,
        };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
        const response = await fetch(url, options);
        let payload;
        try {
            payload = await response.json();
        } catch {
            throw new Error(config.labels.invalid_response);
        }
        if (!response.ok) throw new Error(payload.message || config.labels.request_failed);
        return payload;
    };

    const createReviewButton = (footer, orderId) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'admin-order-review';
        button.dataset.orderReviewed = String(orderId);
        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = 'mark_email_read';
        button.append(icon, document.createTextNode(config.labels.mark_order_reviewed));
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                const reviewUrl = config.paths.orders.reviewed.replace('__id__', encodeURIComponent(orderId));
                const result = await request(reviewUrl, 'PATCH', { is_read: true });
                showReviewedState(footer, orderId);
                showMessage(result.message || config.labels.order_reviewed);
            } catch (error) {
                button.disabled = false;
                showMessage(error.message || config.labels.request_failed, true);
            }
        });
        return button;
    };

    const showUnreadState = (footer, orderId) => {
        footer.closest('.admin-order-card')?.classList.remove('is-reviewed');
        const state = footer.querySelector('[data-order-unread]');
        const button = createReviewButton(footer, orderId);
        if (state) state.replaceWith(button);
        else footer.prepend(button);
    };

    const addReviewAction = async (card) => {
        const orderNumber = card.querySelector('.admin-order-card__identity h2, header h2, h2')?.textContent?.trim();
        if (!orderNumber) return;
        const approveButton = card.querySelector('[data-order-approve]');
        if (approveButton) approveButton.className = 'admin-order-approve';
        let footer = card.querySelector('.admin-order-card__footer');
        if (!footer) {
            footer = document.createElement('footer');
            footer.className = 'admin-order-card__footer';
            if (approveButton) footer.append(approveButton);
            card.append(footer);
        }
        if (footer.dataset.reviewActionLoading) return;
        if (footer.querySelector('[data-order-reviewed], .admin-order-reviewed')) return;
        footer.dataset.reviewActionLoading = 'true';

        try {
            const url = new URL(config.paths.orders.index, window.location.href);
            url.searchParams.set('q', orderNumber);
            const payload = await request(url.toString());
            const order = payload.data?.find((item) => item.order_number === orderNumber);
            if (!order) throw new Error(config.labels.no_results);

            if (order.is_read) {
                showReviewedState(footer, order.id);
                return;
            }

            footer.prepend(createReviewButton(footer, order.id));
        } catch (error) {
            console.error('Unable to load order review state.', error);
            showMessage(error.message || config.labels.request_failed, true);
        } finally {
            delete footer.dataset.reviewActionLoading;
        }
    };

    const enhanceOrders = () => {
        linkBuyerEmails();
        results.querySelectorAll('article').forEach((card) => addReviewAction(card));
    };

    enhanceOrders();
    new MutationObserver(enhanceOrders).observe(results, { childList: true, subtree: true });
})();
</script>
@endpush
@endsection
