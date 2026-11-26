@extends('layouts.app', ['heading' => $egg->exists ? 'Edit Egg' : 'Register Egg'])
@section('content')
    @include('eggs._form')
@endsection
@push('scripts')
    @include('eggs._scripts')
@endpush
