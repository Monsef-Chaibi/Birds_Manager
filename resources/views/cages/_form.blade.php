<form data-modal-form method="POST" action="{{ $cage->exists ? route('cages.update', $lockRelationships ? [$cage, 'lock_relationships' => 1] : $cage) : route('cages.store') }}" class="space-y-5">
    @csrf @if($cage->exists) @method('PUT') @endif
    <label class="block text-sm font-bold">{{ __('Cage number') }}<input required name="name" value="{{ old('name', $cage->exists ? $cage->name : $nextCageName) }}" @if (! $cage->exists) readonly @endif class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small data-error="name" class="mt-1 block text-xs text-rose-600"></small></label>
    <x-record-picker :items="$birds" kind="bird" label="Select birds" name="bird_ids"
        :selected="$lockRelationships ? $cage->currentBirds->pluck('id')->all() : old('bird_ids', $cage->currentBirds->pluck('id')->all())"
        :multiple="true" :available-only="true" :disabled="$lockRelationships"
        placeholder="Search birds by name, ring number, or species..." />
    <small data-error="bird_ids" class="block text-xs text-rose-600"></small>
    <div class="flex justify-end gap-3"><button type="button" @click="close()" class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button><button data-submit class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white">{{ __('Save cage') }}</button></div>
</form>
