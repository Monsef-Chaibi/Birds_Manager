@extends('layouts.app', ['heading' => $cage->exists ? __('Edit cage') : __('Add a cage')])
@section('content')
    <div x-data="{ close() { window.history.back() } }" class="max-w-2xl rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
        @include('cages._form')
    </div>
@endsection
