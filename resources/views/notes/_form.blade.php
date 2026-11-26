<form data-modal-form method="POST" action="{{ $note->exists ? route('notes.update', $note) : route('notes.store', array_filter(['lock_relationships' => $lockRelationships ? 1 : null, 'lock_bird' => $lockBird ? 1 : null, 'lock_cage' => $lockCage ? 1 : null, 'bird_id' => $lockedBirdId, 'cage_id' => $lockedCageId], fn ($value) => $value !== null)) }}" class="space-y-5">
    @csrf @if($note->exists) @method('PUT') @endif
    <label class="block text-sm font-bold">{{ __('Title') }}<input name="title" value="{{ old('title', $note->title) }}" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"><small data-error="title" class="mt-1 block text-xs text-rose-600"></small></label>
    <div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-bold">{{ __('Category') }}<input name="category" value="{{ old('category', $note->category ?: 'General') }}" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"><small data-error="category" class="mt-1 block text-xs text-rose-600"></small></label><label class="text-sm font-bold">{{ __('Recorded at') }}<input type="datetime-local" name="recorded_at" value="{{ old('recorded_at', $note->recorded_at?->format('Y-m-d\TH:i')) }}" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800"><small data-error="recorded_at" class="mt-1 block text-xs text-rose-600"></small></label></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-record-picker :items="$birds" kind="bird" label="Related bird" name="bird_id"
            :selected="$lockBird ? $lockedBirdId : old('bird_id', $note->bird_id)" empty-label="None"
            placeholder="Search birds..." :disabled="$lockBird" />
        <x-record-picker :items="$cages" kind="cage" label="Related cage" name="cage_id"
            :selected="$lockCage ? $lockedCageId : old('cage_id', $note->cage_id)" empty-label="None"
            placeholder="Search cages..." :disabled="$lockCage" />
    </div>
    <label class="block text-sm font-bold">{{ __('What happened?') }}<textarea name="description" rows="6" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">{{ old('description', $note->description) }}</textarea><small data-error="description" class="mt-1 block text-xs text-rose-600"></small></label>
    <div class="flex justify-end gap-3"><button type="button" @click="close()" class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button><button data-submit class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white">{{ __('Save note') }}</button></div>
</form>
