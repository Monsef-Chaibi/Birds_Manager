<form data-modal-form method="POST" action="{{ route('birds.assign', $bird) }}" class="space-y-5">
    @csrf
    <p class="text-sm text-slate-500">{{ __('Choose a cage for') }} <strong
            class="text-slate-900 dark:text-white">{{ $bird->name }}</strong>. {{ __('Any existing assignment will be closed automatically.') }}</p>
    <x-record-picker :items="$cages" kind="cage" label="Cage" name="cage_id"
        :selected="old('cage_id', $cages->first()?->id)" placeholder="Search cages..." />
    <small data-error="cage_id" class="block text-xs text-rose-600"></small>
    <div class="flex justify-end gap-3"><button type="button" @click="close()"
            class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button><button data-submit
            class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white">{{ __('Assign bird') }}</button></div>
</form>
