<tr id="egg-row-{{ $egg->id }}" wire:key="egg-{{ $egg->id }}" data-egg-id="{{ $egg->id }}" data-laying-date="{{ $egg->laying_date->toDateString() }}" class="block rounded-2xl border border-slate-100 bg-white shadow-sm transition-colors hover:border-emerald-200 hover:bg-emerald-50/40 dark:border-slate-800 dark:bg-[#1B5E20] dark:hover:bg-slate-800 xl:table-row xl:rounded-none xl:border-0 xl:border-b xl:bg-white xl:shadow-none xl:hover:border-0 xl:hover:bg-emerald-50/60 dark:xl:bg-[#1B5E20]">
    <td class="flex items-center justify-between gap-4 px-3 py-2.5 align-middle xl:table-cell xl:px-5 xl:py-4">
        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-slate-400 xl:hidden">{{ __('Egg') }}</span>
        <a href="{{ route('eggs.show', $egg) }}" class="block min-w-0 flex-1 text-end xl:text-start">
            <b class="block truncate text-sm">{{ $egg->egg_number }}</b>
            <small class="block truncate text-slate-500 dark:text-slate-300">{{ __($egg->species) }}</small>
        </a>
    </td>
    <td class="flex items-center justify-between gap-4 px-3 py-2.5 align-middle xl:table-cell xl:px-5 xl:py-4">
        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-slate-400 xl:hidden">{{ __('Cage') }}</span>
        <a href="{{ route('eggs.show', $egg) }}" class="block min-w-0 flex-1 truncate text-end text-sm font-semibold xl:text-start">{{ $egg->cage->name }}</a>
    </td>
    <td class="flex items-center justify-between gap-4 px-3 py-2.5 align-middle xl:table-cell xl:px-5 xl:py-4">
        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-slate-400 xl:hidden">{{ __('Parents') }}</span>
        <a href="{{ route('eggs.show', $egg) }}" class="block min-w-0 flex-1 text-end text-sm xl:text-start">
            <span class="block truncate">{{ __('Father:') }} {{ $egg->fatherBird->name ?: __('Unnamed male') }}</span>
            <span class="block truncate text-slate-500 dark:text-slate-300">{{ __('Mother:') }} {{ $egg->motherBird->name ?: __('Unnamed female') }}</span>
        </a>
    </td>
    <td class="flex items-center justify-between gap-4 px-3 py-2.5 align-middle xl:table-cell xl:px-5 xl:py-4">
        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-slate-400 xl:hidden">{{ __('Laying details') }}</span>
        <a href="{{ route('eggs.show', $egg) }}" class="block min-w-0 flex-1 text-end text-sm xl:text-start">
            <b class="block truncate">{{ $egg->laying_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</b>
            <small class="block truncate text-slate-500 dark:text-slate-300">{{ __('Cage eggs: :count', ['count' => $egg->cage_eggs_count]) }}</small>
            <small class="block truncate text-slate-500 dark:text-slate-300">{{ __('Pair eggs: :count', ['count' => $egg->pair_eggs_count]) }}</small>
        </a>
    </td>
    <td class="flex items-center justify-between gap-4 px-3 py-2.5 align-middle xl:table-cell xl:px-5 xl:py-4">
        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-slate-400 xl:hidden">{{ __('Hatch window') }}</span>
        <a href="{{ route('eggs.show', $egg) }}" class="block min-w-0 flex-1 text-end text-sm xl:text-start">
            <b class="block truncate">{{ $egg->estimated_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</b>
            <small class="block truncate text-slate-500 dark:text-slate-300">{{ $egg->minimum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }} – {{ $egg->maximum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }}</small>
        </a>
    </td>
    <td class="flex items-center justify-between gap-4 px-3 py-2.5 align-middle xl:table-cell xl:px-5 xl:py-4">
        <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-slate-400 xl:hidden">{{ __('Status and actions') }}</span>
        <div class="flex min-w-0 flex-wrap items-center justify-end gap-2 whitespace-nowrap xl:flex-nowrap xl:justify-start">
            <a href="{{ route('eggs.show', $egg) }}" class="w-fit rounded-full px-3 py-1 text-xs font-bold {{ $egg->status === 'Incubating' ? 'bg-blue-100 text-blue-700' : ($egg->status === 'Hatched' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">{{ __($egg->status) }}</a>
            @if ($egg->hatched_bird_id)
                <a href="{{ route('birds.show', $egg->hatchedBird) }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-300">{{ __('Bird Created') }}</a>
            @elseif ($egg->status === 'Hatched')
                <a href="{{ route('birds.create', ['egg_id' => $egg->id]) }}" class="rounded-xl bg-emerald-500 px-3 py-2 text-xs font-bold text-white">{{ __('Create Bird') }}</a>
            @endif
            <form method="POST" action="{{ route('eggs.destroy', $egg) }}" data-swal-confirm="{{ __('Delete this egg?') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="bm-compact-control rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-400/30 dark:text-rose-300 dark:hover:bg-rose-500/10">{{ __('Delete') }}</button>
            </form>
        </div>
    </td>
</tr>
