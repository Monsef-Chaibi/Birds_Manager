<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}" data-swal-confirm-button="{{ __('Delete') }}" data-swal-cancel-button="{{ __('Cancel') }}" x-data="{ dark: localStorage.getItem('dark') === 'true', sidebar: false }"
    x-bind:class="{ 'dark': dark }">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('Bird Manager') }}</title>
    @vite('resources/js/app.js')
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class'
        };
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        [x-cloak] {
            display: none !important
        }

        body {
            font-family: Inter, ui-sans-serif, system-ui, sans-serif
        }

        html[dir="rtl"] body {
            font-family: "Noto Naskh Arabic", Tahoma, Arial, system-ui, sans-serif
        }

        html[dir="rtl"] .text-left {
            text-align: right
        }

        html[dir="rtl"] .text-right {
            text-align: left
        }

        input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
        select,
        textarea,
        button:not(.bm-compact-control):not([aria-label]):not([class~="grid"]):not([class~="p-2"]):not([class~="text-2xl"]):not([class~="fc-button"]) {
            padding: .75rem 1rem !important
        }

        .saas-card {
            box-shadow: 0 12px 35px rgba(27, 94, 32, .06)
        }

        :root {
            --bm-primary: #66BB6A;
            --bm-dark: #1B5E20;
            --bm-light: #A5D6A7;
            --bm-bg: #E8F5E9
        }

        .bm-filter-panel {
            border: 1px solid var(--bm-light);
            box-shadow: 0 18px 45px rgb(27 94 32 / 12%)
        }

        .bm-control {
            border: 1px solid #d7ded8;
            background: #f8fbf8;
            transition: border-color .2s, box-shadow .2s
        }

        .bm-control:focus {
            border-color: var(--bm-primary);
            box-shadow: 0 0 0 3px rgb(102 187 106 / 18%);
            outline: 0
        }

        .bm-button-primary {
            background: var(--bm-primary);
            color: #fff
        }

        .bm-button-primary:hover {
            background: var(--bm-dark)
        }

        .bm-button-outline {
            border: 1px solid var(--bm-light);
            color: var(--bm-dark)
        }

        .bm-button-outline:hover,
        .bm-chip {
            background: var(--bm-bg)
        }

        .bm-calendar .fc {
            --fc-border-color: #e4eee5;
            --fc-button-bg-color: var(--bm-primary);
            --fc-button-border-color: var(--bm-primary);
            --fc-button-hover-bg-color: var(--bm-dark);
            --fc-button-hover-border-color: var(--bm-dark);
            --fc-today-bg-color: var(--bm-bg);
            color: #263328
        }

        .bm-calendar .fc .fc-toolbar {
            gap: 1rem;
            margin-bottom: 1.5rem
        }

        .bm-calendar .fc .fc-toolbar-title {
            color: var(--bm-dark);
            font-size: 1.2rem;
            font-weight: 800
        }

        .bm-calendar .fc .fc-button {
            border-radius: .75rem;
            box-shadow: none;
            font-weight: 700;
            padding: .55rem .8rem
        }

        .bm-calendar .fc .fc-button-group {
            gap: .35rem
        }

        .bm-calendar .fc .fc-button-group>.fc-button {
            border-radius: .75rem
        }

        .bm-calendar .fc .fc-daygrid-day-number {
            padding: .65rem;
            color: #657367;
            font-weight: 700
        }

        .bm-calendar .fc .fc-day-today .fc-daygrid-day-number {
            display: inline-grid;
            min-width: 2rem;
            place-items: center;
            margin: .25rem;
            border-radius: 999px;
            background: var(--bm-primary);
            color: #fff
        }

        .bm-calendar .fc .fc-event {
            border: 0;
            border-radius: .55rem;
            margin: .2rem .3rem;
            padding: .25rem .4rem;
            font-weight: 700
        }
    </style>
    @livewireStyles
    @stack('head')
</head>

