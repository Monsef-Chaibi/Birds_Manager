@extends('layouts.app', ['heading' => $note->exists ? __('Edit note') : __('Write a note')])
@section('content')
    <form method="POST" action="{{ $note->exists ? route('notes.update', $note) : route('notes.store') }}"
        class="max-w-2xl rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
        @csrf
        @if ($note->exists)
            @method('PUT')
        @endif
        <label class="block text-sm font-bold">{{ __('Title') }}
            <input name="title" value="{{ old('title', $note->title) }}"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
        </label>
        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <label class="text-sm font-bold">{{ __('Category') }}
                <input name="category" value="{{ old('category', $note->category ?: 'General') }}"
                    class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
            </label>
            <label class="text-sm font-bold">{{ __('Recorded at') }}
                <input type="datetime-local" name="recorded_at"
                    value="{{ old('recorded_at', $note->recorded_at?->format('Y-m-d\TH:i')) }}"
                    class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
            </label>
            <x-record-picker :items="$birds" kind="bird" label="Related bird" name="bird_id"
                :selected="old('bird_id', $note->bird_id)" empty-label="None" placeholder="Search birds..." />
            <x-record-picker :items="$cages" kind="cage" label="Related cage" name="cage_id"
                :selected="old('cage_id', $note->cage_id)" empty-label="None" placeholder="Search cages..." />
        </div>
        <label class="mt-5 block text-sm font-bold">{{ __('What happened?') }}
            <textarea name="description" rows="7"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">{{ old('description', $note->description) }}</textarea>
        </label>
        <button class="mt-6 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white">{{ __('Save note') }}</button>
    </form>
@endsection
