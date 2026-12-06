<div class="space-y-5">
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">{{ __($cage->type ?: 'General cage') }} · {{ $cage->location ?: __('Location not set') }}</p>
            <p class="mt-2 font-bold">{{ $cage->currentBirds->count() }}/{{ $cage->capacity }} {{ __('birds') }}</p>
        </div>
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sky-100 text-2xl text-sky-700">▤</span>
    </div>
    <section>
        <h3 class="font-black">{{ __('Assigned birds') }}</h3>
        <div class="mt-2 divide-y dark:divide-slate-800">
            @forelse($cage->currentBirds as $bird)
                <div class="flex items-center gap-3 py-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-100 text-emerald-700">✦</span>
                    <span><b>{{ $bird->name ?: __('Unnamed bird') }}</b><small class="block text-slate-400">{{ __($bird->species) }} · #{{ $bird->ring_number ?: __('No ring') }}</small></span>
                </div>
            @empty
                <p class="py-5 text-sm text-slate-500">{{ __('No birds assigned yet.') }}</p>
            @endforelse
        </div>
    </section>
    <section>
        <h3 class="font-black">{{ __('Recent activities') }}</h3>
        <div class="mt-2 divide-y dark:divide-slate-800">
            @forelse($cage->activities as $activity)
                <div class="py-3">
                    <b>{{ $activity->title }}</b>
                    <p class="text-sm text-slate-500">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'j F Y g:i a' : 'M j, Y g:i A') }} · {{ __($activity->status) }}</p>
                    <p class="mt-1 text-xs text-emerald-600">{{ __('Birds:') }} {{ $activity->birds->pluck('name')->filter()->join(', ') ?: __('None') }}</p>
                </div>
            @empty
                <p class="py-5 text-sm text-slate-500">{{ __('No cage activities yet.') }}</p>
            @endforelse
        </div>
    </section>
    <div class="flex justify-end"><button type="button" @click="close()" class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Close') }}</button></div>
</div>