<body class="min-h-screen bg-[#E8F5E9]/40 text-[#1B5E20] antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="min-h-screen md:flex">
        <div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-30 bg-slate-950/40 md:hidden"
            @click="sidebar=false"></div>
        <aside x-cloak x-bind:class="sidebar ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full md:translate-x-0'"
            class="fixed inset-y-0 start-0 z-40 w-72 shrink-0 border-e border-[#A5D6A7] bg-white p-5 transition-transform duration-300 dark:border-slate-800 dark:bg-[#1B5E20] md:sticky md:inset-y-auto md:top-0 md:h-screen md:self-start md:overflow-y-auto md:block md:translate-x-0 rtl:md:translate-x-0">
            <div class="flex items-center justify-between">
                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 text-lg font-black tracking-tight"><span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-[#66BB6A] text-xl text-white shadow-lg shadow-green-900/10">✦</span><span>{{ __('Bird Manager') }}</span></a>
                <button class="bm-compact-control rounded-xl p-2 text-slate-400 md:hidden" @click="sidebar=false"><i data-lucide="x"
                        class="h-5 w-5"></i></button>
            </div>
            <p class="mb-4 mt-10 px-3 text-[10px] font-black uppercase tracking-[.2em] text-slate-400">
                {{ __('Workspace') }}</p>
            <nav class="space-y-1">
                @foreach ([['dashboard', 'Overview', 'layout-dashboard'], ['birds.index', 'Birds', 'bird'], ['cages.index', 'Cages', 'warehouse'], ['eggs.index', 'Egg Management', 'egg'], ['feeding-programs.index', 'Feeding Programs', 'utensils'], ['calendar', 'Calendar', 'calendar-days'], ['activities.index', 'Activities', 'check-check'], ['notes.index', 'Notes', 'notebook-pen'], ['qr.index', 'QR Codes', 'qr-code'], ['incubation-settings.index', 'Incubation Settings', 'settings-2'], ['settings', 'Settings', 'monitor-smartphone']] as [$route, $label, $icon])
                    <a href="{{ route($route) }}"
                        class="flex items-center gap-3 rounded-2xl px-3 py-3 text-sm font-bold transition {{ request()->routeIs($route) ? 'bg-[#E8F5E9] text-[#1B5E20] dark:bg-green-500/10 dark:text-green-300' : 'text-slate-500 hover:bg-[#E8F5E9] dark:hover:bg-slate-800' }}"><i
                            data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i>{{ __($label) }}</a>
                @endforeach
            </nav>
            <div class="mt-8 border-t border-[#A5D6A7] pt-5 dark:border-slate-700">
                <p class="truncate px-3 text-xs font-semibold text-slate-500 dark:text-slate-300">{{ auth()->user()->email }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full rounded-xl px-3 py-2 text-start text-sm font-bold text-slate-500 transition hover:bg-rose-50 hover:text-rose-700 dark:text-slate-300 dark:hover:bg-rose-950 dark:hover:text-rose-300">
                        {{ __('Log out') }}
                    </button>
                </form>
            </div>
            <div class="mt-10 rounded-3xl bg-[#E8F5E9] p-4 dark:bg-green-500/10">
                <p class="text-sm font-black text-[#1B5E20] dark:text-green-200">{{ __('A calmer routine') }}</p>
                <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-green-100/70">
                    {{ __('Keep every feathered friend healthy, happy, and accounted for.') }}</p>
            </div>
        </aside>
        <main class="min-w-0 flex-1">
            <header
                class="sticky top-0 z-20 flex items-center justify-between border-b border-[#A5D6A7] bg-[#E8F5E9]/90 px-5 py-4 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-950/90 md:px-10">
                <div class="flex items-center gap-3"><button
                        class="rounded-xl border border-[#A5D6A7] p-2 text-slate-500 md:hidden dark:border-slate-700"
                        @click="sidebar=true"><i data-lucide="menu" class="h-5 w-5"></i></button>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-[.2em] text-[#1B5E20]">
                            {{ __('Good :period', ['period' => app()->isLocale('ar') ? (now()->format('A') === 'AM' ? 'صباحًا' : 'مساءً') : now()->format('A')]) }}</p>
                        <h1 class="text-xl font-black tracking-tight">{{ __($heading ?? 'Your aviary at a glance') }}
                        </h1>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <div
                        class="hidden items-center gap-1 rounded-xl border border-[#A5D6A7] bg-white p-1 text-xs font-black dark:border-slate-700 dark:bg-[#1B5E20] sm:flex">
                        <a href="{{ route('language.switch', 'en') }}"
                            class="rounded-lg px-2 py-1 {{ app()->isLocale('en') ? 'bg-[#E8F5E9] text-[#1B5E20]' : 'text-slate-400' }}">EN</a><a
                            href="{{ route('language.switch', 'ar') }}"
                            class="rounded-lg px-2 py-1 {{ app()->isLocale('ar') ? 'bg-[#E8F5E9] text-[#1B5E20]' : 'text-slate-400' }}">AR</a>
                    </div>
                    <button class="bm-compact-control" @click="dark=!dark;localStorage.setItem('dark',dark)"
                        :aria-label="dark ? '{{ __('Light mode') }}' : '{{ __('Dark mode') }}'"
                        class="grid h-10 w-10 place-items-center rounded-xl border border-[#A5D6A7] bg-white text-slate-500 transition hover:text-[#1B5E20] dark:border-slate-700 dark:bg-[#1B5E20]"><i
                            data-lucide="sun-moon" class="h-4 w-4"></i></button>
                    <a href="{{ route('birds.create') }}" data-modal-url="{{ route('birds.create', ['modal' => 1]) }}"
                        data-modal-title="{{ __('Add bird') }}"
                        class="hidden items-center gap-2 rounded-xl bg-[#66BB6A] px-4 py-2.5 text-sm font-black text-white shadow-lg shadow-green-900/10 transition hover:bg-[#1B5E20] sm:flex"><i
                            data-lucide="plus" class="h-4 w-4"></i>{{ __('Add bird') }}</a>
                </div>
            </header>
            <div class="mx-auto max-w-[1440px] p-5 md:p-10">
                @if (session('success'))
                    <div
                        class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                        {{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <ul class="list-disc ps-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </div>
        </main>
    </div>
    @include('components.modal')
    @stack('scripts')
    @livewireScripts
    <script>
        document.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());
        document.addEventListener('livewire:navigated', () => window.lucide?.createIcons());
    </script>
</body>

</html>
