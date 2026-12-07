<dialog id="inspection-delete-dialog" class="w-[min(92vw,30rem)] rounded-2xl border border-zinc-200 bg-white p-0 text-gray-900 shadow-2xl backdrop:bg-slate-950/60">
  <form id="inspection-delete-form" method="POST" class="p-6">
    @csrf
    @method('DELETE')
    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-red-50 text-red-700"><span class="material-symbols-outlined" aria-hidden="true">delete</span></span>
    <h2 class="mt-4 text-xl font-bold">{{ __('ui.confirm_delete_inspection_title') }}</h2>
    <p class="mt-2 text-sm leading-6 text-zinc-600">{{ __('ui.confirm_delete_inspection') }}</p>
    <div class="mt-6 flex flex-wrap justify-end gap-3">
      <button type="button" data-inspection-delete-cancel class="min-h-11 rounded-xl border border-zinc-300 px-4 font-bold text-zinc-700 transition hover:bg-zinc-50">{{ __('ui.cancel') }}</button>
      <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-red-700 px-4 font-bold text-white transition hover:bg-red-800"><span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>{{ __('ui.inspection_delete') }}</button>
    </div>
  </form>
</dialog>
@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('inspection-delete-dialog');
    const form = document.getElementById('inspection-delete-form');

    if (!(dialog instanceof HTMLDialogElement) || !(form instanceof HTMLFormElement)) return;

    document.querySelectorAll('[data-inspection-delete-open]').forEach((button) => {
        button.addEventListener('click', () => {
            form.action = button.dataset.action;
            dialog.showModal();
        });
    });

    dialog.querySelector('[data-inspection-delete-cancel]').addEventListener('click', () => dialog.close());
})();
</script>
@endpush
