@extends('layouts.app', ['heading' => 'Egg Management'])
@section('content')
    <x-page-hero class="mb-6" eyebrow="Breeding care" title="Follow every egg from lay to hatch"
        description="Track saved parents, incubation dates, and estimated hatch windows. Dates are estimates, not guarantees."
        icon="egg">
        <a href="{{ route('eggs.create') }}" data-modal-url="{{ route('eggs.create', ['modal' => 1]) }}"
            data-modal-title="{{ __('Register egg') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Add egg') }}
        </a>
    </x-page-hero>
    <form data-egg-filters method="GET" action="{{ route('eggs.index') }}" class="mb-5 grid gap-3 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto_auto] lg:items-end">
        <x-record-picker :items="$cages" kind="cage" label="Cage" name="cage_id"
            :selected="$filters['cage_id'] ?? ''" empty-label="All cages" placeholder="Search cages..."
            :dropdown="true" />
        <label class="text-sm font-bold">{{ __('Species') }}
            <select name="species" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                <option value="">{{ __('All species') }}</option>
                @foreach ($speciesOptions as $species)
                    <option value="{{ $species }}" @selected(($filters['species'] ?? '') === $species)>{{ $species }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-bold">{{ __('Egg status') }}
            <select name="status" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __($status) }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white">{{ __('Filter') }}</button>
        <a href="{{ route('eggs.index') }}" class="rounded-xl border px-4 py-2.5 text-center text-sm font-bold">{{ __('Clear') }}</a>
    </form>
    <div id="egg-list">
        <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <div data-egg-rows>
                @forelse ($eggs as $egg)
                    @include('eggs._row', ['egg' => $egg])
                @empty
                    <div data-empty-eggs class="p-10 text-center">
                <h2 class="font-black">{{ __('No eggs registered yet') }}</h2>
                <p class="mt-2 text-sm text-slate-500">{{ __('Choose a cage with assigned male and female birds to register its first egg.') }}</p>
                <a href="{{ route('cages.index') }}" class="mt-4 inline-flex rounded-xl border px-4 py-2 text-sm font-bold">{{ __('View cages') }}</a>
                    </div>
                @endforelse
            </div>
        </div>
        <div class="mt-5">{{ $eggs->links() }}</div>
    </div>
@endsection
@push('scripts')
    @include('eggs._scripts')
    <script>
        window.addEventListener('bird-manager:changed', event => {
            const { egg, rowHtml } = event.detail || {};
            const filterForm = document.querySelector('[data-egg-filters]');
            const rows = document.querySelector('[data-egg-rows]');

            if (!egg || !rowHtml || !filterForm || !rows) {
                return;
            }

            const cageId = filterForm.elements.namedItem('cage_id').value;
            const species = filterForm.elements.namedItem('species').value;
            const status = filterForm.elements.namedItem('status').value;

            if ((cageId && String(egg.cage_id) !== cageId) || (species && egg.species !== species) || (status && egg.status !== status)) {
                return;
            }

            if (document.getElementById(`egg-row-${egg.id}`)) {
                return;
            }

            const row = new DOMParser().parseFromString(rowHtml, 'text/html').body.firstElementChild;
            if (!row) {
                return;
            }

            rows.querySelector('[data-empty-eggs]')?.remove();
            rows.prepend(row);
        });
    </script>
@endpush
