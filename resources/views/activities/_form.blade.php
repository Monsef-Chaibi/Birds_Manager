<form data-modal-form method="POST"
    action="{{ $activity->exists ? route('activities.update', $activity) : route('activities.store', array_filter(['lock_relationships' => $lockRelationships ? 1 : null, 'lock_bird' => $lockBirds ? 1 : null, 'lock_cage' => $lockCages ? 1 : null, 'bird_ids' => $lockBirds ? $lockedBirdIds : null, 'cage_ids' => $lockCages ? $lockedCageIds : null], fn ($value) => $value !== null)) }}" class="space-y-5">
    @csrf @if ($activity->exists)
        @method('PUT')
    @endif
    <input type="hidden" name="status" value="{{ old('status', $activity->status ?: 'Pending') }}"><input
        type="hidden" name="type" value="{{ old('type', $activity->type ?: 'Other') }}">
    <label class="block text-sm font-bold">{{ __('Title') }}<input required name="title"
            value="{{ old('title', $activity->title) }}" placeholder="{{ __('Activity title') }}"
            class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small
            data-error="title" class="mt-1 block text-xs text-rose-600"></small></label>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-bold">{{ __('Starts at') }}<input required type="datetime-local" name="starts_at"
                value="{{ old('starts_at', $activity->starts_at?->format('Y-m-d\TH:i') ?: now()->format('Y-m-d\TH:i')) }}"
                class="mt-2 px-4 py-3 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"><small
                data-error="starts_at" class="mt-1 block text-xs text-rose-600"></small></label>
        <label class="block text-sm font-bold">{{ __('Ends at') }} <span class="font-normal text-slate-400">({{ __('optional') }})</span><input
                type="datetime-local" name="ends_at"
                value="{{ old('ends_at', $activity->ends_at?->format('Y-m-d\TH:i')) }}"
                class="mt-2 px-4 py-3 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"><small
                data-error="ends_at" class="mt-1 block text-xs text-rose-600"></small></label>
    </div>
    @php($recurrenceType = old('recurrence_type', $activity->recurrence_type ?? 'none'))
    @php($selectedWeekdays = array_map('intval', old('weekdays', $activity->weekdays ?? [])))
    <div x-data="{ recurrenceType: @js($recurrenceType) }" class="space-y-4">
        <label class="block text-sm font-bold">{{ __('Repeat type') }}
            <select name="recurrence_type" x-model="recurrenceType"
                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                <option value="none">{{ __('Does not repeat') }}</option>
                <option value="weekly">{{ __('Weekly Schedule') }}</option>
                <option value="monthly">{{ __('Monthly') }}</option>
            </select>
        </label>
        <div x-cloak x-show="recurrenceType === 'weekly'">
            <p class="mb-2 text-sm font-bold">{{ __('Select weekdays') }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $index => $day)
                    <label class="rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
                        <input type="checkbox" name="weekdays[]" value="{{ $index + 1 }}"
                            @checked(in_array($index + 1, $selectedWeekdays, true)) class="me-1">
                        {{ __($day) }}
                    </label>
                @endforeach
            </div>
            <small data-error="weekdays" class="mt-1 block text-xs text-rose-600"></small>
        </div>
        <label x-cloak x-show="recurrenceType !== 'none'" class="block text-sm font-bold">{{ __('Repeat end date') }}
            <input type="date" name="ends_on" min="{{ $activity->starts_at?->format('Y-m-d') }}"
                value="{{ old('ends_on', $activity->ends_on?->format('Y-m-d')) }}"
                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
            <small data-error="ends_on" class="mt-1 block text-xs text-rose-600"></small>
        </label>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-record-picker :items="$birds" kind="bird" label="Related birds (optional, multiple)" name="bird_ids"
            :selected="$lockBirds ? $lockedBirdIds : old('bird_ids', $selectedBirdIds)" :multiple="true"
            :disabled="$lockBirds" placeholder="Search birds..." />
        <div>
            <x-record-picker :items="$cages" kind="cage" label="Related cages (optional, multiple)" name="cage_ids"
                :selected="$lockCages ? $lockedCageIds : old('cage_ids', $selectedCageIds)" :multiple="true"
                :disabled="$lockCages" placeholder="Search cages..." />
            <p class="mt-1 text-xs text-slate-400">{{ __('This activity will be linked to every selected cage and bird.') }}</p>
        </div>
    </div>
    <div class="flex justify-end gap-3"><button type="button" @click="close()"
            class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button><button data-submit
            class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white">{{ __('Save activity') }}</button></div>
</form>
