<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}"
    data-swal-confirm-button="{{ __('Delete') }}" data-swal-cancel-button="{{ __('Cancel') }}"
    x-data="{ sidebarOpen: false, dark: localStorage.getItem('dark') === 'true' }"
    x-bind:class="{ 'dark': dark }">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Toyori Admin') }} · {{ config('app.name', 'Toyori') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        [x-cloak] { display: none !important }
        body { font-family: Inter, ui-sans-serif, system-ui, sans-serif }
        html[dir="rtl"] body { font-family: "Noto Naskh Arabic", Tahoma, Arial, system-ui, sans-serif }
    </style>
    @livewireStyles
</head>

<body class="min-h-screen bg-[#F4F7F1] text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="min-h-screen lg:flex">
        <div x-cloak x-show="sidebarOpen" x-transition.opacity
            class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" @click="sidebarOpen=false"></div>
        <aside x-cloak
            x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 start-0 z-40 flex w-72 shrink-0 flex-col border-e border-emerald-100 bg-white p-5 transition-transform duration-300 dark:border-slate-800 dark:bg-slate-900 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#1B5E20] text-xl text-white">✦</span>
                    <span>
                        <span class="block text-lg font-black tracking-tight">Toyori</span>
                        <span class="block text-[10px] font-bold uppercase tracking-[.2em] text-emerald-700">{{ __('Platform admin') }}</span>
                    </span>
                </a>
                <button class="rounded-xl p-2 text-slate-400 lg:hidden" @click="sidebarOpen=false"
                    aria-label="{{ __('Close navigation') }}"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>

            <p class="mb-3 mt-10 px-3 text-[10px] font-black uppercase tracking-[.2em] text-slate-400">{{ __('Platform') }}</p>
            <nav class="space-y-1">
                @foreach ([
                    ['admin.dashboard', 'Overview', 'layout-dashboard'],
                    ['admin.users.index', 'Users', 'users-round'],
                    ['admin.birds.index', 'Birds', 'bird'],
                    ['admin.cages.index', 'Cages', 'warehouse'],
                    ['admin.breeding.index', 'Breeding', 'heart-pulse'],
                    ['admin.activity.index', 'Activity logs', 'history'],
                    ['admin.system.index', 'System information', 'server'],
                ] as [$route, $label, $icon])
                    <a href="{{ route($route) }}"
                        class="flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-bold transition {{ request()->routeIs($route) ? 'bg-[#E8F5E9] text-[#1B5E20] dark:bg-emerald-500/15 dark:text-emerald-300' : 'text-slate-500 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <i data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i>{{ __($label) }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto border-t border-slate-100 pt-5 dark:border-slate-800">
                <p class="truncate px-3 text-xs font-semibold text-slate-500 dark:text-slate-300">{{ auth()->user()->email }}</p>
                <div class="mt-3 flex items-center gap-2">
                    <a href="{{ route('language.switch', 'en') }}"
                        class="rounded-lg px-3 py-2 text-xs font-black {{ app()->isLocale('en') ? 'bg-emerald-50 text-emerald-800 dark:bg-slate-800 dark:text-emerald-300' : 'text-slate-400' }}">EN</a>
                    <a href="{{ route('language.switch', 'ar') }}"
                        class="rounded-lg px-3 py-2 text-xs font-black {{ app()->isLocale('ar') ? 'bg-emerald-50 text-emerald-800 dark:bg-slate-800 dark:text-emerald-300' : 'text-slate-400' }}">AR</a>
                    <button class="ms-auto rounded-xl border border-slate-200 p-2 text-slate-500 dark:border-slate-700"
                        @click="dark=!dark;localStorage.setItem('dark',dark)" :aria-label="dark ? '{{ __('Light mode') }}' : '{{ __('Dark mode') }}'">
                        <i data-lucide="sun-moon" class="h-4 w-4"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full rounded-xl px-3 py-2 text-start text-sm font-bold text-slate-500 hover:bg-rose-50 hover:text-rose-700 dark:text-slate-300 dark:hover:bg-rose-950">
                        {{ __('Log out') }}
                    </button>
                </form>
            </div>
        </aside>

        <main class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-emerald-100 bg-white/90 px-4 py-4 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-950/90 sm:px-7 lg:px-10">
                <div class="flex min-w-0 items-center gap-3">
                    <button class="rounded-xl border border-emerald-100 p-2 text-slate-500 lg:hidden"
                        @click="sidebarOpen=true" aria-label="{{ __('Open navigation') }}"><i data-lucide="menu" class="h-5 w-5"></i></button>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[.2em] text-emerald-700">{{ __('Toyori platform') }}</p>
                        <h1 class="truncate text-lg font-black tracking-tight sm:text-xl">{{ __('Global administration') }}</h1>
                    </div>
                </div>
                <span class="hidden items-center gap-2 rounded-full bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 sm:inline-flex dark:bg-emerald-500/10 dark:text-emerald-300">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>{{ __('Administrator') }}
                </span>
            </header>

            <div class="mx-auto max-w-[1600px] p-4 sm:p-6 lg:p-10">
                @if (session('admin-success'))
                    <div x-data="{ visible: true }" x-show="visible" x-init="window.dispatchEvent(new CustomEvent('admin-toast', { detail: { type: 'success', message: @js(session('admin-success')) } })); setTimeout(() => visible = false, 3500)"></div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
                        <ul class="list-disc space-y-1 ps-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                {{ $slot }}
            </div>
        </main>
    </div>
    @livewireScripts
    <script>
        document.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());
        document.addEventListener('livewire:navigated', () => window.lucide?.createIcons());
        document.addEventListener('livewire:initialized', () => {
            Livewire.hook('morph.updated', () => window.lucide?.createIcons());
        });
    </script>
</body>

</html>
