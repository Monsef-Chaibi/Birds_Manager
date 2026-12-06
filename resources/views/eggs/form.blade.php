@extends('layouts.app', ['heading' => $egg->exists ? __('Edit egg') : __('Register egg')])
@section('content')
    @include('eggs._form')
@endsection
@push('scripts')
    @include('eggs._scripts')
@endpush
