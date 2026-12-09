<div class="space-y-7">
    @php
        $cards = [
            ['Registered users', $overview['totals']['users'], 'users-round', 'bg-emerald-700'],
            ['Active users · 30 days', $overview['totals']['active_users'], 'activity', 'bg-teal-600'],
            ['New users today', $overview['totals']['new_today'], 'user-plus', 'bg-sky-600'],
            ['New users this week', $overview['totals']['new_week'], 'user-round-plus', 'bg-indigo-600'],
            ['New users this month', $overview['totals']['new_month'], 'calendar-plus', 'bg-violet-600'],
            ['Total birds', $overview['totals']['birds'], 'bird', 'bg-amber-600'],
            ['Total cages', $overview['totals']['cages'], 'warehouse', 'bg-cyan-700'],
            ['Breeding pairs', $overview['totals']['breeding_pairs'], 'heart-pulse', 'bg-rose-600'],
            ['Total eggs', $overview['totals']['eggs'], 'egg', 'bg-orange-600'],
            ['Offspring', $overview['totals']['chicks'], 'feather', 'bg-lime-700'],
            ['QR codes generated', $overview['totals']['qr_codes'], 'qr-code', 'bg-slate-700'],
        ];
        $userMaximum = max(1, collect($overview['userTrend'])->max('value'));
        $birdMaximum = max(1, collect($overview['birdTrend'])->max('value'));
        $eventLabels = [
            'user.registered' => 'New user registered',
            'user.status_changed' => 'Account status changed',
            'user.role_changed' => 'Administrator access changed',
            'user.deleted' => 'Account deleted',
            'bird.created' => 'Bird added',
            'cage.created' => 'Cage created',
            'breeding_pair.created' => 'Breeding pair added',
            'egg.created' => 'Egg recorded',
        ];
    @endphp

    <section class="flex flex-col justify-between gap-5 rounded-[2rem] bg-[#173E2A] p-6 text-white shadow-xl shadow-emerald-950/10 sm:flex-row sm:items-end sm:p-8">
        <div>
            <p class="text-xs font-black uppercase tracking-[.22em] text-emerald-300">{{ __('Global platform') }}</p>
            <h2 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">{{ __('Platform overview') }}</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-emerald-50/75">{{ __('A live, platform-wide view of Toyori users, birds, breeding, and activity.') }}</p>
        </div>
        <label class="flex shrink-0 items-center gap-3 rounded-2xl bg-white/10 px-4 py-3 text-sm font-bold ring-1 ring-inset ring-white/15">
            <span>{{ __('Chart period') }}</span>
            <select wire:model.live.number="days" class="rounded-xl border-0 bg-white px-3 py-2 text-sm font-bold text-slate-800 focus:ring-2 focus:ring-emerald-400">
                <option value="7">{{ __('Last 7 days') }}</option>
                <option value="30">{{ __('Last 30 days') }}</option>
                <option value="90">{{ __('Last 90 days') }}</option>
            </select>
        </label>
    </section>

    <div wire:loading wire:target="days" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ __('Refreshing analytics…') }}</div>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as [$label, $value, $icon, $color])
            <article wire:key="admin-stat-{{ $loop->index }}" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800">
                <div class="flex items-center justify-between gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl {{ $color }} text-white"><i data-lucide="{{ $icon }}" class="h-5 w-5"></i></span>
                    <span class="text-end text-xs font-bold leading-5 text-slate-500 dark:text-slate-400">{{ __($label) }}</span>
                </div>
                <p class="mt-5 text-3xl font-black tracking-tight">{{ number_format($value) }}</p>
            </article>
        @endforeach
    </section>

    <section class="grid gap-5 xl:grid-cols-2">
        @foreach ([['User registrations', $overview['userTrend'], $userMaximum, 'bg-emerald-600'], ['Bird registrations', $overview['birdTrend'], $birdMaximum, 'bg-amber-500']] as [$title, $trend, $maximum, $barColor])
            <article class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
                <div class="mb-6 flex items-end justify-between gap-3">
                    <div><p class="text-xs font-black uppercase tracking-widest text-emerald-700">{{ __('Growth') }}</p><h3 class="mt-1 text-lg font-black">{{ __($title) }}</h3></div>
                    <span class="text-xs font-semibold text-slate-400">{{ __('Real registrations by day') }}</span>
                </div>
                <div class="flex h-44 items-end gap-1 border-b border-slate-200 px-1 dark:border-slate-700 sm:gap-1.5">
                    @foreach ($trend as $point)
                        <div wire:key="{{ Str::slug($title) }}-{{ $loop->index }}" class="group relative flex h-full min-w-0 flex-1 items-end justify-center">
                            <span class="absolute -top-6 hidden rounded-md bg-slate-900 px-2 py-1 text-[10px] font-bold text-white group-hover:block">{{ $point['value'] }} · {{ $point['label'] }}</span>
                            <span class="w-full max-w-5 rounded-t-md {{ $barColor }} transition-opacity group-hover:opacity-70" style="height: {{ $point['value'] === 0 ? 2 : max(6, ($point['value'] / $maximum) * 100) }}%"></span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-[10px] font-semibold text-slate-400"><span>{{ $trend->first()['label'] }}</span><span>{{ $trend->last()['label'] }}</span></div>
            </article>
        @endforeach
    </section>

    <section class="grid gap-5 xl:grid-cols-2">
        @foreach ([['Birds by species', $overview['species']], ['Birds by sex', $overview['gender']], ['Birds by health status', $overview['health']], ['Cages by type', $overview['cageTypes']]] as [$title, $rows])
            @php($maximum = max(1, collect($rows)->max('value')))
            <article class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
                <div class="mb-5 flex items-center justify-between"><h3 class="font-black">{{ __($title) }}</h3><span class="text-xs font-semibold text-slate-400">{{ __('Global records') }}</span></div>
                <div class="space-y-4">
                    @forelse ($rows->take(7) as $row)
                        <div wire:key="{{ Str::slug($title) }}-{{ Str::slug($row['label']) }}">
                            <div class="mb-1.5 flex justify-between gap-3 text-sm"><span class="truncate font-semibold">{{ __($row['label']) }}</span><span class="font-black tabular-nums">{{ number_format($row['value']) }}</span></div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><div class="h-full rounded-full bg-emerald-600" style="width: {{ ($row['value'] / $maximum) * 100 }}%"></div></div>
                        </div>
                    @empty
                        <p class="rounded-2xl bg-slate-50 p-6 text-center text-sm text-slate-500 dark:bg-slate-800">{{ __('No records yet.') }}</p>
                    @endforelse
                </div>
            </article>
        @endforeach
    </section>

    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div><p class="text-xs font-black uppercase tracking-widest text-emerald-700">{{ __('Audit trail') }}</p><h3 class="mt-1 text-lg font-black">{{ __('Recent platform activity') }}</h3></div>
            <a href="{{ route('admin.activity.index') }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900">{{ __('View activity log') }} →</a>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse ($overview['recentActivity'] as $log)
                <div wire:key="recent-log-{{ $log->id }}" class="flex flex-wrap items-center gap-3 py-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300"><i data-lucide="activity" class="h-4 w-4"></i></span>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-bold">{{ __($eventLabels[$log->event] ?? $log->event) }} · {{ $log->subject_label }}</p><p class="text-xs text-slate-400">{{ $log->actor?->name ?: $log->actor?->email ?: __('System') }} · {{ $log->created_at->diffForHumans() }}</p></div>
                </div>
            @empty
                <p class="rounded-2xl bg-slate-50 p-6 text-center text-sm text-slate-500 dark:bg-slate-800">{{ __('Activity will appear here as new platform events occur. No historical activity has been fabricated.') }}</p>
            @endforelse
        </div>
    </section>
</div>
