<div>
    <x-page-hero class="mb-6" eyebrow="Bird collection" title="Get to know your whole flock"
        description="Find each bird, review its record, and keep its home and care information close." icon="bird">
        <button type="button" wire:click="openCreateModal"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Add bird') }}
        </button>
    </x-page-hero>
    <div x-data="{ open: false }" class="relative mb-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @if ($search)
                    <span class="bm-chip rounded-full px-3 py-1.5 text-xs font-bold">{{ $search }} <button
                            class="bm-compact-control" wire:click="$set('search', '')">×</button></span>
                    @endif @if ($speciesFilter)
                        <span class="bm-chip rounded-full px-3 py-1.5 text-xs font-bold">{{ $speciesFilter }} <button
                                class="bm-compact-control" wire:click="$set('speciesFilter', '')">×</button></span>
                        @endif @if ($cageFilter)
                            <span class="bm-chip rounded-full px-3 py-1.5 text-xs font-bold">{{ __('Cage') }} <button
                                    class="bm-compact-control" wire:click="$set('cageFilter', '')">×</button></span>
                        @endif
            </div>
            <button type="button" @click="open=!open"
                class="bm-button-outline inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold"><i
                    data-lucide="filter" class="h-4 w-4"></i> {{ __('Filters') }} @if ($search || $speciesFilter || $cageFilter)
                    <span
                        class="grid h-5 min-w-5 place-items-center rounded-full bg-[#66BB6A] px-1 text-[10px] text-white">!</span>
                @endif
            </button>
        </div>
        <div x-cloak x-show="open" x-transition @click.outside="open=false"
            class="bm-filter-panel absolute end-0 top-12 z-30 w-full max-w-2xl rounded-2xl bg-white p-4 dark:bg-[#1B5E20]">
            <div class="grid gap-3 sm:grid-cols-2"><input wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search name or ring number...') }}"
                    class="bm-control rounded-xl px-3 py-2.5 text-sm"><select wire:model.live="speciesFilter"
                    class="bm-control rounded-xl px-3 py-2.5 text-sm">
                    <option value="">{{ __('All species') }}</option>
                    @foreach ($speciesOptions as $option)
                        <option value="{{ $option }}">{{ __($option) }}</option>
                    @endforeach
                </select>
                <div class="sm:col-span-2"><x-record-picker :items="$cages" kind="cage" label="Cage"
                        wire-model="cageFilter" :selected="$cageFilter" empty-label="All cages"
                        placeholder="Search cages..." /></div>
            </div>
            <div class="mt-3 flex justify-end"><span wire:loading
                    class="text-xs font-bold text-[#1B5E20]">{{ __('Updating...') }}</span></div>
        </div>
    </div>
    <div class="overflow-x-auto rounded-3xl bg-white shadow-sm dark:bg-[#1B5E20]">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead
                class="border-b border-slate-100 text-xs uppercase tracking-wider text-slate-400 dark:border-slate-800">
                <tr>
                    <th class="p-5">{{ __('Name') }}</th>
                    <th>{{ __('Ring number') }}</th>
                    <th>{{ __('Species') }}</th>
                    <th>{{ __('Mutation') }}</th>
                    <th>{{ __('Gender') }}</th>
                    <th>{{ __('Cage') }}</th>
                    <th>{{ __('QR') }}</th>
                    <th class="p-5 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($birds as $bird)
                    <tr wire:key="bird-{{ $bird->id }}"
                        data-modal-url="{{ route('birds.show', [$bird, 'modal' => 1]) }}"
                        data-modal-title="{{ $bird->name ?: $bird->ring_number }}"
                        class="cursor-pointer hover:bg-emerald-50/50 dark:hover:bg-slate-800">
                        <td class="p-5 font-black">{{ $bird->name ?: '—' }}</td>
                        <td class="text-slate-500">{{ $bird->ring_number ?: '—' }}</td>
                        <td>{{ __($bird->species) }}</td>
                        <td>{{ __($bird->color_mutations) }}</td>
                        <td>{{ __($bird->gender) }}</td>
                        <td class="font-bold text-emerald-600">
                            {{ $bird->currentCage->first()?->name ?? __('Unassigned') }}</td>
                        <td><a href="{{ route('qr.bird.scan', $bird->qr_token) }}"
                                class="text-xs font-bold text-[#1B5E20]"
                                onclick="event.stopPropagation()">{{ __('QR') }}</a></td>
                        <td class="p-3 text-right">
                            <form method="POST" action="{{ route('birds.destroy', $bird) }}"
                                data-swal-confirm="{{ __('Delete this bird?') }}" onclick="event.stopPropagation()">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    aria-label="{{ __('Delete') }} {{ $bird->name ?: $bird->ring_number }}"
                                    class="rounded-lg px-2.5 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:hover:bg-rose-500/10">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-12 text-center text-slate-500">{{ __('No birds found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $birds->links() }}</div>

    @if ($showCreateModal)
        <div x-data x-cloak x-show="true" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            wire:keydown.escape="closeCreateModal">
            <section x-transition.scale.95 class="w-full max-w-2xl rounded-3xl bg-white shadow-2xl dark:bg-[#1B5E20]"
                @click.outside="$wire.closeCreateModal()">
                <header
                    class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-slate-800">
                    <h2 class="text-lg font-black">{{ __('Add a bird') }}</h2><button type="button"
                        wire:click="closeCreateModal" aria-label="{{ __('Close') }}"
                        class="bm-compact-control text-2xl text-slate-400">&times;</button>
                </header>
                <form wire:submit="saveBird" class="space-y-5 p-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-bold">{{ __('Name') }} <span
                                class="font-normal text-slate-400">({{ __('optional if ring number is entered') }})</span><input
                                wire:model="name" placeholder="{{ __('Name') }}"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small
                                class="mt-1 block text-xs text-rose-600">
                                @error('name')
                                    {{ $message }}
                                @enderror
                            </small></label>
                        <label class="text-sm font-bold">{{ __('Ring number') }} <span
                                class="font-normal text-slate-400">({{ __('optional if name is entered') }})</span><input
                                wire:model="ringNumber" placeholder="{{ __('Ring number') }}"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small
                                class="mt-1 block text-xs text-rose-600">
                                @error('ringNumber')
                                    {{ $message }}
                                @enderror
                            </small></label>
                        <label class="text-sm font-bold">{{ __('Species') }}<select wire:model.live="species"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                                @foreach ($speciesOptions as $option)
                                    <option value="{{ $option }}">{{ __($option) }}</option>
                                @endforeach
                            </select>
                            <small class="mt-1 block text-xs text-rose-600">
                                @error('species')
                                    {{ $message }}
                                @enderror
                            </small></label>
                        <label class="text-sm font-bold">{{ __('Color & mutation') }}<select
                                wire:model="colorMutation"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                                @foreach ($this->mutations()[$species] as $option)
                                    <option value="{{ $option }}">{{ __($option) }}</option>
                                @endforeach
                            </select>
                            <small class="mt-1 block text-xs text-rose-600">
                                @error('colorMutation')
                                    {{ $message }}
                                @enderror
                            </small></label>
                        <label class="text-sm font-bold">{{ __('Gender') }}<select wire:model="gender"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                                @foreach (['Male', 'Female', 'Baby Bird', 'Unknown'] as $option)
                                    <option value="{{ $option }}">{{ __($option) }}</option>
                                @endforeach
                            </select></label>
                        <div><x-record-picker :items="$maleBirds" kind="bird" label="Father"
                                wire-model="fatherBirdId" :selected="$fatherBirdId" empty-label="Unknown"
                                placeholder="Search male birds..." :dropdown="true" /><small
                                class="mt-1 block text-xs text-rose-600">
                                @error('fatherBirdId')
                                    {{ $message }}
                                @enderror
                            </small></div>
                        <div><x-record-picker :items="$femaleBirds" kind="bird" label="Mother"
                                wire-model="motherBirdId" :selected="$motherBirdId" empty-label="Unknown"
                                placeholder="Search female birds..." :dropdown="true" /><small
                                class="mt-1 block text-xs text-rose-600">
                                @error('motherBirdId')
                                    {{ $message }}
                                @enderror
                            </small></div>
                        <label class="text-sm font-bold">{{ __('Date of birth') }}<input type="date"
                                wire:model="dateOfBirth"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small
                                class="mt-1 block text-xs text-rose-600">
                                @error('dateOfBirth')
                                    {{ $message }}
                                @enderror
                            </small></label>
                        <label class="text-sm font-bold">{{ __('Purchase date') }}<input type="date"
                                wire:model="purchaseDate"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small
                                class="mt-1 block text-xs text-rose-600">
                                @error('purchaseDate')
                                    {{ $message }}
                                @enderror
                            </small></label>
                        <label class="text-sm font-bold">{{ __('Health status') }}<input wire:model="healthStatus"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small
                                class="mt-1 block text-xs text-rose-600">
                                @error('healthStatus')
                                    {{ $message }}
                                @enderror
                            </small></label>
                        <label class="text-sm font-bold sm:col-span-2">{{ __('Description') }}
                            <textarea wire:model="description" rows="3"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"></textarea><small class="mt-1 block text-xs text-rose-600">
                                @error('description')
                                    {{ $message }}
                                @enderror
                            </small>
                        </label>
                    </div>
                    <div class="flex justify-end gap-3"><button type="button" wire:click="closeCreateModal"
                            class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button><button
                            wire:loading.attr="disabled" wire:target="saveBird"
                            class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white"><span
                                wire:loading.remove wire:target="saveBird">{{ __('Save bird') }}</span><span
                                wire:loading wire:target="saveBird">{{ __('Saving...') }}</span></button></div>
                </form>
            </section>
        </div>
    @endif
</div>
