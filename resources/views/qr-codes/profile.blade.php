<div class="mx-auto max-w-3xl space-y-5">
    <div class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div>
                <p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Scanned profile') }}</p>
                <h2 class="mt-1 text-3xl font-black">{{ $title }}</h2>
                <p class="mt-2 text-sm text-slate-500">{{ $subtitle }}</p>
            </div>
            <div class="rounded-2xl bg-white p-2 ring-1 ring-[#A5D6A7]"><img src="{{ $qrImage }}"
                    alt="{{ __('QR code') }}" class="h-32 w-32"></div>
        </div>
        <div class="mt-6 grid gap-3 sm:grid-cols-2">@include('qr-codes._details', ['rows' => $details])</div>
        <div class="mt-6 flex flex-wrap gap-2"><a href="{{ $editUrl }}"
                class="bm-button-primary rounded-xl px-4 py-3 text-sm font-bold">{{ __('Edit') }}</a><a
                href="{{ $noteUrl }}"
                class="bm-button-outline rounded-xl px-4 py-3 text-sm font-bold">{{ __('Add Note') }}</a><a
                href="{{ $activityUrl }}"
                class="bm-button-outline rounded-xl px-4 py-3 text-sm font-bold">{{ __('Add Activity') }}</a><a
                href="{{ $feedingUrl }}"
                class="bm-button-outline rounded-xl px-4 py-3 text-sm font-bold">{{ __('Add Feeding Program') }}</a>
        </div>
    </div>
    {{ $content }}
</div>
