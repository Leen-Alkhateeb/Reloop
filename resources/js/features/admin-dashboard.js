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
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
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
            form.dataset.itemId = item?.id ?? '';
            form.querySelector('[data-admin-dialog-title]').textContent = item ? labels.edit : labels.create;
            form.querySelector('[data-admin-form-errors]').textContent = '';
            form.querySelector('[data-admin-form-fields]').innerHTML = schema
                .map((field) => renderField(field, item, moduleName))
                .join('');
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
            const payload = await request(url, id ? 'PATCH' : 'POST', body);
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
        `<div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="text-lg font-bold">${escapeHtml(item.name)}</h2><p class="mt-1 text-sm text-zinc-600">${escapeHtml(item.address)}, ${escapeHtml(item.city)}</p></div><div class="flex flex-wrap justify-end gap-1"><span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-semibold">${escapeHtml(item.is_active ? labels.active : labels.inactive)}</span>${item.is_verified ? `<span class="rounded-full bg-lime-100 px-2 py-1 text-xs font-semibold">${escapeHtml(labels.verified_hub)}</span>` : ''}</div></div><p class="mt-4 text-sm text-zinc-600">${escapeHtml(labels.opening_hours)}: ${escapeHtml(item.working_hours || '—')}</p><p class="mt-1 text-xs text-zinc-500">${escapeHtml(labels.latitude)}: ${escapeHtml(item.latitude || '—')} · ${escapeHtml(labels.longitude)}: ${escapeHtml(item.longitude || '—')}</p><div class="mt-4 flex gap-2">${actionButton('edit', item.id, labels.edit)}${actionButton('delete', item.id, labels.delete, 'text-red-700')}</div>`
    )).join('');

    const renderRewards = (items) => items.map((item) => card(
        `<div class="flex items-start justify-between gap-3"><h2 class="text-lg font-bold">${escapeHtml(item.localized_name)}</h2><span class="rounded-full px-2.5 py-1 text-xs font-bold ${item.is_active ? 'bg-lime-100 text-lime-900' : 'bg-zinc-100 text-zinc-600'}">${escapeHtml(item.is_active ? labels.active : labels.inactive)}</span></div><p class="mt-2 text-sm text-zinc-600">${escapeHtml(item.localized_description || '—')}</p><p class="mt-3 text-sm font-semibold text-lime-800">${escapeHtml(labels.points_cost)}: ${item.points_cost} · ${escapeHtml(labels.stock)}: ${item.stock ?? '∞'}</p><div class="mt-4 flex gap-2">${actionButton('edit', item.id, labels.edit)}${actionButton('delete', item.id, labels.delete, 'text-red-700')}</div>`
    )).join('');

    const renderInspections = (items) => items.map((item) => {
        const ai = item.ai_analysis;
        const completed = Number(item.points_awarded) > 0;
        const statusSelect = `<select name="${completed ? 'status_display' : 'status'}" aria-label="${escapeHtml(labels.status)}" class="rounded-xl border-zinc-300" ${completed ? 'disabled' : ''}>${['pending_admin', 'approved', 'rejected'].map((value) => `<option value="${value}" ${value === (completed ? 'approved' : item.status) ? 'selected' : ''}>${escapeHtml(localizedStatus(value))}</option>`).join('')}</select>${completed ? '<input type="hidden" name="status" value="approved">' : ''}`;
        return card(
            `<div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-bold">${escapeHtml(item.title)}</h2><p class="mt-1 text-sm text-zinc-600">${escapeHtml(labels.submitted_by)} ${escapeHtml(item.user?.name)} · ${escapeHtml(item.category?.name)} · ${escapeHtml(localizedStatus(item.status))}</p>${ai ? `<p class="mt-2 text-sm text-zinc-600">AI: ${escapeHtml(ai.detected_item || '—')} · ${escapeHtml(localizedCondition(ai.condition))} · ${escapeHtml(ai.confidence ?? '—')}% · ${escapeHtml(ai.model || '—')}</p>` : ''}</div><a href="${escapeHtml(paths.inspections.webShow.replace('__id__', encodeURIComponent(item.id)))}" class="rounded-lg border px-3 py-2 text-sm font-semibold">${escapeHtml(labels.view_photos)} (${item.images_count})</a></div><form class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" data-review-id="${item.id}">${statusSelect}<select name="condition" aria-label="${escapeHtml(labels.condition)}" class="rounded-xl border-zinc-300">${['working', 'damaged', 'broken', 'unknown'].map((value) => `<option value="${value}" ${value === item.condition ? 'selected' : ''}>${escapeHtml(localizedCondition(value))}</option>`).join('')}</select><input name="brand" value="${escapeHtml(item.brand)}" placeholder="${escapeHtml(labels.brand)}" class="rounded-xl border-zinc-300"><input name="model" value="${escapeHtml(item.model)}" placeholder="${escapeHtml(labels.model)}" class="rounded-xl border-zinc-300"><input name="device_type" value="${escapeHtml(item.device_type)}" placeholder="${escapeHtml(labels.device_type)}" class="rounded-xl border-zinc-300"><input name="estimated_value" type="number" min="0" step="0.01" value="${escapeHtml(item.estimated_value)}" placeholder="${escapeHtml(labels.estimated_value)}" class="rounded-xl border-zinc-300"><input name="notes" value="${escapeHtml(item.rejection_reason)}" placeholder="${escapeHtml(labels.review_notes)}" class="rounded-xl border-zinc-300 sm:col-span-2"><button class="rounded-xl bg-gray-900 px-4 py-2 font-semibold text-white">${escapeHtml(labels.save_review)}</button></form>`
        );
    }).join('');

    const renderUsers = (items) => items.map((item) => card(
        `<div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="truncate text-lg font-bold">${escapeHtml(item.name)}</h2><p class="truncate text-sm text-zinc-600">${escapeHtml(item.email)}</p></div><span class="rounded-full px-2.5 py-1 text-xs font-bold ${item.is_active ? 'bg-lime-100 text-lime-900' : 'bg-zinc-100 text-zinc-600'}">${escapeHtml(item.is_active ? labels.active : labels.inactive)}</span></div><div class="mt-4 flex flex-wrap items-end gap-2"><label class="text-sm font-semibold">${escapeHtml(labels.role)}<select class="mt-1 block rounded-lg border-zinc-300" data-user-role="${item.id}">${Object.entries(labels.roles).map(([value, name]) => `<option value="${value}" ${item.role === value ? 'selected' : ''}>${escapeHtml(name)}</option>`).join('')}</select></label><button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" data-user-save-role="${item.id}">${escapeHtml(labels.save)}</button><button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" data-user-toggle-active="${item.id}">${escapeHtml(item.is_active ? labels.deactivate : labels.activate)}</button></div>`
    )).join('');

    const renderOrders = (items) => items.map((item) => card(
        `<div class="flex items-start justify-between gap-3"><div><h2 class="text-lg font-bold">${escapeHtml(item.order_number)}</h2><p class="mt-1 text-sm text-zinc-600">${escapeHtml(item.product || '—')}</p></div><span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold">${escapeHtml(localizedStatus(item.status))}</span></div><dl class="mt-4 grid grid-cols-2 gap-3 text-sm"><div><dt class="text-zinc-500">${escapeHtml(labels.buyer)}</dt><dd class="font-medium">${escapeHtml(item.buyer || '—')}</dd></div><div><dt class="text-zinc-500">${escapeHtml(labels.seller)}</dt><dd class="font-medium">${escapeHtml(item.seller || '—')}</dd></div><div><dt class="text-zinc-500">${escapeHtml(labels.total)}</dt><dd class="font-semibold">${formatMoney(item.total)} JOD</dd></div><div><dt class="text-zinc-500">${escapeHtml(labels.quantity)}</dt><dd>${item.quantity}</dd></div></dl>`
    )).join('');

    const renderSales = (items) => items.map((item) => card(
        `<div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="text-lg font-bold">${escapeHtml(item.order_number)}</h3><p class="mt-1 text-sm text-zinc-600">${escapeHtml(labels.seller)}: ${escapeHtml(item.seller || '—')} · ${escapeHtml(formatDate(item.completed_at))}</p></div><button type="button" class="rounded-lg border px-3 py-2 text-sm font-semibold" data-sale-adjust="${item.id}">${escapeHtml(labels.record_adjustment)}</button></div><dl class="mt-4 grid grid-cols-1 gap-2 text-sm sm:grid-cols-3"><div><dt class="text-zinc-500">${escapeHtml(labels.sale)}</dt><dd class="font-semibold">${formatMoney(item.adjusted_sale_amount)} JOD ${item.adjustments.length ? `<span class="text-xs text-zinc-500">(${formatMoney(item.sale_amount)} ${escapeHtml(labels.original)})</span>` : ''}</dd></div><div><dt class="text-zinc-500">${escapeHtml(labels.commission)}</dt><dd class="font-semibold">${formatMoney(item.adjusted_commission_amount)} JOD</dd></div><div><dt class="text-zinc-500">${escapeHtml(labels.seller_net)}</dt><dd class="font-semibold">${formatMoney(item.adjusted_seller_net_amount)} JOD</dd></div></dl>${item.adjustments.length ? `<div class="mt-4 border-t border-zinc-100 pt-3"><h4 class="text-sm font-bold">${escapeHtml(labels.adjustment_history)}</h4><ul class="mt-2 space-y-2 text-xs text-zinc-600">${item.adjustments.map((adjustment) => `<li>${escapeHtml(adjustment.reason)} · ${escapeHtml(adjustment.created_at ? formatDate(adjustment.created_at) : '—')} · ${escapeHtml(labels.sale)} ${formatMoney(adjustment.sale_delta)} / ${escapeHtml(labels.commission)} ${formatMoney(adjustment.commission_delta)}</li>`).join('')}</ul></div>` : ''}`
    )).join('');

    const renderReports = (items) => items.map((item) => card(
        `<div class="flex flex-wrap items-start justify-between gap-3"><div class="min-w-0"><p class="text-sm font-bold">${escapeHtml(item.reporter || '—')} · ${escapeHtml(item.reportable_type)} #${item.reportable_id}</p><p class="mt-2 break-words text-sm text-zinc-700">${escapeHtml(item.reason)}</p><p class="mt-2 text-xs text-zinc-500">${escapeHtml(formatDate(item.created_at))}</p></div><span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold">${escapeHtml(localizedStatus(item.status))}</span></div><form class="mt-4 flex flex-wrap items-end gap-2" data-report-id="${item.id}"><label class="text-sm font-semibold">${escapeHtml(labels.status)}<select name="status" class="mt-1 block rounded-lg border-zinc-300">${['open', 'resolved', 'dismissed'].map((value) => `<option value="${value}" ${item.status === value ? 'selected' : ''}>${escapeHtml(localizedStatus(value))}</option>`).join('')}</select></label><button class="rounded-lg bg-gray-900 px-3 py-2 text-sm font-semibold text-white">${escapeHtml(labels.save)}</button></form>`
    )).join('');

    const renderCollection = (items) => {
        const renderers = {
            categories: renderCategories,
            listings: renderListings,
            hubs: renderHubs,
            rewards: renderRewards,
            inspections: renderInspections,
            users: renderUsers,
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
            if (moduleName === 'listings') await loadCategoryOptions();
            const params = filterParams(page);
            const payload = await request(`${paths[moduleName].index}?${params}`);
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
        displayMessage(message, '');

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
            financialTarget.innerHTML = [
                [labels.completed_sales, data.financial.sales],
                [labels.commission, data.financial.commission],
                [labels.seller_net, data.financial.seller_net],
            ].map(([title, value]) => `<article class="admin-money"><span>${escapeHtml(title)}</span><strong>${formatMoney(value)} JOD</strong></article>`).join('');
            financialTarget.setAttribute('aria-busy', 'false');
            const salesTotal = root.querySelector('[data-dashboard-sales-total]');
            if (salesTotal) salesTotal.textContent = `${formatMoney(data.financial.sales)} JOD`;
            const chartPoints = data.monthly_sales || [];
            const salesChart = root.querySelector('[data-dashboard-chart]');
            const chartLabels = root.querySelector('[data-dashboard-chart-labels]');
            if (salesChart && chartPoints.length) {
                const maximum = Math.max(1, ...chartPoints.map((point) => Number(point.amount) || 0));
                const xStart = 72;
                const xWidth = 632;
                const yTop = 22;
                const yBase = 158;
                const plotHeight = yBase - yTop;
                const step = xWidth / chartPoints.length;
                const barWidth = Math.min(54, step * 0.5);
                const grid = [0, 0.5, 1].map((ratio) => {
                    const y = yBase - plotHeight * ratio;
                    const amount = maximum * ratio;
                    return `<line class="admin-svg-grid" x1="${xStart}" y1="${y}" x2="710" y2="${y}"/><text class="admin-svg-axis" x="${xStart - 10}" y="${y + 4}" text-anchor="end">${escapeHtml(formatMoney(amount))}</text>`;
                }).join('');
                const bars = chartPoints.map((point, index) => {
                    const amount = Math.max(0, Number(point.amount) || 0);
                    const height = amount ? Math.max(3, (amount / maximum) * plotHeight) : 0;
                    const x = xStart + (index * step) + ((step - barWidth) / 2);
                    const y = yBase - height;
                    const tone = amount === maximum && amount > 0 ? 'is-peak' : '';
                    return `<rect class="admin-sales-bar ${tone}" x="${x}" y="${y}" width="${barWidth}" height="${height}" rx="8"><title>${escapeHtml(point.label)} · ${formatMoney(amount)} JOD</title></rect>`;
                }).join('');
                salesChart.innerHTML = `${grid}<line class="admin-svg-baseline" x1="${xStart}" y1="${yBase}" x2="710" y2="${yBase}"/>${bars}`;
                if (chartLabels) chartLabels.innerHTML = chartPoints.map((point) => `<span>${escapeHtml(point.label)}</span>`).join('');
            }

            const activityPoints = data.monthly_activity || [];
            const series = [
                ['users', '#789c48'],
                ['listings', '#264735'],
                ['orders', '#5c9580'],
                ['inspections', '#aacb70'],
            ];
            if (activityChart && activityPoints.length) {
                const plotStart = 126;
                const plotWidth = 528;
                const step = plotWidth / activityPoints.length;
                const barWidth = Math.min(34, step * 0.46);
                const rows = series.map(([key, color], seriesIndex) => {
                    const rowTop = 8 + (seriesIndex * 46);
                    const baseline = rowTop + 31;
                    const maximum = Math.max(1, ...activityPoints.map((point) => Number(point[key]) || 0));
                    const bars = activityPoints.map((point, index) => {
                        const value = Math.max(0, Number(point[key]) || 0);
                        const height = value ? Math.max(2, (value / maximum) * 23) : 0;
                        const x = plotStart + (index * step) + ((step - barWidth) / 2);
                        return `<rect x="${x}" y="${baseline - height}" width="${barWidth}" height="${height}" rx="5" fill="${color}" opacity=".9"><title>${escapeHtml(point.label)} · ${escapeHtml(labels[key])}: ${value}</title></rect>`;
                    }).join('');
                    const latest = Number(activityPoints.at(-1)[key]) || 0;
                    return `<line class="admin-svg-row" x1="${plotStart}" y1="${baseline}" x2="654" y2="${baseline}"/><text class="admin-svg-row-label" x="0" y="${rowTop + 20}">${escapeHtml(labels[key])}</text>${bars}<text class="admin-svg-row-value" x="710" y="${rowTop + 20}" text-anchor="end">${latest}</text>`;
                }).join('');
                const monthLabels = activityPoints.map((point, index) => {
                    const x = plotStart + (index * step) + (step / 2);
                    return `<text class="admin-svg-month" x="${x}" y="207" text-anchor="middle">${escapeHtml(point.label)}</text>`;
                }).join('');
                activityChart.innerHTML = `${rows}${monthLabels}`;
                if (activityLabels) activityLabels.innerHTML = '';
            }
            const renderBreakdown = (target, rows, isStatus = false) => {
                if (!target) return;
                if (!rows?.length) {
                    target.innerHTML = `<p class="admin-chart-empty">${escapeHtml(labels.no_results)}</p>`;
                    target.setAttribute('aria-busy', 'false');
                    return;
                }
                const max = Math.max(1, ...rows.map((row) => Number(row.count) || 0));
                const donut = target === categoriesTarget ? (() => {
                    const total = rows.reduce((sum, row) => sum + (Number(row.count) || 0), 0);
                    const palette = ['#b5df51', '#84a94d', '#557e4e', '#1e7162', '#55a394', '#9cbd8a'];
                    let cursor = 0;
                    const segments = rows.map((row, index) => {
                        const start = cursor;
                        cursor += total ? (Number(row.count) || 0) / total * 100 : 0;
                        return `${palette[index % palette.length]} ${start}% ${cursor}%`;
                    }).join(', ');
                    return `<div class="admin-category-donut" style="--donut:${segments}"><span><strong>${total}</strong><small>${escapeHtml(labels.listings)}</small></span></div>`;
                })() : '';
                target.innerHTML = donut + rows.map((row, index) => {
                    const title = isStatus ? localizedStatus(row.status) : row.label;
                    const width = Math.max(4, ((Number(row.count) || 0) / max) * 100);
                    return `<div class="admin-breakdown-item"><div class="admin-breakdown-label"><span>${escapeHtml(title)}</span><strong>${Number(row.count) || 0}</strong></div><div class="admin-breakdown-track"><i class="tone-${index % 4}" style="width:${width}%"></i></div></div>`;
                }).join('');
                target.setAttribute('aria-busy', 'false');
            };
            renderBreakdown(categoriesTarget, data.listings_by_category || []);
            renderBreakdown(orderStatusTarget, data.order_statuses || [], true);
            renderBreakdown(inspectionStatusTarget, data.inspection_statuses || [], true);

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
            [statsTarget, financialTarget, inspectionsTarget, activityTarget, categoriesTarget, orderStatusTarget, inspectionStatusTarget].forEach((target) => {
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

    root.addEventListener('click', async (event) => {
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
