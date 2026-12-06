@extends('layouts.app', ['heading' => $bird->exists ? __('Edit bird') : __('Add a bird')])
@section('content')
<div x-data="{ close() { window.history.back() } }" class="max-w-2xl rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
    @include('birds._form')
</div>
@endsection
