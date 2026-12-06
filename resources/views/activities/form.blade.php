@extends('layouts.app', ['heading' => $activity->exists ? __('Edit activity') : __('Schedule activity')])
@section('content')
    <form method="POST" action="{{ $activity->exists ? route('activities.update', $activity) : route('activities.store') }}"
        class="max-w-3xl rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
        @csrf @if ($activity->exists)
            @method('PUT')
        @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="text-sm font-bold sm:col-span-2">{{ __('Title') }}<input name="title"
                    value="{{ old('title', $activity->title) }}"
                    class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"></label><label
                class="text-sm font-bold">{{ __('Activity type') }}<input name="type"
                    value="{{ old('type', $activity->type ?: 'Other') }}" placeholder="{{ __('e.g. Clean cage') }}"
                    class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"></label><label
                class="text-sm font-bold">{{ __('Status') }}<select name="status"
                    class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    @foreach (['Pending', 'Completed', 'Cancelled'] as $s)
                        <option @selected(old('status', $activity->status ?: 'Pending') === $s)>{{ __($s) }}</option>
                    @endforeach
                </select>
            </label>
            @foreach ([['starts_at', 'Starts at'], ['ends_at', 'Ends at'], ['reminder_at', 'Reminder']] as [$field, $label])
                <label class="text-sm font-bold">{{ __($label) }}<input type="datetime-local" name="{{ $field }}"
                        value="{{ old($field, $activity->$field?->format('Y-m-d\TH:i')) }}"
                        class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"></label>
            @endforeach
            @php($recurrenceType = old('recurrence_type', $activity->recurrence_type ?? 'none'))
            @php($selectedWeekdays = array_map('intval', old('weekdays', $activity->weekdays ?? [])))
            <div x-data="{ recurrenceType: @js($recurrenceType) }" class="space-y-4 sm:col-span-2">
                <label class="block text-sm font-bold">{{ __('Repeat type') }}
                    <select name="recurrence_type" x-model="recurrenceType"
                        class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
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
                    @error('weekdays')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <label x-cloak x-show="recurrenceType !== 'none'" class="block text-sm font-bold">{{ __('Repeat end date') }}
                    <input type="date" name="ends_on" min="{{ $activity->starts_at?->format('Y-m-d') }}"
                        value="{{ old('ends_on', $activity->ends_on?->format('Y-m-d')) }}"
                        class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    @error('ends_on')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </label>
            </div>
            <x-record-picker :items="$birds" kind="bird" label="Related bird" name="bird_id"
                :selected="old('bird_id', $activity->bird_id)" empty-label="None" placeholder="Search birds..." />
            <x-record-picker :items="$cages" kind="cage" label="Related cage" name="cage_id"
                :selected="old('cage_id', $activity->cage_id)" empty-label="None" placeholder="Search cages..." />
        </div><label class="mt-5 block text-sm font-bold">{{ __('Description') }}
            <textarea name="description" rows="4"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">{{ old('description', $activity->description) }}</textarea>
        </label><button class="mt-6 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white">{{ __('Save activity') }}</button>
    </form>
@endsection
