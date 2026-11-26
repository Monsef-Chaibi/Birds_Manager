<div x-data="modalManager()" x-on:keydown.escape.window="close()" x-on:bird-manager-modal-show="show($event.detail.url, $event.detail.title)" x-cloak>
    <div x-ref="overlay" hidden style="display: none" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" @click.self="close()">
        <section x-ref="dialog" hidden style="display: none" class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white shadow-2xl dark:bg-[#1B5E20]" role="dialog" aria-modal="true" aria-labelledby="modal-title">
            <header class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white/95 px-6 py-4 backdrop-blur dark:border-slate-800 dark:bg-[#1B5E20]/95">
                <h2 id="modal-title" x-ref="title" class="text-lg font-black"></h2>
                <button type="button" class="bm-compact-control grid h-9 w-9 place-items-center rounded-xl text-xl text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800" @click="close()" aria-label="{{ __('Close modal') }}">&times;</button>
            </header>
            <div class="p-6" x-ref="body"></div>
        </section>
    </div>
</div>

<div id="bird-manager-toasts" class="fixed right-5 top-5 z-[60] w-[min(22rem,calc(100vw-2.5rem))] space-y-2"></div>

@once
@push('scripts')
<script>
function showToast(message, type = 'success') {
    const container = document.getElementById('bird-manager-toasts');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `rounded-2xl px-4 py-3 text-sm font-bold text-white shadow-xl ${type === 'error' ? 'bg-rose-600' : 'bg-emerald-600'}`;
    toast.textContent = message;
    container.append(toast);
    setTimeout(() => toast.remove(), 3500);
}

function modalManager() {
    return {
        loading: false,
        async show(url, title = 'Details') {
            this.$refs.title.textContent = title;
            this.$refs.overlay.hidden = false;
            this.$refs.overlay.style.display = 'flex';
            this.$refs.dialog.hidden = false;
            this.$refs.dialog.style.display = 'block';
            this.loading = true;
            this.$refs.body.innerHTML = '<div class="grid min-h-32 place-items-center text-sm text-slate-400"><span class="animate-pulse">Loading…</span></div>';
            try {
                const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } });
                if (!response.ok) throw new Error('Unable to load this form.');
                this.$refs.body.innerHTML = await response.text();
                this.$nextTick(() => this.bindForm());
            } catch (error) {
                this.$refs.body.innerHTML = `<p class="rounded-xl bg-rose-50 p-4 text-sm font-semibold text-rose-700">${error.message}</p>`;
            } finally { this.loading = false; }
        },
        close() {
            this.$refs.overlay.hidden = true;
            this.$refs.overlay.style.display = 'none';
            this.$refs.dialog.hidden = true;
            this.$refs.dialog.style.display = 'none';
            this.$refs.body.innerHTML = '';
        },
        bindForm() {
            const form = this.$refs.body.querySelector('form[data-modal-form]');
            if (!form) return;
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                this.loading = true;
                form.querySelector('[data-submit]')?.setAttribute('disabled', 'disabled');
                form.querySelector('[data-submit]')?.classList.add('opacity-60');
                form.querySelectorAll('[data-error]').forEach(error => error.textContent = '');
                try {
                    const response = await fetch(form.action, {
                        method: form.method || 'POST',
                        body: new FormData(form),
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    const data = await response.json();
                    if (!response.ok) {
                        if (response.status === 422) Object.entries(data.errors || {}).forEach(([field, messages]) => {
                            form.querySelector(`[data-error="${field}"]`)?.replaceChildren(document.createTextNode(messages[0]));
                        });
                        throw new Error(data.message || 'Please check the highlighted fields.');
                    }
                    this.close();
                    window.dispatchEvent(new CustomEvent('bird-manager:changed', { detail: data }));
                    showToast(data.message || 'Saved successfully.');
                } catch (error) {
                    showToast(error.message, 'error');
                } finally {
                    this.loading = false;
                    form.querySelector('[data-submit]')?.removeAttribute('disabled');
                    form.querySelector('[data-submit]')?.classList.remove('opacity-60');
                }
            });
            this.$refs.body.querySelectorAll('form[data-ajax-form]').forEach(form => form.addEventListener('submit', async event => {
                event.preventDefault();
                const response = await fetch(form.action, { method: form.method || 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Unable to update activity.');
                this.close();
                window.dispatchEvent(new CustomEvent('bird-manager:changed', { detail: data }));
                showToast(data.message || 'Updated successfully.');
            }));
        }
    };
}

function recordPicker(initiallySelected = [], multiple = false, targetId = null, initialSelectedLabel = '') {
    return {
        selectedIds: initiallySelected.map(Number),
        multiple,
        targetId,
        search: '',
        selectedLabel: initialSelectedLabel,
        open: false,
        init() {
            if (!this.targetId) return;

            const target = document.getElementById(this.targetId);
            if (!target) throw new Error(`Missing picker target: ${this.targetId}`);

            const syncFromTarget = () => {
                this.selectedIds = target.value ? [Number(target.value)] : [];
            };
            target.addEventListener('change', syncFromTarget);
            target.addEventListener('record-picker-sync', syncFromTarget);
            syncFromTarget();
        },
        select(id) {
            const selectedId = id === null ? null : Number(id);

            if (this.multiple) {
                this.selectedIds = selectedId === null
                    ? []
                    : this.selectedIds.includes(selectedId)
                        ? this.selectedIds.filter(id => id !== selectedId)
                        : [...this.selectedIds, selectedId];
            } else {
                this.selectedIds = selectedId === null ? [] : [selectedId];
            }

            this.search = '';

            if (this.targetId) {
                const target = document.getElementById(this.targetId);
                target.value = this.selectedIds[0] ?? '';
                target.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
    };
}

document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-modal-url]');
    if (!trigger) return;
    event.preventDefault();
    const modal = document.querySelector('[x-data="modalManager()"]');
    modal?.dispatchEvent(new CustomEvent('bird-manager-modal-show', {
        detail: { url: trigger.dataset.modalUrl, title: trigger.dataset.modalTitle || trigger.textContent.trim() }
    }));
});
</script>
@endpush
@endonce
