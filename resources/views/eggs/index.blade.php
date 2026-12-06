@extends('layouts.app', ['heading' => 'Egg Management'])
@section('content')
    <x-page-hero class="mb-6" eyebrow="Breeding care" title="Follow every egg from lay to hatch"
        description="Track saved parents, incubation dates, and estimated hatch windows. Dates are estimates, not guarantees."
        icon="egg">
        <a href="{{ route('eggs.create') }}" data-modal-url="{{ route('eggs.create', ['modal' => 1]) }}"
            data-modal-title="{{ __('Register egg') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Add egg') }}
        </a>
    </x-page-hero>
    <livewire:eggs.index />
@endsection
@push('scripts')
    @include('eggs._scripts')
@endpush
