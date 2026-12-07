import { chartTokens, createChartTooltip, createEmptyState, createErrorState, createLegendButton, formatAxisCurrency, formatCurrency, formatMonth } from './admin-dashboard-charts';

const root = document.querySelector('[data-admin-module]');
const configElement = document.getElementById('admin-api-config');

if (document.body.classList.contains('admin-area')) {
    const preferenceKey = 'reloop-admin-sidebar-collapsed';
    const adminShell = document.querySelector('[data-admin-shell]');
    let isCollapsed = false;
    try { isCollapsed = localStorage.getItem(preferenceKey) === 'true'; } catch { /* Storage can be unavailable in private browsing. */ }
    const updateSidebarState = (collapsed) => {
        isCollapsed = collapsed;
        adminShell?.classList.toggle('is-collapsed', collapsed);
        document.body.classList.toggle('admin-nav-collapsed', collapsed);
        try { localStorage.setItem(preferenceKey, String(collapsed)); } catch { /* Keep the toggle usable without storage. */ }
        document.querySelectorAll('[data-admin-collapse], [data-admin-global-collapse]').forEach((button) => {
            button.setAttribute('aria-expanded', String(!collapsed));
            button.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            const icon = button.querySelector('.material-symbols-outlined');
            if (icon) icon.textContent = collapsed ? 'left_panel_open' : 'left_panel_close';
            const label = button.querySelector('[data-admin-collapse-label]');
            if (label) label.textContent = collapsed ? 'Expand' : 'Collapse';
        });
    };
    updateSidebarState(isCollapsed);
    document.querySelectorAll('[data-admin-collapse], [data-admin-global-collapse]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            updateSidebarState(!isCollapsed);
        });
    });
}

