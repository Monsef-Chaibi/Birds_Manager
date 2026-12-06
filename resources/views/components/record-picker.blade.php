@props([
    'items',
    'kind' => 'bird',
    'label',
    'name' => null,
    'selected' => null,
    'multiple' => false,
    'wireModel' => null,
    'placeholder' => null,
    'emptyLabel' => null,
    'id' => null,
    'targetId' => null,
    'targetName' => null,
    'availableOnly' => false,
    'dropdown' => false,
    'disabled' => false,
])

@php
    $selectedIds = $multiple
        ? collect($selected ?? [])->filter(fn ($id) => $id !== null && $id !== '')->map(fn ($id) => (int) $id)->unique()->values()->all()
        : ($selected !== null && $selected !== '' ? [(int) $selected] : []);
    $pickerItems = collect($items);

    if ($availableOnly) {
        $pickerItems = $pickerItems->filter(fn ($item) => in_array((int) $item->id, $selectedIds, true)
            || ! $item->relationLoaded('currentCage')
            || $item->currentCage->isEmpty());
    }

    $options = $pickerItems->map(function ($item) use ($kind): array {
        if ($kind === 'bird') {
            $label = $item->name ?: __('Unnamed bird');
            $detail = collect([
                $item->ring_number ?: __('No ring'),
                __($item->species),
                __($item->gender),
            ])->filter()->join(' · ');
        } else {
            $label = $item->name;
            $detail = $item->relationLoaded('currentBirds')
                ? collect([
                    $item->currentBirds->map(fn ($bird) => $bird->name
                        ? $bird->name.($bird->ring_number ? ' #'.$bird->ring_number : '')
                        : ($bird->ring_number ?: __('Unnamed bird')))->join(', ') ?: __('No current birds'),
                    $item->currentBirds->count().'/'.$item->capacity,
                ])->filter()->join(' · ')
                : '';
        }

        return [
            'id' => (int) $item->id,
            'label' => $label,
            'detail' => $detail,
            'search' => strtolower($label.' '.$detail.' '.($kind === 'bird' ? $item->species : '')),
        ];
    })->values();

    $pickerId = $id ?? 'record-picker-'.\Illuminate\Support\Str::slug($name ?? $label);
    $displayLabel = __($label);
    $displayEmptyLabel = $emptyLabel !== null ? __($emptyLabel) : null;
    $searchPlaceholder = $placeholder
        ? __($placeholder)
        : __('Search :label...', ['label' => strtolower($displayLabel)]);
    $selectedLabel = $options->whereIn('id', $selectedIds)->pluck('label')->join(', ');
    $wireModel = $wireModel ?: null;
    $arrayErrorKey = $wireModel ? $wireModel.'.*' : null;
@endphp

