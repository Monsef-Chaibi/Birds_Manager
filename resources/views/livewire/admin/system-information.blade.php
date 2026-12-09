<div class="space-y-6">
    @php
        $recordLabels = [
            'users' => 'Registered users',
            'birds' => 'Total birds',
            'cages' => 'Total cages',
            'breeding_pairs' => 'Breeding pairs',
            'eggs' => 'Total eggs',
        ];
    @endphp
    <section><p class="text-xs font-black uppercase tracking-[.2em] text-emerald-700">{{ __('Platform health') }}</p><h2 class="mt-1 text-3xl font-black tracking-tight">{{ __('System information') }}</h2><p class="mt-2 text-sm text-slate-500">{{ __('Operational details only. Secrets, credentials, and environment variables are never displayed.') }}</p></section>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($information as $label => $value)
            <article wire:key="system-info-{{ Str::slug($label) }}" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p><p class="mt-3 break-words text-lg font-black">{{ $value }}</p></article>
        @endforeach
    </section>
    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 sm:p-6"><h3 class="font-black">{{ __('Platform record totals') }}</h3><div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($totals as $key => $value)<div wire:key="record-total-{{ $key }}" class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800"><p class="text-xs font-bold text-slate-500">{{ __($recordLabels[$key]) }}</p><p class="mt-2 text-2xl font-black">{{ number_format($value) }}</p></div>@endforeach
        <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800"><p class="text-xs font-bold text-slate-500">{{ __('Active accounts') }}</p><p class="mt-2 text-2xl font-black">{{ number_format($activeUsers) }}</p></div>
    </div></section>
    <section class="flex gap-3 rounded-3xl border border-sky-200 bg-sky-50 p-5 text-sm text-sky-950 dark:border-sky-900 dark:bg-sky-950/30 dark:text-sky-100"><i data-lucide="database" class="h-5 w-5 shrink-0"></i><p>{{ __('Active users are accounts with a valid trusted browser token used within the last 30 days. Database size and storage usage are read-only measurements; storage usage is cached for 10 minutes.') }}</p></section>
</div>
