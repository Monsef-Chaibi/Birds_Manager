<div class="space-y-6">
    <section><p class="text-xs font-black uppercase tracking-[.2em] text-emerald-700">{{ __('Platform directory') }}</p><h2 class="mt-1 text-3xl font-black tracking-tight">{{ __('Users') }}</h2><p class="mt-2 text-sm text-slate-500">{{ __('Search every registered Toyori account, review owned records, and manage account access.') }}</p></section>
    <section class="grid gap-3 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 md:grid-cols-2 xl:grid-cols-5">
        <label class="xl:col-span-2"><span class="mb-1 block text-xs font-bold text-slate-500">{{ __('Search name or email') }}</span><input wire:model.live.debounce.300ms="search" type="search" maxlength="100" placeholder="{{ __('Search users…') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"></label>
        <label><span class="mb-1 block text-xs font-bold text-slate-500">{{ __('Account status') }}</span><select wire:model.live="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="all">{{ __('All users') }}</option><option value="active">{{ __('Active') }}</option><option value="inactive">{{ __('Inactive') }}</option></select></label>
        <label><span class="mb-1 block text-xs font-bold text-slate-500">{{ __('Registered from') }}</span><input wire:model.live="registeredFrom" type="date" class="w-full rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"></label>
        <label><span class="mb-1 block text-xs font-bold text-slate-500">{{ __('Registered until') }}</span><input wire:model.live="registeredUntil" type="date" class="w-full rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"></label>
    </section>
    @error('registeredUntil')<p class="text-sm font-semibold text-rose-700">{{ $message }}</p>@enderror
    <section class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800">
        <div class="overflow-x-auto"><table class="w-full min-w-[950px] text-start text-sm">
            <thead class="bg-slate-50 text-xs font-black uppercase tracking-wide text-slate-500 dark:bg-slate-800"><tr><th class="px-5 py-4">{{ __('User') }}</th><th class="px-5 py-4">{{ __('Status') }}</th><th class="px-5 py-4">{{ __('Birds') }}</th><th class="px-5 py-4">{{ __('Cages') }}</th><th class="px-5 py-4">{{ __('Pairs / eggs') }}</th><th class="px-5 py-4">{{ __('Registered') }}</th><th class="px-5 py-4">{{ __('Last activity') }}</th><th class="px-5 py-4">{{ __('Details') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($users as $user)
                    <tr wire:key="platform-user-{{ $user->id }}" class="hover:bg-emerald-50/40 dark:hover:bg-slate-800/60">
                        <td class="px-5 py-4"><a href="{{ route('admin.users.show', $user) }}" class="font-black text-slate-900 hover:text-emerald-700 dark:text-white">{{ $user->name ?: __('Unnamed user') }}</a><span class="mt-1 block text-xs text-slate-500">{{ $user->email }}</span>@if ($user->is_admin)<span class="mt-1 inline-flex rounded-full bg-violet-50 px-2 py-1 text-[10px] font-black text-violet-700 dark:bg-violet-500/10 dark:text-violet-300">{{ __('Administrator') }}</span>@endif</td>
                        <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-black {{ $user->is_active ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' }}">{{ __($user->is_active ? 'Active' : 'Inactive') }}</span></td>
                        <td class="px-5 py-4 font-bold">{{ number_format($user->birds_count) }}</td><td class="px-5 py-4 font-bold">{{ number_format($user->cages_count) }}</td>
                        <td class="px-5 py-4 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $user->breeding_pairs_count }} {{ __('pairs') }} · {{ $user->eggs_count }} {{ __('eggs') }}</td>
                        <td class="px-5 py-4 text-xs text-slate-500">{{ $user->created_at?->translatedFormat(app()->isLocale('ar') ? 'j M Y' : 'M j, Y') }}</td>
                        <td class="px-5 py-4 text-xs text-slate-500">{{ $user->browser_tokens_max_last_used_at?->diffForHumans() ?? __('Not available') }}</td>
                        <td class="px-5 py-4"><a href="{{ route('admin.users.show', $user) }}" class="inline-flex items-center gap-1 font-bold text-emerald-700 hover:text-emerald-900">{{ __('View') }} <i data-lucide="arrow-up-right" class="h-4 w-4"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-14 text-center"><i data-lucide="users-round" class="mx-auto h-8 w-8 text-slate-300"></i><p class="mt-3 font-bold">{{ __('No users match these filters.') }}</p></td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">{{ $users->links() }}</div>
    </section>
</div>
