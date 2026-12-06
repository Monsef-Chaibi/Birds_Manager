<div class="space-y-5">
    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-600">{{ __($activity->type) }}</p>
        <h3 class="mt-1 text-xl font-black">{{ $activity->title }}</h3>
        <p class="mt-2 text-sm text-slate-500">
            {{ $occurrenceStartsAt->translatedFormat(app()->isLocale('ar') ? 'l، j F Y · g:i a' : 'l, M j, Y · g:i A') }}
            @if ($occurrenceEndsAt)
                – {{ $occurrenceEndsAt->translatedFormat($activity->isMultiDay() ? (app()->isLocale('ar') ? 'j F Y · g:i a' : 'M j, Y · g:i A') : (app()->isLocale('ar') ? 'g:i a' : 'g:i A')) }}
            @endif
        </p>
    </div>

    @if ($activity->description)
        <p class="text-sm leading-6 text-slate-500">{{ $activity->description }}</p>
    @endif

    @if ($dayStatus)
        <div class="flex items-center justify-between rounded-2xl bg-slate-50 p-3 text-sm dark:bg-slate-800">
            <span>{{ $dayStatus->activity_date->translatedFormat(app()->isLocale('ar') ? 'l، j F Y' : 'l, M j, Y') }}</span>
            <b>{{ __($dayStatus->status) }}</b>
        </div>
    @elseif ($activity->usesDailyStatuses())
        <p class="rounded-2xl bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
            {{ __('Complete each date separately by selecting its calendar entry.') }}
        </p>
    @endif

    <div class="grid gap-3 text-sm sm:grid-cols-2">
        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-800">
            <span class="block text-xs text-slate-400">{{ __('Selected birds') }}</span>
            <b>{{ $activity->birds->map(fn ($bird) => $bird->name ?: $bird->ring_number)->filter()->join(', ') ?: __('None') }}</b>
        </div>
        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-800">
            <span class="block text-xs text-slate-400">{{ __('Selected cages') }}</span>
            <b>{{ $activity->cages->pluck('name')->join(', ') ?: __('None') }}</b>
        </div>
    </div>

    <div class="flex flex-wrap justify-end gap-2">
        <a href="{{ route('activities.edit', [$activity, 'modal' => 1]) }}"
            data-modal-url="{{ route('activities.edit', [$activity, 'modal' => 1]) }}"
            data-modal-title="{{ __('Edit activity') }}" class="rounded-xl border px-4 py-2 text-sm font-bold">{{ __('Edit') }}</a>

        @if ($dayStatus && $dayStatus->status !== 'Cancelled')
            <form data-ajax-form method="POST" action="{{ route('activities.complete', $activity) }}">
                @csrf
                <input type="hidden" name="activity_date" value="{{ $activityDate }}">
                <input type="hidden" name="status"
                    value="{{ $dayStatus->status === 'Completed' ? 'Pending' : 'Completed' }}">
                <button class="rounded-xl bg-emerald-500 px-4 py-2 text-sm font-bold text-white">
                    {{ $dayStatus->status === 'Completed' ? __('Mark day pending') : __('Complete this day') }}
                </button>
            </form>
        @elseif (! $activity->usesDailyStatuses() && $activity->status !== 'Completed')
            <form data-ajax-form method="POST" action="{{ route('activities.complete', $activity) }}">
                @csrf
                <button class="rounded-xl bg-emerald-500 px-4 py-2 text-sm font-bold text-white">{{ __('Mark completed') }}</button>
            </form>
        @endif

        <form data-ajax-form method="POST" action="{{ route('activities.destroy', $activity) }}">
            @csrf
            @method('DELETE')
            <button class="rounded-xl bg-rose-50 px-4 py-2 text-sm font-bold text-rose-700">{{ __('Delete') }}</button>
        </form>

        <button type="button" @click="close()" class="rounded-xl border px-4 py-2 text-sm font-bold">{{ __('Close') }}</button>
    </div>
</div>
