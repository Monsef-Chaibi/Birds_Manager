<div x-on:bird-manager:changed.window="$event.detail?.egg && $wire.$refresh()">
    <div data-egg-filters class="mb-5 grid gap-3 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_auto] lg:items-end">
        <label class="text-sm font-bold">{{ __('Search eggs') }}
            <input type="search" wire:model.live.debounce.300ms="search" maxlength="120"
                placeholder="{{ __('Egg number, species, cage, or parent...') }}"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
        </label>
        <x-record-picker :items="$cages" kind="cage" label="Cage" wire-model="cageId" :selected="$cageId"
            empty-label="All cages" placeholder="Search cages..." :dropdown="true" />
        <label class="text-sm font-bold">{{ __('Species') }}
            <select wire:model.live="species" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                <option value="">{{ __('All species') }}</option>
                @foreach ($speciesOptions as $speciesOption)
                    <option value="{{ $speciesOption }}">{{ __($speciesOption) }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-bold">{{ __('Egg status') }}
            <select wire:model.live="status" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $eggStatus)
                    <option value="{{ $eggStatus }}">{{ __($eggStatus) }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-center gap-3">
            <button type="button" wire:click="clearFilters"
                class="rounded-xl border px-4 py-2.5 text-center text-sm font-bold">{{ __('Clear') }}</button>
            <span wire:loading class="text-xs font-bold text-emerald-700">{{ __('Updating...') }}</span>
        </div>
    </div>

    <div id="egg-list">
        <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <div class="overflow-x-auto">
                <table class="block w-full text-start xl:table xl:min-w-[1050px] xl:table-fixed">
                    <thead data-egg-header class="{{ $eggs->isEmpty() ? 'hidden' : 'xl:table-header-group' }} hidden bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:bg-slate-900/40 dark:text-slate-300 dark:xl:bg-slate-900/40">
                        <tr>
                            <th scope="col" class="w-[12%] px-5 py-4">{{ __('Egg') }}</th>
                            <th scope="col" class="w-[10%] px-5 py-4">{{ __('Cage') }}</th>
                            <th scope="col" class="w-[22%] px-5 py-4">{{ __('Parents') }}</th>
                            <th scope="col" class="w-[18%] px-5 py-4">{{ __('Laying details') }}</th>
                            <th scope="col" class="w-[18%] px-5 py-4">{{ __('Hatch window') }}</th>
                            <th scope="col" class="w-[20%] px-5 py-4">{{ __('Status and actions') }}</th>
                        </tr>
                    </thead>
                    <tbody data-egg-rows class="block space-y-3 p-3 xl:table-row-group xl:space-y-0 xl:p-0 xl:divide-y xl:divide-slate-100 dark:xl:divide-slate-800">
                        @forelse ($eggs as $egg)
                            @include('eggs._row', ['egg' => $egg])
                        @empty
                            <tr data-empty-eggs class="block rounded-2xl border border-slate-100 bg-white dark:border-slate-800 dark:bg-[#1B5E20] xl:table-row xl:rounded-none xl:border-0 xl:bg-transparent dark:xl:bg-transparent">
                                <td colspan="6" class="block p-10 text-center xl:table-cell">
                                    <h2 class="font-black">{{ __('No eggs registered yet') }}</h2>
                                    <p class="mt-2 text-sm text-slate-500">{{ __('Choose a cage with assigned male and female birds to register its first egg.') }}</p>
                                    <a href="{{ route('cages.index') }}" class="mt-4 inline-flex rounded-xl border px-4 py-2 text-sm font-bold">{{ __('View cages') }}</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-5">{{ $eggs->links() }}</div>
    </div>
</div>