if (root && configElement) {
    const config = JSON.parse(configElement.textContent);
    const { labels, paths } = config;
    const moduleName = root.dataset.adminModule;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const state = { page: 1, salesPage: 1, categoryOptions: null, items: new Map(), mainLoading: false, salesLoading: false };
    let adminPagerObserver = null;
    const observeAdminPager = (selector) => {
        const pager = root.querySelector(selector);
        if (!pager || !adminPagerObserver) return;
        adminPagerObserver.unobserve(pager);
        if (pager.querySelector('[data-admin-page]:not(:disabled)')) adminPagerObserver.observe(pager);
    };
    const message = root.querySelector('[data-admin-message]');

    const shell = root.closest('[data-admin-shell]');
    shell?.querySelector('[data-admin-mobile-toggle]')?.addEventListener('click', () => shell.classList.toggle('is-mobile-open'));
    const globalSearch = shell?.querySelector('[data-admin-global-search]');
    globalSearch?.addEventListener('input', () => globalSearch.closest('.admin-search')?.classList.toggle('has-value', Boolean(globalSearch.value.trim())));
    globalSearch?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && globalSearch.value.trim()) {
            const target = root.querySelector('[data-admin-search]');
            if (target) { target.value = globalSearch.value.trim(); root.querySelector('[data-admin-search-button]')?.click(); }
        }
    });
    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const displayMessage = (target, text, isError = false) => {
        if (!target) return;
        target.textContent = text ?? '';
        target.className = text
            ? `rounded-xl border px-4 py-3 text-sm ${isError ? 'border-red-200 bg-red-50 text-red-800' : 'border-lime-200 bg-lime-50 text-lime-900'}`
            : '';
        target.setAttribute('role', isError ? 'alert' : 'status');
    };

    const showOrderToast = (text) => {
        window.dispatchEvent(new CustomEvent('reloop:admin-toast', {
            detail: { text },
        }));
    };

    const confirmAdminDelete = (onConfirm) => {
        let dialog = document.querySelector('[data-admin-delete-confirm]');
        if (!dialog) {
            dialog = document.createElement('dialog');
            dialog.dataset.adminDeleteConfirm = '';
            dialog.className = 'admin-delete-confirm';
            dialog.innerHTML = '<div class="admin-delete-confirm__content"><span class="material-symbols-outlined" aria-hidden="true">delete_forever</span><h2></h2><p></p><div><button type="button" data-delete-cancel></button><button type="button" data-delete-confirm></button></div></div>';
            document.body.append(dialog);
        }
        dialog.querySelector('h2').textContent = labels.delete;
        dialog.querySelector('p').textContent = labels.confirm_delete;
        dialog.querySelector('[data-delete-cancel]').textContent = labels.cancel;
        dialog.querySelector('[data-delete-confirm]').textContent = labels.delete;
        const accept = dialog.querySelector('[data-delete-confirm]');
        const cancel = dialog.querySelector('[data-delete-cancel]');
        const close = () => { dialog.close(); accept.onclick = null; cancel.onclick = null; };
        cancel.onclick = close;
        accept.onclick = async () => { close(); await onConfirm(); };
        dialog.showModal();
    };

    const request = async (url, method = 'GET', body = null) => {
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken,
        };
        const options = { method, headers, credentials: 'same-origin' };
        if (body !== null) {
            if (body instanceof FormData) {
                options.body = body;
            } else {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(body);
            }
        }

        const response = await fetch(url, options);
        let payload;
        try {
            payload = await response.json();
        } catch {
            throw new Error(labels.invalid_response);
        }

        if (!response.ok) {
            const error = new Error(payload.message || labels.request_failed);
            error.status = response.status;
            error.errors = payload.errors || {};
            throw error;
        }

        return payload;
    };

    const showErrorPanel = (target, error, retryTarget = 'main') => {
        target.innerHTML = `<div class="rounded-2xl border border-red-200 bg-red-50 p-5 text-red-900"><p class="font-semibold">${escapeHtml(error.message || labels.load_failed)}</p><button type="button" class="mt-3 rounded-lg border border-red-300 px-3 py-1.5 text-sm font-semibold" data-admin-retry="${escapeHtml(retryTarget)}">${escapeHtml(labels.retry)}</button></div>`;
        target.setAttribute('aria-busy', 'false');
    };

    const showSkeletons = (target, count = 4) => {
        target.innerHTML = Array.from({ length: count }, () => (
            '<article class="animate-pulse rounded-2xl border border-zinc-200 bg-white p-5"><div class="h-4 w-2/5 rounded bg-zinc-200"></div><div class="mt-4 h-3 w-full rounded bg-zinc-100"></div><div class="mt-2 h-3 w-3/4 rounded bg-zinc-100"></div><div class="mt-6 h-9 w-28 rounded-lg bg-zinc-200"></div></article>'
        )).join('');
        target.setAttribute('aria-busy', 'true');
    };

    const pagerMarkup = (meta, target = 'main') => {
        if (!meta || meta.last_page <= 1) return '';
        const previous = Math.max(1, meta.current_page - 1);
        const next = Math.min(meta.last_page, meta.current_page + 1);

        return `<button type="button" class="rounded-lg border px-3 py-2 text-sm disabled:opacity-40" data-admin-page="${previous}" data-admin-pager="${target}" ${meta.current_page <= 1 ? 'disabled' : ''}>${escapeHtml(labels.previous)}</button><span class="text-sm text-zinc-600">${escapeHtml(labels.page)} ${meta.current_page} / ${meta.last_page} · ${meta.total}</span><button type="button" class="rounded-lg border px-3 py-2 text-sm disabled:opacity-40" data-admin-page="${next}" data-admin-pager="${target}" ${meta.current_page >= meta.last_page ? 'disabled' : ''}>${escapeHtml(labels.next)}</button>`;
    };

    const filterParams = (page, searchSelector = '[data-admin-search]') => {
        const params = new URLSearchParams({ page: String(page), per_page: '12' });
        const term = root.querySelector(searchSelector)?.value.trim();
        if (term) params.set('q', term);
        root.querySelectorAll('[data-admin-filter]').forEach((filter) => {
            if (filter.value && filter.value !== 'all') params.set(filter.dataset.adminFilter, filter.value);
        });
        return params;
    };

    const setPager = (selector, meta, target) => {
        const element = root.querySelector(selector);
        if (element) element.innerHTML = pagerMarkup(meta, target);
    };

    const localizedStatus = (status) => labels.statuses?.[status] || status || '—';
    const localizedCondition = (condition) => labels.conditions?.[condition] || condition || '—';
    const formatDate = (value) => value
        ? new Intl.DateTimeFormat(document.documentElement.lang || 'en', { dateStyle: 'medium' }).format(new Date(value))
        : '—';
    const formatMoney = (value) => new Intl.NumberFormat(document.documentElement.lang || 'en', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value || 0));
    const card = (content) => `<article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-5">${content}</article>`;
    const actionButton = (action, id, label, extraClass = '') => `<button type="button" class="rounded-lg border px-3 py-1.5 text-sm font-semibold ${extraClass}" data-admin-action="${action}" data-id="${id}">${escapeHtml(label)}</button>`;

    const fieldSchema = (kind) => {
        const common = { name: 'name', type: 'text', label: labels.name };
        if (kind === 'categories') return [
            { name: 'name_en', label: labels.english_name, type: 'text', required: true },
            { name: 'name_ar', label: labels.arabic_name, type: 'text', required: true },
            { name: 'slug', label: labels.slug, type: 'text', required: true },
            { name: 'icon', label: labels.icon, type: 'text' },
            { name: 'base_points', label: labels.base_points, type: 'number', min: 0, required: true },
            { name: 'is_active', label: labels.active, type: 'checkbox' },
        ];
        if (kind === 'listings') return [
            { name: 'category_id', label: labels.category, type: 'category', required: true },
            { name: 'seller_id', label: labels.seller_id, type: 'number', min: 1, createOnly: true },
            { name: 'name_en', label: labels.english_name, type: 'text', required: true },
            { name: 'name_ar', label: labels.arabic_name, type: 'text', required: true },
            { name: 'slug', label: labels.slug, type: 'text', required: true },
            { name: 'description', label: labels.description, type: 'textarea' },
            { name: 'description_ar', label: labels.arabic_description, type: 'textarea' },
            { name: 'price', label: labels.price, type: 'number', min: 0, step: '0.01', required: true },
            { name: 'grade', label: labels.grade, type: 'grade', required: true },
            { name: 'condition', label: labels.condition, type: 'product-condition', required: true },
            { name: 'stock', label: labels.stock, type: 'number', min: 0, required: true },
            { name: 'status', label: labels.status, type: 'listing-status', required: true },
            { name: 'photo', label: labels.primary_image, type: 'image' },
        ];
        if (kind === 'hubs') return [
            { name: 'name', label: labels.name, type: 'text', required: true },
            { name: 'city', label: labels.city, type: 'text', required: true },
            { name: 'address', label: labels.address, type: 'text', required: true },
            { name: 'phone', label: labels.phone, type: 'text' },
            { name: 'working_hours', label: labels.opening_hours, type: 'text' },
            { name: 'latitude', label: labels.latitude, type: 'number', min: -90, max: 90, step: '0.0000001' },
            { name: 'longitude', label: labels.longitude, type: 'number', min: -180, max: 180, step: '0.0000001' },
            { name: 'is_verified', label: labels.verified_hub, type: 'checkbox' },
            { name: 'is_active', label: labels.active, type: 'checkbox' },
        ];
        if (kind === 'rewards') return [
            { name: 'name', label: labels.english_name, type: 'text', required: true },
            { name: 'name_ar', label: labels.arabic_name, type: 'text' },
            { name: 'description', label: labels.description, type: 'textarea' },
            { name: 'description_ar', label: labels.arabic_description, type: 'textarea' },
            { name: 'points_cost', label: labels.points_cost, type: 'number', min: 1, required: true },
            { name: 'stock', label: labels.stock, type: 'number', min: 0 },
            { name: 'is_active', label: labels.active, type: 'checkbox' },
        ];
        return [common];
    };

    const selectOptions = (field, item) => {
        if (field.type === 'category') {
            const categories = state.categoryOptions || [];
            return `<option value="">${escapeHtml(labels.all_categories)}</option>${categories.map((category) => `<option value="${category.id}" ${String(category.id) === String(item?.category_id ?? '') ? 'selected' : ''}>${escapeHtml(category.localized_name)}</option>`).join('')}`;
        }
        if (field.type === 'grade') {
            return ['A', 'B', 'C', 'D'].map((value) => `<option value="${value}" ${value === (item?.grade ?? 'B') ? 'selected' : ''}>${value}</option>`).join('');
        }
        const options = field.type === 'product-condition'
            ? ['new', 'excellent', 'good', 'fair', 'poor']
            : ['draft', 'available', 'sold_out'];
        return options.map((value) => `<option value="${value}" ${value === (item?.[field.name] ?? (field.type === 'product-condition' ? 'good' : 'draft')) ? 'selected' : ''}>${escapeHtml(field.type === 'product-condition' ? localizedCondition(value) : localizedStatus(value))}</option>`).join('');
    };

    const renderField = (field, item, kind) => {
        if (field.createOnly && item) return '';
        const value = item?.[field.name] ?? (field.name === 'is_active' ? true : '');
        const label = escapeHtml(field.label);
        const id = `admin-field-${field.name}`;
        if (field.type === 'checkbox') {
            return `<label class="flex items-center gap-2 rounded-xl border border-zinc-200 p-3 text-sm font-semibold"><input id="${id}" type="checkbox" name="${field.name}" ${value ? 'checked' : ''}>${label}</label>`;
        }
        if (field.type === 'textarea') {
            return `<label class="block text-sm font-semibold sm:col-span-2" for="${id}">${label}<textarea id="${id}" name="${field.name}" rows="3" class="mt-1 w-full rounded-xl border-zinc-300">${escapeHtml(value)}</textarea></label>`;
        }
        if (field.type === 'image') {
            const preview = item?.primary_image_url
                ? `<img src="${escapeHtml(item.primary_image_url)}" alt="${escapeHtml(item.localized_name || labels.listing_devices)}" class="admin-image-preview" data-listing-image-preview>`
                : `<div class="admin-image-preview admin-image-preview-empty" data-listing-image-placeholder><span class="material-symbols-outlined" aria-hidden="true">image</span><span>${escapeHtml(labels.no_image)}</span></div>`;
            return `<div class="admin-image-field sm:col-span-2"><span class="admin-image-field-label">${label}</span><div class="admin-image-field-body">${preview}<label class="admin-image-upload"><span class="material-symbols-outlined" aria-hidden="true">upload</span><span>${escapeHtml(labels.choose_image)}</span><input id="${id}" type="file" name="${field.name}" accept="image/jpeg,image/png,image/webp" data-listing-image-upload></label></div><p class="admin-image-help">${escapeHtml(labels.image_requirements)}</p></div>`;
        }
        if (['category', 'grade', 'product-condition', 'listing-status'].includes(field.type)) {
            return `<label class="block text-sm font-semibold" for="${id}">${label}<select id="${id}" name="${field.name}" ${field.required ? 'required' : ''} class="mt-1 w-full rounded-xl border-zinc-300">${selectOptions(field, item)}</select></label>`;
        }
        return `<label class="block text-sm font-semibold" for="${id}">${label}<input id="${id}" name="${field.name}" type="${field.type}" value="${escapeHtml(value)}" ${field.min !== undefined ? `min="${field.min}"` : ''} ${field.max !== undefined ? `max="${field.max}"` : ''} ${field.step ? `step="${field.step}"` : ''} ${field.required ? 'required' : ''} class="mt-1 w-full rounded-xl border-zinc-300"></label>`;
    };

    const loadCategoryOptions = async () => {
        if (state.categoryOptions) return state.categoryOptions;
        const url = new URL(paths.categories.index);
        url.searchParams.set('per_page', '50');
        const payload = await request(url.toString());
        state.categoryOptions = payload.data;
        const filter = root.querySelector('[data-admin-filter="category_id"]');
        if (filter) {
            filter.innerHTML = `<option value="">${escapeHtml(labels.all_categories)}</option>${state.categoryOptions.map((item) => `<option value="${item.id}">${escapeHtml(item.localized_name)}</option>`).join('')}`;
        }
        return state.categoryOptions;
    };

    const openEditor = async (item = null) => {
        const dialog = root.querySelector('[data-admin-dialog]');
        const form = dialog?.querySelector('[data-admin-editor]');
        if (!dialog || !form) return;
        try {
            if (moduleName === 'listings') await loadCategoryOptions();
            const schema = fieldSchema(moduleName);
            const previousPreviewUrl = form.querySelector('[data-listing-image-upload]')?.dataset.previewUrl;
            if (previousPreviewUrl) URL.revokeObjectURL(previousPreviewUrl);
            form.dataset.itemId = item?.id ?? '';
            form.querySelector('[data-admin-dialog-title]').textContent = item ? labels.edit : labels.create;
            form.querySelector('[data-admin-form-errors]').textContent = '';
            form.querySelector('[data-admin-form-fields]').innerHTML = schema
                .map((field) => renderField(field, item, moduleName))
                .join('');
            const imageInput = form.querySelector('[data-listing-image-upload]');
            dialog.addEventListener('close', () => {
                const previewUrl = imageInput?.dataset.previewUrl;
                if (previewUrl) URL.revokeObjectURL(previewUrl);
            }, { once: true });
            imageInput?.addEventListener('change', () => {
                const file = imageInput.files?.[0];
                if (!file) return;
                const previousUrl = imageInput.dataset.previewUrl;
                if (previousUrl) URL.revokeObjectURL(previousUrl);
                const previewUrl = URL.createObjectURL(file);
                imageInput.dataset.previewUrl = previewUrl;
                let preview = form.querySelector('[data-listing-image-preview]');
                if (!preview) {
                    preview = document.createElement('img');
                    preview.className = 'admin-image-preview';
                    preview.dataset.listingImagePreview = '';
                    form.querySelector('[data-listing-image-placeholder]')?.replaceWith(preview);
                }
                preview.src = previewUrl;
                preview.alt = file.name;
            });
            dialog.showModal();
        } catch (error) {
            displayMessage(message, error.message || labels.load_failed, true);
        }
    };

    const submitEditor = async (form) => {
        const id = form.dataset.itemId;
        const schema = fieldSchema(moduleName).filter((field) => !field.createOnly || !id);
        const body = {};
        schema.forEach((field) => {
            if (field.type === 'image') return;
            const input = form.elements.namedItem(field.name);
            if (!input) return;
            if (field.type === 'checkbox') {
                body[field.name] = input.checked;
            } else if (field.type === 'number') {
                body[field.name] = input.value === '' ? null : Number(input.value);
            } else {
                body[field.name] = input.value;
            }
        });
        const endpoint = paths[moduleName];
        const url = id ? endpoint.update.replace('__id__', encodeURIComponent(id)) : endpoint.store;
        const button = form.querySelector('[data-admin-submit]');
        const errors = form.querySelector('[data-admin-form-errors]');
        button.disabled = true;
        button.textContent = labels.saving;
        errors.textContent = '';
        try {
            const photo = form.elements.namedItem('photo')?.files?.[0];
            let payload;
            if (moduleName === 'listings' && photo) {
                const formData = new FormData();
                Object.entries(body).forEach(([name, value]) => formData.append(name, value === true ? '1' : value === false ? '0' : String(value ?? '')));
                formData.append('photo', photo);
                if (id) formData.append('_method', 'PATCH');
                payload = await request(url, 'POST', formData);
            } else {
                payload = await request(url, id ? 'PATCH' : 'POST', body);
            }
            root.querySelector('[data-admin-dialog]')?.close();
            displayMessage(message, payload.message || labels.request_failed);
            await loadCollection(state.page, false);
        } catch (error) {
            const details = Object.values(error.errors || {}).flat().join(' ');
            errors.textContent = details || error.message;
            displayMessage(message, error.message || labels.request_failed, true);
        } finally {
            button.disabled = false;
            button.textContent = labels.save;
        }
    };

    const renderCategories = (items) => items.map((item) => card(
        `<div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="truncate text-lg font-bold">${escapeHtml(item.localized_name)}</h2><p class="mt-1 text-sm text-zinc-500">${escapeHtml(item.slug)}</p></div><span class="rounded-full px-2.5 py-1 text-xs font-bold ${item.is_active ? 'bg-lime-100 text-lime-900' : 'bg-zinc-100 text-zinc-600'}">${escapeHtml(item.is_active ? labels.active : labels.inactive)}</span></div><p class="mt-4 text-sm text-zinc-600">${escapeHtml(labels.base_points)}: ${item.base_points} · ${escapeHtml(labels.listings)}: ${item.products_count} · ${escapeHtml(labels.inspections)}: ${item.submissions_count}</p><div class="mt-4 flex gap-2">${actionButton('edit', item.id, labels.edit)}${actionButton('delete', item.id, labels.delete, 'text-red-700')}</div>`
    )).join('');

    const renderListings = (items) => items.map((item) => card(
        `${item.primary_image_url ? `<img src="${escapeHtml(item.primary_image_url)}" alt="${escapeHtml(item.localized_name)}" loading="lazy" decoding="async" class="admin-listing-thumb mb-4 w-full rounded-xl bg-zinc-100 object-cover">` : ''}<div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="text-lg font-bold">${escapeHtml(item.localized_name)}</h2><p class="mt-1 text-sm text-zinc-500">${escapeHtml(item.category)} · ${escapeHtml(item.seller || labels.seller_id + ': —')}</p></div><span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-bold">${escapeHtml(localizedStatus(item.status))}</span></div><p class="mt-4 text-sm text-zinc-600">${escapeHtml(labels.price)}: ${formatMoney(item.price)} JOD · ${escapeHtml(labels.condition)}: ${escapeHtml(localizedCondition(item.condition))} · ${escapeHtml(labels.stock)}: ${item.stock}</p><p class="mt-1 text-xs text-zinc-500">${escapeHtml(labels.order)}: ${item.orders_count}</p><div class="mt-4 flex gap-2">${actionButton('edit', item.id, labels.edit)}${actionButton('delete', item.id, labels.delete, 'text-red-700')}</div>`
    )).join('');

    const renderHubs = (items) => items.map((item) => card(
        `<div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="text-lg font-bold">${escapeHtml(item.name)}</h2><p class="mt-1 text-sm text-zinc-600">${escapeHtml(item.address)}, ${escapeHtml(item.city)}</p></div><div class="flex flex-wrap justify-end gap-1"><span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-semibold">${escapeHtml(item.is_active ? labels.active : labels.inactive)}</span>${item.is_verified ? `<span class="rounded-full bg-lime-100 px-2 py-1 text-xs font-semibold">${escapeHtml(labels.verified_hub)}</span>` : ''}</div></div><p class="mt-4 text-sm text-zinc-600">${escapeHtml(labels.opening_hours)}: ${escapeHtml(item.working_hours || '—')}</p><div class="mt-4 flex gap-2">${actionButton('edit', item.id, labels.edit)}${actionButton('delete', item.id, labels.delete, 'text-red-700')}</div>`
    )).join('');

    const renderRewards = (items) => items.map((item) => card(
        `<div class="flex items-start justify-between gap-3"><h2 class="text-lg font-bold">${escapeHtml(item.localized_name)}</h2><span class="rounded-full px-2.5 py-1 text-xs font-bold ${item.is_active ? 'bg-lime-100 text-lime-900' : 'bg-zinc-100 text-zinc-600'}">${escapeHtml(item.is_active ? labels.active : labels.inactive)}</span></div><p class="mt-2 text-sm text-zinc-600">${escapeHtml(item.localized_description || '—')}</p><p class="mt-3 text-sm font-semibold text-lime-800">${escapeHtml(labels.points_cost)}: ${item.points_cost} · ${escapeHtml(labels.stock)}: ${item.stock ?? '∞'}</p><div class="mt-4 flex gap-2">${actionButton('edit', item.id, labels.edit)}${actionButton('delete', item.id, labels.delete, 'text-red-700')}</div>`
    )).join('');

    const renderInspections = (items) => items.map((item) => {
        const ai = item.ai_analysis;
        const completed = Number(item.points_awarded) > 0;
        const deadlinePassed = Boolean(item.dropoff_deadline && new Date(item.dropoff_deadline).getTime() < Date.now());
        const visitAction = item.status === 'approved' && !completed && !deadlinePassed
                ? `<button type="button" data-confirm-visit="${item.id}" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-lime-600 px-4 py-2 font-bold text-white transition hover:bg-lime-700 sm:w-auto">${escapeHtml(labels.confirm_dropoff_visit)}</button>`
            : item.status === 'approved' && !completed && deadlinePassed
                    ? `<p class="rounded-xl bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900">${escapeHtml(labels.dropoff_expired)}</p>`
            : completed
                    ? `<p class="rounded-xl bg-lime-50 px-4 py-3 text-sm font-bold text-lime-900">${escapeHtml(labels.dropoff_visit_completed)} · +${Number(item.points_awarded)} ${escapeHtml(labels.points)}</p>`
                : '';
        const readAction = item.is_read
                ? `<span class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-lime-100 px-3 py-2 text-sm font-bold text-lime-900"><span class="material-symbols-outlined text-lg" aria-hidden="true">check_circle</span>${escapeHtml(labels.inspection_read)}</span>`
                : `<button type="button" data-mark-inspection-read="${item.id}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-lime-700 bg-white px-4 py-2 text-sm font-bold text-lime-900 transition hover:bg-lime-50 sm:w-auto"><span class="material-symbols-outlined text-lg" aria-hidden="true">check</span>${escapeHtml(labels.inspection_mark_as_read)}</button>`;
        const statusSelect = `<select name="${completed ? 'status_display' : 'status'}" aria-label="${escapeHtml(labels.status)}" class="rounded-xl border-zinc-300" ${completed ? 'disabled' : ''}>${['pending_admin', 'approved', 'rejected'].map((value) => `<option value="${value}" ${value === (completed ? 'approved' : item.status) ? 'selected' : ''}>${escapeHtml(localizedStatus(value))}</option>`).join('')}</select>${completed ? '<input type="hidden" name="status" value="approved">' : ''}`;
        const fieldClass = 'min-h-11 w-full rounded-xl border-zinc-300 bg-white text-sm';
        const field = (label, input) => `<label class="grid min-w-0 gap-1.5 text-xs font-semibold text-zinc-600">${escapeHtml(label)}${input}</label>`;
        const reviewFields = [
            field(labels.status, statusSelect.replace('rounded-xl border-zinc-300', fieldClass)),
            field(labels.condition, `<select name="condition" aria-label="${escapeHtml(labels.condition)}" class="${fieldClass}">${['working', 'damaged', 'broken', 'unknown'].map((value) => `<option value="${value}" ${value === item.condition ? 'selected' : ''}>${escapeHtml(localizedCondition(value))}</option>`).join('')}</select>`),
            field(labels.device_type, `<input name="device_type" value="${escapeHtml(item.device_type || '')}" class="${fieldClass}">`),
            field(labels.brand, `<input name="brand" value="${escapeHtml(item.brand || '')}" class="${fieldClass}">`),
            field(labels.model, `<input name="model" value="${escapeHtml(item.model || '')}" class="${fieldClass}">`),
            field(labels.estimated_value, `<div class="relative"><input name="estimated_value" type="number" min="0" step="0.01" value="${escapeHtml(item.estimated_value ?? '')}" class="${fieldClass} pe-12"><span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-[11px] font-bold text-zinc-400">JOD</span></div>`),
            field(labels.review_notes, `<input name="notes" value="${escapeHtml(item.rejection_reason || '')}" class="${fieldClass}">`),
        ].join('');

        return `<article class="overflow-hidden rounded-2xl border border-zinc-200 bg-white p-0 shadow-sm transition hover:border-lime-300 hover:shadow-md">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 bg-gradient-to-r from-lime-50 via-white to-white p-3 sm:p-4">
                <div class="min-w-0 flex-1">
                    <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                        <h2 class="max-w-full truncate text-base font-bold text-[#1b3326] sm:text-lg">${escapeHtml(item.title)}</h2>
                        <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold">${escapeHtml(localizedStatus(item.status))}</span>
                    </div>
                    <div class="mt-1.5 flex min-w-0 items-center gap-2">
                        <span class="grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-full bg-[#1b3326] text-xs font-bold text-lime-300">${item.user?.avatar_url ? `<img src="${escapeHtml(item.user.avatar_url)}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover">` : escapeHtml(String(item.user?.name || '?').slice(0, 1).toUpperCase())}</span>
                        <p class="min-w-0 truncate text-xs text-zinc-500 sm:text-sm">${escapeHtml(labels.submitted_by)} <span class="font-semibold text-zinc-700">${escapeHtml(item.user?.name || '—')}</span><span class="mx-1 text-zinc-300">·</span>${escapeHtml(item.category?.name || '—')}</p>
                    </div>
                    ${ai || item.dropoff_deadline ? `<div class="mt-2 flex flex-wrap gap-2">${ai ? `<span class="rounded-lg bg-lime-50 px-2.5 py-1 text-xs font-medium text-[#1b3326]">${escapeHtml(ai.detected_item || '—')} · ${escapeHtml(localizedCondition(ai.condition))} · ${escapeHtml(ai.confidence ?? '—')}%</span>` : ''}${item.dropoff_deadline ? `<span class="rounded-lg bg-white/80 px-2.5 py-1 text-xs font-medium text-zinc-600">${escapeHtml(labels.dropoff_deadline)}: ${escapeHtml(formatDate(item.dropoff_deadline))}</span>` : ''}</div>` : ''}
                </div>
                <a href="${escapeHtml(paths.inspections.webShow.replace('__id__', encodeURIComponent(item.id)))}" class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-sm font-semibold transition hover:border-lime-500 hover:bg-lime-50"><span class="material-symbols-outlined text-base">image</span>${escapeHtml(labels.view_photos)} (${item.images_count})</a>
            </div>
            <form class="grid gap-3 bg-[#fbfcfa] p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3" data-review-id="${item.id}">
                ${reviewFields}
                <div class="flex flex-col gap-3 border-t border-zinc-200 pt-4 sm:col-span-2 sm:flex-row sm:flex-wrap sm:items-center xl:col-span-3"><button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#1b3326] px-5 font-bold text-white shadow-sm transition hover:bg-[#294a37] sm:w-auto"><span class="material-symbols-outlined text-lg">verified</span>${escapeHtml(item.status === 'approved' ? labels.save_review : labels.approve_inspection)}</button>${visitAction}${readAction}</div>
            </form>
        </article>`;
    }).join('');

    const renderUsers = (items) => items.map((item) => card(
        `<div class="flex items-start justify-between gap-3"><div class="flex min-w-0 items-center gap-3"><span class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-full bg-gray-900 text-sm font-bold text-lime-300">${item.avatar_url ? `<img src="${escapeHtml(item.avatar_url)}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover">` : escapeHtml(String(item.name || '?').slice(0, 1).toUpperCase())}</span><div class="min-w-0"><h2 class="truncate text-lg font-bold">${escapeHtml(item.name)}</h2><p class="truncate text-sm text-zinc-600">${escapeHtml(item.email)}</p></div></div><span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold ${item.is_active ? 'bg-lime-100 text-lime-900' : 'bg-zinc-100 text-zinc-600'}">${escapeHtml(item.is_active ? labels.active : labels.inactive)}</span></div><div class="mt-4 flex flex-wrap items-end gap-2"><label class="text-sm font-semibold">${escapeHtml(labels.role)}<select class="mt-1 block rounded-lg border-zinc-300" data-user-role="${item.id}">${Object.entries(labels.roles).map(([value, name]) => `<option value="${value}" ${item.role === value ? 'selected' : ''}>${escapeHtml(name)}</option>`).join('')}</select></label><button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" data-user-save-role="${item.id}">${escapeHtml(labels.save)}</button><button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" data-user-toggle-active="${item.id}">${escapeHtml(item.is_active ? labels.deactivate : labels.activate)}</button></div>`
    )).join('');

    const renderOrders = (items) => items.map((item) => {
        const status = item.status === 'pending' && item.approved_at ? labels.order_approved : localizedStatus(item.status);
        const statusClass = item.status === 'pending' && item.approved_at ? 'is-approved' : `is-${item.status || 'pending'}`;
        const buyerPhone = item.buyer_phone
            ? `<a href="tel:${encodeURIComponent(item.buyer_phone)}" class="admin-order-contact-link">${escapeHtml(item.buyer_phone)}</a>`
            : '—';
        const buyerEmail = item.buyer_email
            ? `<a href="mailto:${encodeURIComponent(item.buyer_email)}" dir="ltr" class="admin-order-contact-link admin-order-contact-link--email"><span class="material-symbols-outlined" aria-hidden="true">mail</span><span>${escapeHtml(item.buyer_email)}</span></a>`
            : '—';
        const buyerName = item.buyer || '—';
        const buyerInitial = escapeHtml(String(buyerName).trim().slice(0, 1).toUpperCase() || '?');
        const approvalAction = item.status === 'pending' && !item.approved_at
            ? `<button type="button" data-order-approve="${item.id}" class="admin-order-approve"><span class="material-symbols-outlined" aria-hidden="true">verified</span>${escapeHtml(labels.approve_order)}</button>`
            : '';
        const reviewAction = item.is_read
            ? `<button type="button" data-order-unread="${item.id}" aria-label="${escapeHtml(labels.mark_order_unread)}" class="admin-order-reviewed"><span class="material-symbols-outlined" aria-hidden="true">task_alt</span>${escapeHtml(labels.order_reviewed)}</button>`
            : `<button type="button" data-order-reviewed="${item.id}" class="admin-order-review"><span class="material-symbols-outlined" aria-hidden="true">mark_email_read</span>${escapeHtml(labels.mark_order_reviewed)}</button>`;
        const noteAction = `<button type="button" data-order-note="${item.id}" data-order-note-number="${escapeHtml(item.order_number)}" class="admin-order-note"><span class="material-symbols-outlined" aria-hidden="true">chat</span>${escapeHtml(labels.send_order_note)}</button>`;

        return `<article class="admin-order-card${item.is_read ? ' is-reviewed' : ''}">
            <header class="admin-order-card__header">
                <span class="admin-order-card__mark material-symbols-outlined" aria-hidden="true">receipt_long</span>
                <div class="admin-order-card__identity">
                    <span class="admin-order-card__eyebrow">${escapeHtml(labels.order)}</span>
                    <h2>${escapeHtml(item.order_number)}</h2>
                    <p>${escapeHtml(item.product || '—')}</p>
                </div>
                <span class="admin-order-status ${statusClass}">${escapeHtml(status)}</span>
            </header>
            <div class="admin-order-card__body">
                <section class="admin-order-card__section">
                    <h3><span class="material-symbols-outlined" aria-hidden="true">person</span>${escapeHtml(labels.buyer)}</h3>
                    <div class="admin-order-card__buyer">
                        <span class="admin-order-card__avatar" aria-hidden="true">${buyerInitial}</span>
                        <strong>${escapeHtml(buyerName)}</strong>
                    </div>
                    <dl class="admin-order-card__fields">
                        <div class="admin-order-card__field">
                            <dt>${escapeHtml(labels.buyer_phone)}</dt>
                            <dd>${buyerPhone}</dd>
                        </div>
                        <div class="admin-order-card__field admin-order-card__field--wide">
                            <dt>${escapeHtml(labels.buyer_email)}</dt>
                            <dd>${buyerEmail}</dd>
                        </div>
                    </dl>
                </section>
                <section class="admin-order-card__section">
                    <h3><span class="material-symbols-outlined" aria-hidden="true">inventory_2</span>${escapeHtml(labels.order_details)}</h3>
                    <dl class="admin-order-card__fields">
                        <div class="admin-order-card__field">
                            <dt>${escapeHtml(labels.seller)}</dt>
                            <dd>${escapeHtml(item.seller || '—')}</dd>
                        </div>
                        <div class="admin-order-card__field">
                            <dt>${escapeHtml(labels.total)}</dt>
                            <dd class="admin-order-card__total">${formatMoney(item.total)} JOD</dd>
                        </div>
                        <div class="admin-order-card__field admin-order-card__field--wide">
                            <dt>${escapeHtml(labels.governorate)}</dt>
                            <dd>${escapeHtml(item.governorate || '—')}</dd>
                        </div>
                        <div class="admin-order-card__field admin-order-card__field--wide">
                            <dt>${escapeHtml(labels.shipping_address)}</dt>
                            <dd>${escapeHtml(item.shipping_address || '—')}</dd>
                        </div>
                        <div class="admin-order-card__field">
                            <dt>${escapeHtml(labels.quantity)}</dt>
                            <dd>${escapeHtml(item.quantity)}</dd>
                        </div>
                    </dl>
                </section>
            </div>
            <footer class="admin-order-card__footer">${reviewAction}${noteAction}${approvalAction}</footer>
        </article>`;
    }).join('');

    const renderSales = (items) => items.map((item) => card(
        `<div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="text-lg font-bold">${escapeHtml(item.order_number)}</h3><p class="mt-1 text-sm text-zinc-600">${escapeHtml(labels.seller)}: ${escapeHtml(item.seller || '—')} · ${escapeHtml(formatDate(item.completed_at))}</p></div><button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" data-sale-adjust="${item.id}">${escapeHtml(labels.record_adjustment)}</button></div><dl class="mt-4 grid grid-cols-1 gap-2 text-sm sm:grid-cols-3"><div><dt class="text-zinc-500">${escapeHtml(labels.sale)}</dt><dd class="font-semibold">${formatMoney(item.adjusted_sale_amount)} JOD ${item.adjustments.length ? `<span class="text-xs text-zinc-500">(${formatMoney(item.sale_amount)} ${escapeHtml(labels.original)})</span>` : ''}</dd></div><div><dt class="text-zinc-500">${escapeHtml(labels.commission)}</dt><dd class="font-semibold">${formatMoney(item.adjusted_commission_amount)} JOD</dd></div><div><dt class="text-zinc-500">${escapeHtml(labels.seller_net)}</dt><dd class="font-semibold">${formatMoney(item.adjusted_seller_net_amount)} JOD</dd></div></dl>${item.adjustments.length ? `<div class="mt-4 border-t border-zinc-100 pt-3"><h4 class="text-sm font-bold">${escapeHtml(labels.adjustment_history)}</h4><ul class="mt-2 space-y-2 text-xs text-zinc-600">${item.adjustments.map((adjustment) => `<li>${escapeHtml(adjustment.reason)} · ${escapeHtml(adjustment.created_at ? formatDate(adjustment.created_at) : '—')} · ${escapeHtml(labels.sale)} ${formatMoney(adjustment.sale_delta)} / ${escapeHtml(labels.commission)} ${formatMoney(adjustment.commission_delta)}</li>`).join('')}</ul></div>` : ''}`
    )).join('');

    const renderReports = (items) => items.map((item) => {
        const reporter = item.reporter_email
            ? `${escapeHtml(item.reporter || '—')} · <a href="mailto:${encodeURIComponent(item.reporter_email)}" class="font-medium text-lime-800 underline">${escapeHtml(item.reporter_email)}</a>`
            : escapeHtml(item.reporter || '—');

        return card(
            `<div class="flex flex-wrap items-start justify-between gap-3"><div class="min-w-0"><p class="text-sm font-bold">${reporter} · ${escapeHtml(item.reportable_type)} #${escapeHtml(item.reportable_id)}</p><p class="mt-2 break-words text-sm text-zinc-700">${escapeHtml(item.reason)}</p><p class="mt-2 text-xs text-zinc-500">${escapeHtml(formatDate(item.created_at))}</p></div><span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold">${escapeHtml(localizedStatus(item.status))}</span></div><form class="mt-4 flex flex-wrap items-end gap-2" data-report-id="${escapeHtml(item.id)}"><label class="text-sm font-semibold">${escapeHtml(labels.status)}<select name="status" class="mt-1 block rounded-lg border-zinc-300">${['open', 'resolved', 'dismissed'].map((value) => `<option value="${value}" ${item.status === value ? 'selected' : ''}>${escapeHtml(localizedStatus(value))}</option>`).join('')}</select></label><button type="submit" class="rounded-lg bg-gray-900 px-3 py-2 text-sm font-semibold text-white">${escapeHtml(labels.save)}</button></form>`
        );
    }).join('');

    const renderCollection = (items) => {
        const renderers = {
            categories: renderCategories,
            listings: renderListings,
            hubs: renderHubs,
            rewards: renderRewards,
            inspections: renderInspections,
            users: renderUsers,
            orders: renderOrders,
            reports: renderReports,
        };
        return renderers[moduleName]?.(items) || '';
    };

    async function loadCollection(page = 1, clearMessage = true, append = false) {
        const target = root.querySelector('[data-admin-results]');
        if (!target || !paths[moduleName]?.index) return;
        if (append && state.mainLoading) return;
        state.mainLoading = true;
        state.page = page;
        if (!append) showSkeletons(target, 4);
        if (clearMessage) displayMessage(message, '');
        try {
            const params = filterParams(page);
            const collectionRequest = request(`${paths[moduleName].index}?${params}`);
            const [payload] = await Promise.all([
                collectionRequest,
                moduleName === 'listings' ? loadCategoryOptions() : Promise.resolve(),
            ]);
            payload.data.forEach((item) => state.items.set(String(item.id), item));
            const markup = payload.data.length
                ? renderCollection(payload.data)
                : (!append ? `<div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-10 text-center text-zinc-500 sm:col-span-2">${escapeHtml(labels.no_results)}</div>` : '');
            if (append) target.insertAdjacentHTML('beforeend', markup);
            else { state.items = new Map(payload.data.map((item) => [String(item.id), item])); target.innerHTML = markup; }
            target.setAttribute('aria-busy', 'false');
            setPager('[data-admin-pagination]', payload.meta, 'main');
            observeAdminPager('[data-admin-pagination]');
        } catch (error) {
            showErrorPanel(target, error, 'main');
            setPager('[data-admin-pagination]', null, 'main');
        } finally {
            state.mainLoading = false;
        }
    }

    async function loadDashboard() {
        const statsTarget = root.querySelector('[data-dashboard-stats]');
        const financialTarget = root.querySelector('[data-dashboard-financial]');
        const inspectionsTarget = root.querySelector('[data-dashboard-inspections]');
        const activityTarget = root.querySelector('[data-dashboard-activity]');
        const activityChart = root.querySelector('[data-dashboard-activity-chart]');
        const activityLabels = root.querySelector('[data-dashboard-activity-labels]');
        const categoriesTarget = root.querySelector('[data-dashboard-categories]');
        const orderStatusTarget = root.querySelector('[data-dashboard-order-status]');
        const inspectionStatusTarget = root.querySelector('[data-dashboard-inspection-status]');
        const governoratesTarget = root.querySelector('[data-dashboard-governorates]');
        displayMessage(message, '');
        root.querySelector('[data-dashboard-sales-plot]')?.querySelector('.admin-chart-empty-state')?.remove();
        root.querySelector('[data-dashboard-activity-wrap]')?.querySelector('.admin-chart-empty-state')?.remove();
        root.querySelector('[data-dashboard-chart]')?.removeAttribute('hidden');
        activityChart?.removeAttribute('hidden');
        root.querySelector('[data-dashboard-sales-plot]')?.setAttribute('aria-busy', 'true');
        root.querySelector('[data-dashboard-activity-wrap]')?.setAttribute('aria-busy', 'true');
        if (categoriesTarget?.querySelector('.admin-chart-empty-state.is-error')) categoriesTarget.innerHTML = '<div class="admin-chart-skeleton"></div><div class="admin-chart-skeleton"></div><div class="admin-chart-skeleton"></div>';
        categoriesTarget?.setAttribute('aria-busy', 'true');

        try {
            const payload = await request(paths.dashboard);
            const data = payload.data;
            const stats = [
                [labels.users, data.stats.users, 'group'],
                [labels.listings, data.stats.listings, 'devices'],
                [labels.orders, data.stats.orders, 'receipt_long'],
                [labels.inspections, data.stats.inspections, 'fact_check'],
                [labels.active_rewards_count, `${data.stats.active_rewards} / ${data.stats.rewards}`, 'redeem'],
                [labels.verified_hubs_count, `${data.stats.verified_hubs} / ${data.stats.hubs}`, 'location_on'],
                [labels.completed_sales, data.stats.completed_sales, 'trending_up'],
            ];
            statsTarget.innerHTML = stats.map(([title, value, icon]) => `<article class="admin-stat"><span class="admin-stat-icon"><span class="material-symbols-outlined" aria-hidden="true">${icon}</span></span><span class="admin-stat-copy"><span>${escapeHtml(title)}</span><strong>${escapeHtml(value)}</strong></span></article>`).join('');
            statsTarget.setAttribute('aria-busy', 'false');
            const locale = document.documentElement.lang || 'en';
            const monthlySalesAmounts = (data.monthly_sales || []).map((point) => Math.max(0, Number(point.amount) || 0));
            const sparklineMaximum = Math.max(1, ...monthlySalesAmounts);
            const sparklinePath = monthlySalesAmounts.map((amount, index) => {
                const x = monthlySalesAmounts.length < 2 ? 50 : (index / (monthlySalesAmounts.length - 1)) * 100;
                const y = 22 - (amount / sparklineMaximum) * 19;
                return `${index === 0 ? 'M' : 'L'} ${x} ${y}`;
            }).join(' ');
            financialTarget.innerHTML = [
                [labels.completed_sales, data.financial.sales],
                [labels.commission, data.financial.commission],
                [labels.seller_net, data.financial.seller_net],
            ].map(([title, value], index) => `<article class="admin-money"><span>${escapeHtml(title)}</span><strong class="tabular-nums">${escapeHtml(formatCurrency(value, locale))}</strong>${index === 0 && monthlySalesAmounts.length ? `<svg class="admin-money-sparkline" viewBox="0 0 100 24" role="img" aria-label="${escapeHtml(labels.sales_performance)}"><path d="${sparklinePath}"/></svg>` : ''}</article>`).join('');
            financialTarget.setAttribute('aria-busy', 'false');
            const salesTotal = root.querySelector('[data-dashboard-sales-total]');
            if (salesTotal) salesTotal.textContent = formatCurrency(data.financial.sales, locale);

            const chartPoints = data.monthly_sales || [];
            const salesChart = root.querySelector('[data-dashboard-chart]');
            const salesPlot = root.querySelector('[data-dashboard-sales-plot]');
            const salesSummary = root.querySelector('[data-dashboard-sales-summary]');
            const chartLabels = root.querySelector('[data-dashboard-chart-labels]');
            const salesTooltip = createChartTooltip('admin-chart-tooltip-sales');
            salesPlot?.append(salesTooltip);
            const hideSalesTooltip = () => {
                salesTooltip.hidden = true;
                salesChart?.querySelector('.admin-chart-cursor')?.setAttribute('visibility', 'hidden');
            };
            salesPlot?.querySelector('.admin-chart-empty-state')?.remove();
            if (!chartPoints.length) {
                salesChart.hidden = true;
                salesPlot?.append(createEmptyState(labels.chart_no_data));
                if (salesSummary) salesSummary.textContent = labels.chart_no_data;
            } else {
                salesChart.hidden = false;
                const displayChartPoints = document.documentElement.dir === 'rtl' ? [...chartPoints].reverse() : chartPoints;
                const amounts = displayChartPoints.map((point) => Math.max(0, Number(point.amount) || 0));
                const rawMaximum = Math.max(0, ...amounts);
                if (rawMaximum === 0) {
                    salesChart.hidden = true;
                    salesPlot?.append(createEmptyState(labels.chart_all_zero));
                    if (salesSummary) salesSummary.textContent = labels.chart_all_zero;
                } else {
                    const approximateStep = rawMaximum / 3;
                    const magnitude = 10 ** Math.floor(Math.log10(approximateStep));
                    const niceStep = [1, 2, 2.5, 5, 10].map((factor) => factor * magnitude).find((step) => step >= approximateStep) || magnitude * 10;
                    const maximum = Math.max(3 * niceStep, Math.ceil(rawMaximum / niceStep) * niceStep);
                    const xStart = 72;
                    const xEnd = 704;
                    const yTop = 20;
                    const yBase = 158;
                    const plotHeight = yBase - yTop;
                const stepX = displayChartPoints.length > 1 ? (xEnd - xStart) / (displayChartPoints.length - 1) : 0;
                const points = displayChartPoints.map((point, index) => ({
                    x: displayChartPoints.length === 1 ? (xStart + xEnd) / 2 : xStart + index * stepX,
                        y: yBase - (amounts[index] / maximum) * plotHeight,
                        amount: amounts[index],
                        label: point.label,
                    }));
                    const ticks = Array.from({ length: 4 }, (_, index) => {
                        const amount = niceStep * index;
                        const y = yBase - (amount / maximum) * plotHeight;
                        return `<line class="admin-svg-grid" x1="${xStart}" y1="${y}" x2="${xEnd}" y2="${y}"/><text class="admin-svg-axis" x="${xStart - 10}" y="${y + 4}" text-anchor="end">${escapeHtml(formatAxisCurrency(amount, locale))}</text>`;
                    }).join('');
                    const smoothPath = points.length < 3
                        ? points.map(({ x, y }, index) => `${index ? 'L' : 'M'} ${x} ${y}`).join(' ')
                        : points.reduce((path, point, index) => {
                            if (index === 0) return `M ${point.x} ${point.y}`;
                            const previous = points[index - 1];
                            const before = points[Math.max(0, index - 2)];
                            const after = points[Math.min(points.length - 1, index + 1)];
                            const controlOneX = previous.x + (point.x - before.x) / 6;
                            const controlOneY = previous.y + (point.y - before.y) / 6;
                            const controlTwoX = point.x - (after.x - previous.x) / 6;
                            const controlTwoY = point.y - (after.y - previous.y) / 6;
                            return `${path} C ${controlOneX} ${controlOneY}, ${controlTwoX} ${controlTwoY}, ${point.x} ${point.y}`;
                        }, '');
                    const areaPath = `${smoothPath} L ${points.at(-1).x} ${yBase} L ${points[0].x} ${yBase} Z`;
                    const peakIndex = amounts.indexOf(rawMaximum);
                    const markers = points.map((point, index) => `<circle class="admin-sales-point ${index === peakIndex ? 'is-peak' : ''}" cx="${point.x}" cy="${point.y}" r="${index === peakIndex ? 5 : 4}" tabindex="0" role="img" aria-label="${escapeHtml(formatMonth(point.label, locale))}: ${escapeHtml(formatCurrency(point.amount, locale))}" data-sales-point="${index}"><title>${escapeHtml(formatMonth(point.label, locale))}: ${escapeHtml(formatCurrency(point.amount, locale))}</title></circle>`).join('');
                    const peak = points[peakIndex];
                    const peakLabel = `<text class="admin-chart-peak-label" x="${peak.x}" y="${Math.max(12, peak.y - 13)}" text-anchor="middle">${escapeHtml(formatAxisCurrency(peak.amount, locale))}</text>`;
                    salesChart.innerHTML = `<defs><linearGradient id="salesAreaFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="var(--chart-primary)" stop-opacity=".28"/><stop offset="100%" stop-color="var(--chart-primary)" stop-opacity=".015"/></linearGradient></defs>${ticks}<line class="admin-svg-baseline" x1="${xStart}" y1="${yBase}" x2="${xEnd}" y2="${yBase}"/><path class="admin-sales-area" d="${areaPath}"/><path class="admin-sales-line" pathLength="1" d="${smoothPath}"/><line class="admin-chart-cursor" y1="18" y2="160" visibility="hidden"/>${markers}${peakLabel}`;
                    const cursor = salesChart.querySelector('.admin-chart-cursor');
                    salesChart.querySelectorAll('[data-sales-point]').forEach((marker) => {
                        const point = points[Number(marker.dataset.salesPoint)];
                        const show = () => {
                            salesTooltip.innerHTML = `<strong>${escapeHtml(formatMonth(point.label, locale))}</strong><span>${escapeHtml(formatCurrency(point.amount, locale))}</span>`;
                            salesTooltip.hidden = false;
                            salesTooltip.style.left = `${(point.x / 720) * 100}%`;
                            salesTooltip.style.top = `${Math.max(2, (point.y / 190) * 100)}%`;
                            cursor.setAttribute('x1', point.x);
                            cursor.setAttribute('x2', point.x);
                            cursor.setAttribute('visibility', 'visible');
                        };
                        marker.addEventListener('pointerenter', show);
                        marker.addEventListener('pointerleave', hideSalesTooltip);
                        marker.addEventListener('focus', show);
                        marker.addEventListener('blur', hideSalesTooltip);
                    });
                    if (chartLabels) chartLabels.innerHTML = displayChartPoints.map((point) => `<span>${escapeHtml(formatMonth(point.label, locale))}</span>`).join('');
                    if (salesSummary) salesSummary.textContent = `${labels.sales_performance}: ${displayChartPoints.map((point, index) => `${formatMonth(point.label, locale)} ${formatCurrency(amounts[index], locale)}`).join(', ')}`;
                }
            }
            salesPlot?.setAttribute('aria-busy', 'false');

            const activityPoints = data.monthly_activity || [];
            const activityWrap = root.querySelector('[data-dashboard-activity-wrap]');
            const activityLegend = root.querySelector('[data-dashboard-activity-legend]');
            const activitySummary = root.querySelector('[data-dashboard-activity-summary]');
            const activityTooltipSlot = root.querySelector('[data-dashboard-activity-tooltip]');
            const activityTooltip = createChartTooltip('admin-chart-tooltip-activity');
            activityTooltipSlot?.append(activityTooltip);
            const periodSelect = root.querySelector('[data-dashboard-activity-period]');
            const series = [
                ['users', labels.chart_new_accounts],
                ['listings', labels.chart_device_listings],
                ['orders', labels.orders],
                ['inspections', labels.inspections],
            ];
            const cssTokens = getComputedStyle(document.body);
            const seriesColors = Object.fromEntries(series.map(([key]) => [key, cssTokens.getPropertyValue(`--chart-${key}`).trim() || chartTokens.series[key]]));
            const categoryPalette = chartTokens.categories.map((fallback, index) => cssTokens.getPropertyValue(`--chart-category-${index + 1}`).trim() || fallback);
            const activeSeries = new Set(series.map(([key]) => key));
            let visibleActivityPoints = activityPoints;
            const updateActivitySummary = () => {
                if (activitySummary) activitySummary.textContent = `${labels.platform_activity}: ${visibleActivityPoints.map((point) => `${formatMonth(point.label, locale)} ${series.filter(([key]) => activeSeries.has(key)).map(([key, title]) => `${title} ${Number(point[key]) || 0}`).join(', ')}`).join('; ')}`;
            };
            const renderActivity = () => {
                if (!activityChart) return;
                const period = Number(periodSelect?.value || 6);
                visibleActivityPoints = activityPoints.slice(-Math.min(period, activityPoints.length));
                activityTooltip.hidden = true;
                activityWrap?.querySelector('.admin-chart-empty-state')?.remove();
                if (!visibleActivityPoints.length) {
                    activityChart.hidden = true;
                    activityWrap?.append(createEmptyState(labels.chart_no_data));
                    if (activitySummary) activitySummary.textContent = labels.chart_no_data;
                    activityWrap?.setAttribute('aria-busy', 'false');
                    return;
                }
                const maxValue = Math.max(0, ...visibleActivityPoints.flatMap((point) => series.map(([key]) => Number(point[key]) || 0)));
                if (maxValue === 0) {
                    activityChart.hidden = true;
                    activityWrap?.append(createEmptyState(labels.chart_all_zero));
                    if (activitySummary) activitySummary.textContent = labels.chart_all_zero;
                    activityWrap?.setAttribute('aria-busy', 'false');
                    return;
                }
                activityChart.hidden = false;
                const plotStart = 62;
                const plotEnd = 704;
                const yTop = 18;
                const yBase = 184;
                const plotHeight = yBase - yTop;
                const tickStep = Math.max(1, Math.ceil(maxValue / 3));
                const axisMaximum = tickStep * 3;
                const grid = Array.from({ length: 4 }, (_, index) => {
                    const value = tickStep * index;
                    const y = yBase - (value / axisMaximum) * plotHeight;
                    return `<line class="admin-svg-grid" x1="${plotStart}" y1="${y}" x2="${plotEnd}" y2="${y}"/><text class="admin-svg-axis" x="${plotStart - 10}" y="${y + 4}" text-anchor="end">${value}</text>`;
                }).join('');
                const renderPoints = document.documentElement.dir === 'rtl' ? [...visibleActivityPoints].reverse() : visibleActivityPoints;
                const groupStep = (plotEnd - plotStart) / renderPoints.length;
                const groupWidth = Math.min(groupStep * .72, 68);
                const slotWidth = groupWidth / series.length;
                const barWidth = Math.max(3, slotWidth - 3);
                const groups = renderPoints.map((point, pointIndex) => {
                    const groupStart = plotStart + pointIndex * groupStep + (groupStep - groupWidth) / 2;
                    const bars = series.filter(([key]) => activeSeries.has(key)).map(([key], visibleIndex, visibleItems) => {
                        const value = Math.max(0, Number(point[key]) || 0);
                        const height = value ? Math.max(2, (value / axisMaximum) * plotHeight) : 0;
                        const slot = groupWidth / Math.max(1, visibleItems.length);
                        const x = groupStart + visibleIndex * slot + (slot - barWidth) / 2;
                        const y = yBase - height;
                        return `<rect class="admin-activity-bar series-${key}" x="${x}" y="${y}" width="${barWidth}" height="${height}" rx="${Math.min(5, barWidth / 2)}"><title>${escapeHtml(formatMonth(point.label, locale))} · ${escapeHtml(labels[key])}: ${value}</title></rect>`;
                    }).join('');
                    const sorted = series.map(([key, title]) => ({ key, title, value: Number(point[key]) || 0 })).filter((item) => activeSeries.has(item.key)).sort((a, b) => b.value - a.value);
                    const tooltipRows = sorted.map((item) => `<span><i style="--tooltip-color:${seriesColors[item.key]}"></i>${escapeHtml(item.title)}<strong>${item.value}</strong></span>`).join('');
                    const ariaText = sorted.map((item) => `${item.title}: ${item.value}`).join(', ');
                    const x = plotStart + pointIndex * groupStep + groupStep / 2;
                    return `<g class="admin-activity-month" data-activity-index="${pointIndex}" tabindex="0" role="group" aria-label="${escapeHtml(formatMonth(point.label, locale))}: ${escapeHtml(ariaText)}"><rect class="admin-activity-hitarea" x="${plotStart + pointIndex * groupStep}" y="${yTop}" width="${groupStep}" height="${yBase - yTop}"/><g>${bars}</g><text class="admin-svg-month" x="${x}" y="212" text-anchor="middle">${escapeHtml(formatMonth(point.label, locale))}</text><title>${escapeHtml(formatMonth(point.label, locale))} · ${escapeHtml(ariaText)}</title></g>`;
                }).join('');
                activityChart.setAttribute('viewBox', '0 0 720 224');
                activityChart.innerHTML = `${grid}<line class="admin-svg-baseline" x1="${plotStart}" y1="${yBase}" x2="${plotEnd}" y2="${yBase}"/>${groups}`;
                activityChart.querySelectorAll('[data-activity-index]').forEach((group) => {
                    const point = renderPoints[Number(group.dataset.activityIndex)];
                    const show = () => {
                        const sorted = series.map(([key, title]) => ({ key, title, value: Number(point[key]) || 0 })).filter((item) => activeSeries.has(item.key)).sort((a, b) => b.value - a.value);
                        activityTooltip.innerHTML = `<strong>${escapeHtml(formatMonth(point.label, locale))}</strong>${sorted.map((item) => `<span><i style="--tooltip-color:${seriesColors[item.key]}"></i>${escapeHtml(item.title)}<b>${item.value}</b></span>`).join('')}`;
                        activityTooltip.hidden = false;
                        const x = (Number(group.dataset.activityIndex) + .5) / renderPoints.length;
                        activityTooltip.style.left = `${Math.max(16, Math.min(84, x * 100))}%`;
                        activityTooltip.style.top = '6px';
                    };
                    group.addEventListener('pointerenter', show);
                    group.addEventListener('pointerleave', () => { if (!group.matches(':focus')) activityTooltip.hidden = true; });
                    group.addEventListener('focus', show);
                    group.addEventListener('blur', () => { activityTooltip.hidden = true; });
                });
                updateActivitySummary();
                activityWrap?.setAttribute('aria-busy', 'false');
            };
            if (activityLegend) {
                activityLegend.innerHTML = '';
                series.forEach(([key, title]) => {
                    const button = createLegendButton(title, key, seriesColors[key]);
                    button.addEventListener('click', () => {
                        if (activeSeries.has(key)) activeSeries.delete(key);
                        else activeSeries.add(key);
                        button.setAttribute('aria-pressed', String(activeSeries.has(key)));
                        button.classList.toggle('is-muted', !activeSeries.has(key));
                        renderActivity();
                    });
                    activityLegend.append(button);
                });
            }
            periodSelect?.addEventListener('change', renderActivity);
            renderActivity();

            const categoryRows = (data.listings_by_category || []).map((row) => ({ ...row, count: Math.max(0, Number(row.count) || 0) })).sort((a, b) => b.count - a.count);
            const categoryTotal = categoryRows.reduce((sum, row) => sum + row.count, 0);
            let categoriesExpanded = false;
            const renderCategories = () => {
                if (!categoriesTarget) return;
                if (!categoryRows.length || categoryTotal === 0) {
                    categoriesTarget.replaceChildren(createEmptyState(categoryRows.length ? labels.chart_all_zero : labels.chart_no_data, 'devices'));
                    categoriesTarget.setAttribute('aria-busy', 'false');
                    return;
                }
                const shownRows = !categoriesExpanded && categoryRows.length > 6
                    ? [...categoryRows.slice(0, 6), { label: labels.chart_others, count: categoryRows.slice(6).reduce((sum, row) => sum + row.count, 0), isOthers: true }]
                    : categoryRows;
                const circumference = 2 * Math.PI * 43;
                const gap = 3;
                const drawable = circumference - shownRows.length * gap;
                let offset = 0;
                const segments = shownRows.map((row, index) => {
                    const length = drawable * row.count / categoryTotal;
                    const segment = `<circle class="admin-category-segment" data-category-index="${index}" cx="56" cy="56" r="43" fill="none" stroke="${categoryPalette[index % categoryPalette.length]}" stroke-width="14" stroke-linecap="round" stroke-dasharray="${length} ${circumference - length}" stroke-dashoffset="${-offset}" tabindex="0" role="button" aria-label="${escapeHtml(row.label)}: ${row.count} (${Math.round(row.count / categoryTotal * 100)}%)"/>`;
                    offset += length + gap;
                    return segment;
                }).join('');
                const rowsMarkup = shownRows.map((row, index) => {
                    const color = categoryPalette[index % categoryPalette.length];
                    const percent = Math.round(row.count / categoryTotal * 100);
                    return `<button type="button" class="admin-breakdown-item" data-category-index="${index}" aria-label="${escapeHtml(row.label)}: ${row.count}, ${percent}%"><span class="admin-breakdown-label"><span class="admin-category-name"><i style="--category-color:${color}" aria-hidden="true"></i>${escapeHtml(row.label)}</span><strong>${row.count}</strong></span><span class="admin-breakdown-track"><i style="width:${percent}%;--category-color:${color}"></i></span></button>`;
                }).join('');
                const expand = categoryRows.length > 6 ? `<button type="button" class="admin-categories-toggle" data-category-expand aria-expanded="${categoriesExpanded}">${escapeHtml(categoriesExpanded ? labels.chart_show_less : labels.chart_show_all)}<span>${categoriesExpanded ? '−' : '+'}</span></button>` : '';
                categoriesTarget.innerHTML = `<div class="admin-category-donut" role="group" aria-label="${escapeHtml(labels.inventory_by_category)}"><svg viewBox="0 0 112 112"><circle class="admin-category-track" cx="56" cy="56" r="43" fill="none" stroke-width="14"/>${segments}</svg><span class="admin-category-center"><strong data-category-center-value>${categoryTotal}</strong><small data-category-center-label>${escapeHtml(labels.listings)}</small></span></div><div class="admin-category-list">${rowsMarkup}${expand}</div>`;
                const resetCenter = () => {
                    categoriesTarget.querySelector('[data-category-center-value]').textContent = categoryTotal;
                    categoriesTarget.querySelector('[data-category-center-label]').textContent = labels.listings;
                    categoriesTarget.querySelectorAll('.is-highlighted').forEach((item) => item.classList.remove('is-highlighted'));
                };
                categoriesTarget.querySelectorAll('[data-category-index]').forEach((item) => {
                    const index = Number(item.dataset.categoryIndex);
                    const row = shownRows[index];
                    const highlight = () => {
                        categoriesTarget.querySelectorAll(`[data-category-index="${index}"]`).forEach((match) => match.classList.add('is-highlighted'));
                        categoriesTarget.querySelector('[data-category-center-value]').textContent = row.count;
                        categoriesTarget.querySelector('[data-category-center-label]').textContent = `${row.label} · ${Math.round(row.count / categoryTotal * 100)}%`;
                    };
                    item.addEventListener('pointerenter', highlight);
                    item.addEventListener('pointerleave', resetCenter);
                    item.addEventListener('focus', highlight);
                    item.addEventListener('blur', resetCenter);
                    if (item.matches('circle')) item.addEventListener('keydown', (event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            highlight();
                        }
                    });
                });
                categoriesTarget.querySelector('[data-category-expand]')?.addEventListener('click', () => {
                    categoriesExpanded = !categoriesExpanded;
                    renderCategories();
                });
                categoriesTarget.setAttribute('aria-busy', 'false');
            };
            renderCategories();
            const renderBreakdown = (target, rows, isStatus = false) => {
                if (!target) return;
                if (!rows?.length) {
                    target.innerHTML = `<p class="admin-chart-empty">${escapeHtml(labels.no_results)}</p>`;
                    target.setAttribute('aria-busy', 'false');
                    return;
                }
                const max = Math.max(1, ...rows.map((row) => Number(row.count) || 0));
                target.innerHTML = rows.map((row, index) => {
                    const title = isStatus ? localizedStatus(row.status) : row.label;
                    const width = Math.max(4, ((Number(row.count) || 0) / max) * 100);
                    return `<div class="admin-breakdown-item"><div class="admin-breakdown-label"><span>${escapeHtml(title)}</span><strong>${Number(row.count) || 0}</strong></div><div class="admin-breakdown-track"><i class="tone-${index % 4}" style="width:${width}%"></i></div></div>`;
                }).join('');
                target.setAttribute('aria-busy', 'false');
            };
            renderBreakdown(orderStatusTarget, data.order_statuses || [], true);
            renderBreakdown(inspectionStatusTarget, data.inspection_statuses || [], true);
            renderBreakdown(governoratesTarget, data.orders_by_governorate || []);

            inspectionsTarget.innerHTML = data.recent_inspections.length
                ? data.recent_inspections.map((item) => `<article class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 text-sm"><div><strong>${escapeHtml(item.user || '—')}</strong><span class="mx-2 text-zinc-400">·</span>${escapeHtml(item.title)}<p class="mt-1 text-xs text-zinc-500">${escapeHtml(item.category || '—')}</p></div><span class="admin-status">${escapeHtml(localizedStatus(item.status))}</span></article>`).join('')
                : `<p class="px-5 py-8 text-center text-sm text-zinc-500">${escapeHtml(labels.no_inspections)}</p>`;
            inspectionsTarget.setAttribute('aria-busy', 'false');
            activityTarget.innerHTML = data.recent_activity.length
                ? data.recent_activity.map((item) => `<article class="px-5 py-4 text-sm"><strong>${escapeHtml(item.action)}</strong><p class="mt-1 text-zinc-600">${escapeHtml(item.actor || '—')} · ${escapeHtml(item.subject_type)} #${escapeHtml(item.subject_id)}</p><p class="mt-1 text-xs text-zinc-500">${escapeHtml(formatDate(item.created_at))}</p></article>`).join('')
                : `<p class="px-5 py-8 text-center text-sm text-zinc-500">${escapeHtml(labels.no_activity)}</p>`;
            activityTarget.setAttribute('aria-busy', 'false');
        } catch (error) {
            showErrorPanel(message, error, 'main');
            const chartError = (target) => {
                if (!target) return;
                target.querySelector('svg')?.setAttribute('hidden', 'hidden');
                target.querySelectorAll('.admin-chart-empty-state').forEach((item) => item.remove());
                target.append(createErrorState(error.message || labels.load_failed, labels.retry, () => loadDashboard()));
                target.setAttribute('aria-busy', 'false');
            };
            chartError(root.querySelector('[data-dashboard-sales-plot]'));
            chartError(root.querySelector('[data-dashboard-activity-wrap]'));
            if (categoriesTarget) {
                categoriesTarget.replaceChildren(createErrorState(error.message || labels.load_failed, labels.retry, () => loadDashboard()));
                categoriesTarget.setAttribute('aria-busy', 'false');
            }
            [statsTarget, financialTarget, inspectionsTarget, activityTarget, categoriesTarget, orderStatusTarget, inspectionStatusTarget, governoratesTarget].forEach((target) => {
                if (target) target.setAttribute('aria-busy', 'false');
            });
        }
    }

    async function loadSales(page = 1, clearMessage = true, append = false) {
        const target = root.querySelector('[data-sales-results]');
        const pager = root.querySelector('[data-sales-pagination]');
        const salesMessage = root.querySelector('[data-sales-message]');
        if (!target) return;
        if (append && state.salesLoading) return;
        state.salesLoading = true;
        state.salesPage = page;
        if (!append) showSkeletons(target, 4);
        if (clearMessage) displayMessage(salesMessage, '');
        try {
            const params = new URLSearchParams({ page: String(page), per_page: '12' });
            const term = root.querySelector('[data-sales-search]')?.value.trim();
            if (term) params.set('q', term);
            const payload = await request(`${paths.orders.sales}?${params}`);
            const markup = payload.data.length
                ? renderSales(payload.data)
                : (!append ? `<div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-10 text-center text-zinc-500 sm:col-span-2">${escapeHtml(labels.no_results)}</div>` : '');
            if (append) target.insertAdjacentHTML('beforeend', markup);
            else target.innerHTML = markup;
            target.setAttribute('aria-busy', 'false');
            if (pager) pager.innerHTML = pagerMarkup(payload.meta, 'sales');
            observeAdminPager('[data-sales-pagination]');
        } catch (error) {
            showErrorPanel(target, error, 'sales');
            if (pager) pager.innerHTML = '';
        } finally {
            state.salesLoading = false;
        }
    }

    async function loadOrders(page = 1) {
        await loadCollection(page);
        await loadSales(state.salesPage);
    }

    async function loadReports(page = 1) {
        await loadCollection(page);
    }

    const loadPage = (page = 1) => {
        if (moduleName === 'dashboard') return loadDashboard();
        if (moduleName === 'orders') return loadOrders(page);
        return loadCollection(page);
    };

    const showFormErrors = (target, error) => {
        const messages = Object.values(error.errors || {}).flat();
        target.textContent = messages.length ? messages.join(' ') : error.message;
    };

    const changeUserRole = async (button) => {
        const userId = button.dataset.userSaveRole;
        const select = root.querySelector(`[data-user-role="${CSS.escape(userId)}"]`);
        button.disabled = true;
        try {
            const payload = await request(paths.users.role.replace('__id__', encodeURIComponent(userId)), 'PATCH', { role: select.value });
            displayMessage(message, payload.message);
            await loadCollection(state.page, false);
        } catch (error) {
            displayMessage(message, error.message || labels.request_failed, true);
        } finally {
            button.disabled = false;
        }
    };

    const toggleUserActive = async (button) => {
        const user = state.items.get(String(button.dataset.userToggleActive));
        if (!user) return;
        button.disabled = true;
        try {
            const payload = await request(paths.users.active.replace('__id__', encodeURIComponent(user.id)), 'PATCH', { is_active: !user.is_active });
            displayMessage(message, payload.message);
            await loadCollection(state.page, false);
        } catch (error) {
            displayMessage(message, error.message || labels.request_failed, true);
        } finally {
            button.disabled = false;
        }
    };

    const updateReport = async (form) => {
        const reportId = form.dataset.reportId;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const payload = await request(paths.reports.update.replace('__id__', encodeURIComponent(reportId)), 'PATCH', {
                status: form.elements.status.value,
            });
            displayMessage(message, payload.message);
            await loadCollection(state.page, false);
        } catch (error) {
            displayMessage(message, error.message || labels.request_failed, true);
        } finally {
            button.disabled = false;
        }
    };

    const saveReview = async (form) => {
        const submissionId = form.dataset.reviewId;
        const button = form.querySelector('button[type="submit"]');
        const body = {
            status: form.elements.status.value,
            condition: form.elements.condition.value,
            brand: form.elements.brand.value || null,
            model: form.elements.model.value || null,
            device_type: form.elements.device_type.value || null,
            estimated_value: form.elements.estimated_value.value === '' ? null : Number(form.elements.estimated_value.value),
            notes: form.elements.notes.value || null,
        };
        button.disabled = true;
        try {
            const payload = await request(paths.inspections.review.replace('__id__', encodeURIComponent(submissionId)), 'PATCH', body);
            displayMessage(message, payload.message);
            await loadCollection(state.page, false);
        } catch (error) {
            displayMessage(message, error.message || labels.request_failed, true);
        } finally {
            button.disabled = false;
        }
    };

    const saveWalletAdjustment = async (form) => {
        const dialog = root.querySelector('[data-wallet-adjustment-dialog]');
        const errors = form.querySelector('[data-wallet-adjustment-errors]');
        const button = form.querySelector('button[type="submit"]');
        const body = {
            user_id: Number(form.elements.user_id.value),
            points: Number(form.elements.points.value),
            reason: form.elements.reason.value,
        };
        button.disabled = true;
        errors.textContent = '';
        try {
            const payload = await request(paths.orders.walletAdjustment, 'POST', body);
            dialog.close();
            form.reset();
            displayMessage(message, `${payload.message} ${labels.balance_after}: ${payload.data.balance_after}`);
        } catch (error) {
            showFormErrors(errors, error);
            displayMessage(message, error.message || labels.request_failed, true);
        } finally {
            button.disabled = false;
        }
    };

    const saveSaleAdjustment = async (form) => {
        const saleId = form.dataset.saleId;
        const dialog = root.querySelector('[data-sale-adjustment-dialog]');
        const errors = form.querySelector('[data-sale-adjustment-errors]');
        const button = form.querySelector('button[type="submit"]');
        const body = {
            sale_delta: Number(form.elements.sale_delta.value),
            commission_delta: Number(form.elements.commission_delta.value),
            seller_net_delta: Number(form.elements.seller_net_delta.value),
            reason: form.elements.reason.value,
        };
        button.disabled = true;
        errors.textContent = '';
        try {
            const payload = await request(paths.orders.saleAdjustment.replace('__id__', encodeURIComponent(saleId)), 'POST', body);
            dialog.close();
            form.reset();
            displayMessage(root.querySelector('[data-sales-message]'), payload.message);
            await loadSales(state.salesPage, false);
        } catch (error) {
            showFormErrors(errors, error);
            displayMessage(root.querySelector('[data-sales-message]'), error.message || labels.request_failed, true);
        } finally {
            button.disabled = false;
        }
    };

    const orderNoteDialog = root.querySelector('[data-order-note-dialog]');
    const orderNoteForm = root.querySelector('[data-order-note-form]');
    const orderNoteErrors = root.querySelector('[data-order-note-errors]');
    const orderNoteSubmit = orderNoteForm?.querySelector('[type="submit"]');

    root.querySelector('[data-order-note-close]')?.addEventListener('click', () => orderNoteDialog?.close());
    root.querySelector('[data-order-note-cancel]')?.addEventListener('click', () => orderNoteDialog?.close());
    orderNoteForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!orderNoteDialog || !orderNoteSubmit) return;
        const orderId = orderNoteDialog.dataset.orderId;
        orderNoteSubmit.disabled = true;
        orderNoteErrors.textContent = '';
        try {
            const url = paths.orders.note.replace('__id__', encodeURIComponent(orderId));
            const payload = await request(url, 'POST', { note: orderNoteForm.elements.note.value.trim() });
            orderNoteDialog.close();
            orderNoteForm.reset();
            displayMessage(message, payload.message || labels.order_note_sent);
        } catch (error) {
            showFormErrors(orderNoteErrors, error);
            displayMessage(message, error.message || labels.request_failed, true);
        } finally {
            orderNoteSubmit.disabled = false;
        }
    });

    root.addEventListener('click', async (event) => {
        const orderNoteButton = event.target.closest('[data-order-note]');
        if (orderNoteButton && orderNoteDialog && orderNoteForm) {
            orderNoteDialog.dataset.orderId = orderNoteButton.dataset.orderNote;
            orderNoteForm.reset();
            orderNoteErrors.textContent = '';
            orderNoteDialog.querySelector('[data-order-note-number]').textContent = orderNoteButton.dataset.orderNoteNumber;
            orderNoteDialog.showModal();
            return;
        }

        const markOrderUnreadButton = event.target.closest('[data-order-unread]');
        if (markOrderUnreadButton) {
            markOrderUnreadButton.disabled = true;
            try {
                const url = paths.orders.reviewed.replace('__id__', encodeURIComponent(markOrderUnreadButton.dataset.orderUnread));
                const payload = await request(url, 'PATCH', { is_read: false });
                showOrderToast(payload.message || labels.order_marked_unread);
                await loadCollection(state.page, false);
            } catch (error) {
                displayMessage(message, error.message || labels.request_failed, true);
                markOrderUnreadButton.disabled = false;
            }
            return;
        }

        const markOrderReviewedButton = event.target.closest('[data-order-reviewed]');
        if (markOrderReviewedButton) {
            markOrderReviewedButton.disabled = true;
            try {
                const url = paths.orders.reviewed.replace('__id__', encodeURIComponent(markOrderReviewedButton.dataset.orderReviewed));
                const payload = await request(url, 'PATCH', { is_read: true });
                showOrderToast(payload.message || labels.order_reviewed);
                await loadCollection(state.page, false);
            } catch (error) {
                displayMessage(message, error.message || labels.request_failed, true);
                markOrderReviewedButton.disabled = false;
            }
            return;
        }

        const approveOrderButton = event.target.closest('[data-order-approve]');
        if (approveOrderButton) {
            approveOrderButton.disabled = true;
            try {
                const url = paths.orders.approve.replace('__id__', encodeURIComponent(approveOrderButton.dataset.orderApprove));
                const payload = await request(url, 'PATCH', {});
                displayMessage(message, payload.message || labels.request_failed);
                await loadCollection(state.page, false);
            } catch (error) {
                displayMessage(message, error.message || labels.request_failed, true);
                approveOrderButton.disabled = false;
            }
            return;
        }

        const markInspectionReadButton = event.target.closest('[data-mark-inspection-read]');
        if (markInspectionReadButton) {
            markInspectionReadButton.disabled = true;
            try {
                const url = paths.inspections.read.replace('__id__', encodeURIComponent(markInspectionReadButton.dataset.markInspectionRead));
                const payload = await request(url, 'PATCH', {});
                displayMessage(message, payload.message);
                await loadCollection(state.page, false);
            } catch (error) {
                displayMessage(message, error.message || labels.request_failed, true);
                markInspectionReadButton.disabled = false;
            }
            return;
        }

        const confirmVisitButton = event.target.closest('[data-confirm-visit]');
        if (confirmVisitButton) {
            confirmVisitButton.disabled = true;
            try {
                const payload = await request(paths.inspections.visit.replace('__id__', encodeURIComponent(confirmVisitButton.dataset.confirmVisit)), 'POST', {});
                displayMessage(message, payload.message);
                await loadCollection(state.page, false);
            } catch (error) {
                displayMessage(message, error.message || labels.request_failed, true);
            } finally {
                confirmVisitButton.disabled = false;
            }
            return;
        }
        const retry = event.target.closest('[data-admin-retry]');
        if (retry) {
            if (retry.dataset.adminRetry === 'sales') await loadSales(state.salesPage);
            else await loadPage(state.page);
            return;
        }

        const pageButton = event.target.closest('[data-admin-page]');
        if (pageButton) {
            const page = Number(pageButton.dataset.adminPage);
            if (pageButton.dataset.adminPager === 'sales') await loadSales(page);
            else if (moduleName === 'orders') await loadCollection(page);
            else await loadCollection(page);
            return;
        }

        if (event.target.closest('[data-admin-create]')) {
            await openEditor();
            return;
        }
        if (event.target.closest('[data-admin-cancel]')) {
            root.querySelector('[data-admin-dialog]')?.close();
            return;
        }
        if (event.target.closest('[data-wallet-adjustment-open]')) {
            root.querySelector('[data-wallet-adjustment-dialog]')?.showModal();
            return;
        }
        if (event.target.closest('[data-wallet-adjustment-cancel]')) {
            root.querySelector('[data-wallet-adjustment-dialog]')?.close();
            return;
        }
        if (event.target.closest('[data-sale-adjustment-cancel]')) {
            root.querySelector('[data-sale-adjustment-dialog]')?.close();
            return;
        }

        const saleAdjustmentButton = event.target.closest('[data-sale-adjust]');
        if (saleAdjustmentButton) {
            const form = root.querySelector('[data-sale-adjustment-form]');
            form.dataset.saleId = saleAdjustmentButton.dataset.saleAdjust;
            root.querySelector('[data-sale-adjustment-dialog]')?.showModal();
            return;
        }

        const roleButton = event.target.closest('[data-user-save-role]');
        if (roleButton) {
            await changeUserRole(roleButton);
            return;
        }
        const activeButton = event.target.closest('[data-user-toggle-active]');
        if (activeButton) {
            await toggleUserActive(activeButton);
            return;
        }

        const action = event.target.closest('[data-admin-action]');
        if (!action) return;
        const item = state.items.get(String(action.dataset.id));
        if (!item) return;
        if (action.dataset.adminAction === 'edit') {
            await openEditor(item);
            return;
        }
        if (action.dataset.adminAction === 'delete') confirmAdminDelete(async () => {
            action.disabled = true;
            try {
                const payload = await request(paths[moduleName].delete.replace('__id__', encodeURIComponent(item.id)), 'DELETE');
                displayMessage(message, payload.message);
                await loadCollection(state.page, false);
            } catch (error) {
                displayMessage(message, error.message || labels.request_failed, true);
            } finally {
                action.disabled = false;
            }
        });
    });

    root.addEventListener('submit', async (event) => {
        if (event.target.matches('[data-admin-editor]')) {
            event.preventDefault();
            await submitEditor(event.target);
        } else if (event.target.matches('[data-review-id]')) {
            event.preventDefault();
            await saveReview(event.target);
        } else if (event.target.matches('[data-report-id]')) {
            event.preventDefault();
            await updateReport(event.target);
        } else if (event.target.matches('[data-wallet-adjustment-form]')) {
            event.preventDefault();
            await saveWalletAdjustment(event.target);
        } else if (event.target.matches('[data-sale-adjustment-form]')) {
            event.preventDefault();
            await saveSaleAdjustment(event.target);
        }
    });

    let searchTimer;
    root.querySelector('[data-admin-search]')?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadPage(1), 300);
    });
    root.querySelectorAll('[data-admin-filter]').forEach((filter) => {
        filter.addEventListener('change', () => loadPage(1));
    });
    root.querySelector('[data-admin-search-button]')?.addEventListener('click', () => loadPage(1));
    let salesSearchTimer;
    root.querySelector('[data-sales-search]')?.addEventListener('input', () => {
        clearTimeout(salesSearchTimer);
        salesSearchTimer = setTimeout(() => loadSales(1), 300);
    });
    root.querySelector('[data-sales-search-button]')?.addEventListener('click', () => loadSales(1));

    if ('IntersectionObserver' in window) {
        adminPagerObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const pager = entry.target;
                const buttons = [...pager.querySelectorAll('[data-admin-page]:not(:disabled)')];
                if (pager.matches('[data-sales-pagination]')) {
                    const nextButton = buttons.find((button) => Number(button.dataset.adminPage) > state.salesPage);
                    if (nextButton) loadSales(Number(nextButton.dataset.adminPage), false, true);
                    else adminPagerObserver.unobserve(pager);
                } else {
                    const nextButton = buttons.find((button) => Number(button.dataset.adminPage) > state.page);
                    if (nextButton) loadCollection(Number(nextButton.dataset.adminPage), false, true);
                    else adminPagerObserver.unobserve(pager);
                }
            });
        }, { rootMargin: '500px 0px' });
    }

    if (moduleName === 'dashboard') {
        loadDashboard();
    } else if (moduleName === 'orders') {
        loadOrders(1);
    } else {
        loadCollection(1);
    }
}