<div
    @if ($wireModel)
        x-data="{ search: '', open: false, selectedLabel: @js($dropdown ? $selectedLabel : '') }"
    @else
        x-data="recordPicker(@js($selectedIds), {{ $multiple ? 'true' : 'false' }}, @js($targetId), @js($dropdown ? $selectedLabel : ''))"
        x-init="init()"
    @endif
    @if ($dropdown)
        @click.outside="open = false"
    @endif
    class="space-y-2">
    <div class="flex items-center justify-between gap-2">
        <label for="{{ $pickerId }}-search" class="text-sm font-bold">{{ $displayLabel }}</label>
        @if ($wireModel)
        <span class="text-xs font-semibold text-slate-400">{{ count($selectedIds) }} {{ __('records selected') }}</span>
        @else
        <span class="text-xs font-semibold text-slate-400" x-text="`${selectedIds.length} ${@js(__('records selected'))}`"></span>
        @endif
    </div>

    @if ($targetId)
        <select id="{{ $targetId }}" @if ($targetName) name="{{ $targetName }}" @endif hidden aria-hidden="true" tabindex="-1">
            @if ($displayEmptyLabel !== null)
                <option value="" @selected($selectedIds === [])>{{ $displayEmptyLabel }}</option>
            @endif
            @foreach ($options as $option)
                <option value="{{ $option['id'] }}" @selected(in_array($option['id'], $selectedIds, true))>
                    {{ $option['label'] }}
                </option>
            @endforeach
        </select>
    @endif

    <div class="{{ $dropdown ? 'relative' : '' }}">
        <input id="{{ $pickerId }}-search" type="search"
            value="{{ $dropdown ? $selectedLabel : '' }}" placeholder="{{ $searchPlaceholder }}"
            @disabled($disabled)
            @if ($dropdown && ! $disabled)
                :value="search || selectedLabel"
                @focus="search = ''; open = true; $event.target.select()"
                @input="search = $event.target.value; open = true" @click="open = true"
            @elseif (! $dropdown && ! $disabled)
                x-model="search"
            @endif
            class="bm-control w-full rounded-xl px-3 py-2.5 text-sm {{ $disabled ? 'cursor-not-allowed opacity-60' : '' }}">

        @if ($dropdown)
            <div x-cloak x-show="{{ $disabled ? 'false' : 'open' }}" x-transition
                class="absolute inset-x-0 top-full z-30 mt-1 max-h-40 w-full space-y-1 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-[#1B5E20]">
        @else
            <div class="max-h-40 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2 dark:border-slate-700 {{ $disabled ? 'opacity-60' : '' }}">
        @endif
        @if (! $multiple && $displayEmptyLabel !== null)
            <label data-search="" data-label="{{ $displayEmptyLabel }}"
                @if ($dropdown && ! $disabled) @click="open = false; selectedLabel = $el.dataset.label; search = ''" @endif
                x-show="!search.trim()"
                @if ($wireModel) wire:key="{{ $pickerId }}-empty" @endif
                class="flex {{ $disabled ? 'cursor-not-allowed' : 'cursor-pointer hover:bg-emerald-50 dark:hover:bg-slate-800' }} items-center gap-3 rounded-lg px-3 py-2 text-sm">
                <input type="radio" value=""
                    @if ($wireModel) wire:model.live="{{ $wireModel }}"
                    @else :checked="selectedIds.length === 0" @change="select(null)" @endif
                    @disabled($disabled)
                    class="border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span class="font-semibold">{{ $displayEmptyLabel }}</span>
            </label>
        @endif

        @forelse ($options as $option)
            <label data-search="{{ $option['search'] }}" data-label="{{ $option['label'] }}"
                @if ($dropdown && ! $disabled) @click="open = false; selectedLabel = $el.dataset.label; search = ''" @endif
                x-show="!search.trim() || $el.dataset.search.includes(search.trim().toLowerCase())"
                @if ($wireModel) wire:key="{{ $pickerId }}-{{ $option['id'] }}" @endif
                class="flex {{ $disabled ? 'cursor-not-allowed' : 'cursor-pointer hover:bg-emerald-50 dark:hover:bg-slate-800' }} items-center gap-3 rounded-lg px-3 py-2 text-sm">
                <input type="{{ $multiple ? 'checkbox' : 'radio' }}" value="{{ $option['id'] }}"
                    @if ($wireModel) wire:model.live="{{ $wireModel }}"
                    @else :checked="selectedIds.includes({{ $option['id'] }})"
                        @change="select({{ $option['id'] }})" @endif
                    @disabled($disabled)
                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span class="min-w-0">
                    <span class="block truncate font-semibold">{{ $option['label'] }}</span>
                    @if ($option['detail'])
                        <span class="block truncate text-xs text-slate-400">{{ $option['detail'] }}</span>
                    @endif
                </span>
            </label>
        @empty
            <p class="p-3 text-sm text-slate-400">{{ __('No matching records.') }}</p>
        @endforelse
        </div>
    </div>

    @if (! $wireModel && ! $targetId && $name)
        @if ($multiple)
            <template x-for="selectedId in selectedIds" :key="selectedId">
                <input type="hidden" name="{{ $name }}[]" :value="selectedId">
            </template>
        @else
            <input type="hidden" name="{{ $name }}" :value="selectedIds[0] ?? ''">
        @endif
    @endif

    @if ($wireModel)
        <small class="block text-xs text-rose-600">
            @error($wireModel)
                {{ $message }}
            @enderror
            @error($arrayErrorKey)
                {{ $message }}
            @enderror
        </small>
    @elseif ($name && $errors->has($name))
        <small class="block text-xs text-rose-600">{{ $errors->first($name) }}</small>
    @endif
</div>
