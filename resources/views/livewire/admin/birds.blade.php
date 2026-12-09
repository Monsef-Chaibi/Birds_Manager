<div class="space-y-6">
    <section><p class="text-xs font-black uppercase tracking-[.2em] text-emerald-700">{{ __('Global records') }}</p><h2 class="mt-1 text-3xl font-black tracking-tight">{{ __('Birds') }}</h2><p class="mt-2 text-sm text-slate-500">{{ __('Read-only platform-wide bird directory with owner, cage, and breeding context.') }}</p></section>
    <section class="grid gap-3 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 sm:grid-cols-2 xl:grid-cols-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Search name or ring number…') }}" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800">
        <input wire:model.live.debounce.300ms="owner" type="search" placeholder="{{ __('Filter by owner name or email…') }}" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800">
        <select wire:model.live="species" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="">{{ __('All species') }}</option>@foreach ($speciesOptions as $option)<option wire:key="species-{{ $option }}" value="{{ $option }}">{{ __($option) }}</option>@endforeach</select>
        <select wire:model.live="gender" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="">{{ __('All sexes') }}</option>@foreach ($genderOptions as $option)<option wire:key="gender-{{ $option }}" value="{{ $option }}">{{ __($option) }}</option>@endforeach</select>
        <select wire:model.live="healthStatus" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="">{{ __('All health statuses') }}</option>@foreach ($statusOptions as $option)<option wire:key="health-{{ $option }}" value="{{ $option }}">{{ __($option) }}</option>@endforeach</select>
        <select wire:model.live="mutation" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="">{{ __('All color mutations') }}</option>@foreach ($mutationOptions as $option)<option wire:key="mutation-{{ $option }}" value="{{ $option }}">{{ __($option) }}</option>@endforeach</select>
    </section>
    <section class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800">
        <div class="overflow-x-auto"><table class="w-full min-w-[1000px] text-start text-sm">
            <thead class="bg-slate-50 text-xs font-black uppercase tracking-wide text-slate-500 dark:bg-slate-800"><tr><th class="px-5 py-4">{{ __('Bird') }}</th><th class="px-5 py-4">{{ __('Species / sex') }}</th><th class="px-5 py-4">{{ __('Mutation / health') }}</th><th class="px-5 py-4">{{ __('Owner') }}</th><th class="px-5 py-4">{{ __('Current cage') }}</th><th class="px-5 py-4">{{ __('Breeding pairs') }}</th><th class="px-5 py-4">{{ __('Details') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($birds as $bird)
                    <tr wire:key="global-bird-{{ $bird->id }}" class="hover:bg-emerald-50/40 dark:hover:bg-slate-800/60">
                        <td class="px-5 py-4"><a href="{{ route('admin.birds.show', $bird) }}" class="font-black hover:text-emerald-700">{{ $bird->name ?: __('Unnamed bird') }}</a><span class="mt-1 block text-xs text-slate-500">{{ $bird->ring_number ?: __('No ring number') }}</span></td>
                        <td class="px-5 py-4">{{ __($bird->species) }}<span class="mt-1 block text-xs text-slate-500">{{ __($bird->gender ?: 'Unknown') }}</span></td>
                        <td class="px-5 py-4">{{ $bird->color_mutations ?: '—' }}<span class="mt-1 block text-xs text-slate-500">{{ __($bird->health_status) }}</span></td>
                        <td class="px-5 py-4"><span class="font-semibold">{{ $bird->user?->name ?: __('Unnamed user') }}</span><span class="mt-1 block text-xs text-slate-500">{{ $bird->user?->email }}</span></td>
                        <td class="px-5 py-4">{{ $bird->currentCage->pluck('name')->join(', ') ?: __('Unassigned') }}</td>
                        <td class="px-5 py-4">{{ $bird->male_breeding_pairs_count + $bird->female_breeding_pairs_count }}</td>
                        <td class="px-5 py-4"><a href="{{ route('admin.birds.show', $bird) }}" class="font-bold text-emerald-700">{{ __('View') }} →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-14 text-center"><i data-lucide="bird" class="mx-auto h-8 w-8 text-slate-300"></i><p class="mt-3 font-bold">{{ __('No birds match these filters.') }}</p></td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">{{ $birds->links() }}</div>
    </section>
</div>
