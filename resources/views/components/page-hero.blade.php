@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'icon' => 'sparkles',
])

<section
    {{ $attributes->class(['relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#1B5E20] via-[#2E7D32] to-[#66BB6A] p-6 text-white shadow-xl shadow-green-950/10 sm:p-8']) }}>
    <div aria-hidden="true" class="pointer-events-none absolute -end-10 -top-20 h-64 w-64 rounded-full border border-white/10"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -end-2 -top-12 h-48 w-48 rounded-full border border-white/10"></div>
    <div class="relative z-10 grid gap-6 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
        <div class="max-w-2xl">
            @if ($eyebrow)
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-black uppercase tracking-[.16em] text-green-50">
                    <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
                    {{ __($eyebrow) }}
                </span>
            @endif
            <h2 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl">{{ __($title) }}</h2>
            @if ($description)
                <p class="mt-2 max-w-xl text-sm leading-6 text-green-50/90 sm:text-base">{{ __($description) }}</p>
            @endif
        </div>
        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center md:flex-col md:items-end">
            <div aria-hidden="true"
                class="hidden h-24 w-24 shrink-0 place-items-center rounded-[1.75rem] border border-white/20 bg-white/10 shadow-inner sm:grid">
                <i data-lucide="{{ $icon }}" class="h-12 w-12 text-white/90"></i>
            </div>
            @if ($slot->isNotEmpty())
                <div class="flex flex-wrap gap-2 md:justify-end">{{ $slot }}</div>
            @endif
        </div>
    </div>
</section>
