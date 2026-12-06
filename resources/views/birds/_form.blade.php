@php
    $speciesLabels = collect(array_keys($speciesMutations))->mapWithKeys(fn ($species) => [$species => __($species)]);
    $mutationLabels = collect($speciesMutations)
        ->flatten()
        ->unique()
        ->mapWithKeys(fn ($mutation) => [$mutation => __($mutation)]);
@endphp
<form data-modal-form method="POST" action="{{ $bird->exists ? route('birds.update', $lockRelationships ? [$bird, 'lock_relationships' => 1] : $bird) : route('birds.store') }}"
    class="space-y-5"
    x-data="{ species: @js(old('species', $bird->species ?: 'Canary')), mutation: @js(old('color_mutations', $bird->color_mutations ?: 'Normal')), mutations: @js($speciesMutations), speciesLabels: @js($speciesLabels), mutationLabels: @js($mutationLabels) }"
    x-init="if (!mutations[species].includes(mutation)) mutation = mutations[species][0]">
    @csrf
    @if ($bird->exists)
        @method('PUT')
    @endif
    @if ($egg)
        <input type="hidden" name="egg_id" value="{{ $egg->id }}">
    @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="text-sm font-bold">{{ __('Name') }} <span class="font-normal text-slate-400">({{ __('optional if ring number is entered') }})</span>
            <input name="name" value="{{ old('name', $bird->name) }}"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
            <small data-error="name" class="mt-1 block text-xs text-rose-600"></small>
        </label>
        <label class="text-sm font-bold">{{ __('Ring number') }} <span class="font-normal text-slate-400">({{ __('optional if name is entered') }})</span>
            <input name="ring_number" value="{{ old('ring_number', $bird->ring_number) }}"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
            <small data-error="ring_number" class="mt-1 block text-xs text-rose-600"></small>
        </label>
        @if ($egg)
            <div class="text-sm font-bold">
                {{ __('Species') }}
                <input type="hidden" name="species" value="{{ $egg->species }}">
                <p class="mt-2 rounded-xl bg-slate-50 px-3 py-3 dark:bg-slate-800">{{ __($egg->species) }}</p>
            </div>
        @else
            <label class="text-sm font-bold">{{ __('Species') }}
                <select required name="species" x-model="species" @change="mutation = mutations[species][0]"
                    class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    <template x-for="option in Object.keys(mutations)" :key="option">
                        <option :value="option" x-text="speciesLabels[option] ?? option"></option>
                    </template>
                </select>
                <small data-error="species" class="mt-1 block text-xs text-rose-600"></small>
            </label>
        @endif
        <label class="text-sm font-bold">{{ __('Color & mutation') }}
            <select required name="color_mutations" x-model="mutation"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                <template x-for="option in mutations[species]" :key="option">
                    <option :value="option" x-text="mutationLabels[option] ?? option"></option>
                </template>
            </select>
            <small data-error="color_mutations" class="mt-1 block text-xs text-rose-600"></small>
        </label>
        <label class="text-sm font-bold">{{ __('Gender') }}
            <select required name="gender"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                @foreach (['Male', 'Female', 'Baby Bird', 'Unknown'] as $gender)
                    <option value="{{ $gender }}" @selected(old('gender', $bird->gender ?: 'Unknown') === $gender)>
                        {{ __($gender) }}
                    </option>
                @endforeach
            </select>
            <small data-error="gender" class="mt-1 block text-xs text-rose-600"></small>
        </label>
        @if ($egg)
            <div class="text-sm font-bold">
                {{ __('Father') }}
                <input type="hidden" name="father_bird_id" value="{{ $egg->father_bird_id }}">
                <p class="mt-2 rounded-xl bg-slate-50 px-3 py-3 dark:bg-slate-800">
                    {{ $egg->fatherBird->name ?: __('Unnamed bird') }} · {{ $egg->fatherBird->ring_number ?: __('No ring') }}
                </p>
            </div>
            <div class="text-sm font-bold">
                {{ __('Mother') }}
                <input type="hidden" name="mother_bird_id" value="{{ $egg->mother_bird_id }}">
                <p class="mt-2 rounded-xl bg-slate-50 px-3 py-3 dark:bg-slate-800">
                    {{ $egg->motherBird->name ?: __('Unnamed bird') }} · {{ $egg->motherBird->ring_number ?: __('No ring') }}
                </p>
            </div>
        @else
            <div>
                <x-record-picker :items="$maleBirds" kind="bird" label="Father" name="father_bird_id"
                    :selected="$lockRelationships ? $bird->father_bird_id : old('father_bird_id', $bird->father_bird_id)"
                    empty-label="Unknown" placeholder="Search male birds..." :dropdown="true"
                    :disabled="$lockRelationships" />
                <small data-error="father_bird_id" class="mt-1 block text-xs text-rose-600"></small>
            </div>
            <div>
                <x-record-picker :items="$femaleBirds" kind="bird" label="Mother" name="mother_bird_id"
                    :selected="$lockRelationships ? $bird->mother_bird_id : old('mother_bird_id', $bird->mother_bird_id)"
                    empty-label="Unknown" placeholder="Search female birds..." :dropdown="true"
                    :disabled="$lockRelationships" />
                <small data-error="mother_bird_id" class="mt-1 block text-xs text-rose-600"></small>
            </div>
        @endif
        <label class="text-sm font-bold">
            {{ __('Date of birth') }} @if ($egg)<span class="font-normal text-slate-400">({{ __('actual hatch date') }})</span>@endif
            <input type="date" name="date_of_birth"
                value="{{ $egg ? $egg->hatched_at?->format('Y-m-d') : old('date_of_birth', $bird->date_of_birth?->format('Y-m-d')) }}"
                @if ($egg) readonly @endif
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
            <small data-error="date_of_birth" class="mt-1 block text-xs text-rose-600"></small>
        </label>
        <label class="text-sm font-bold">{{ __('Purchase date') }}
            <input type="date" name="purchase_date"
                value="{{ old('purchase_date', $bird->purchase_date?->format('Y-m-d')) }}"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
            <small data-error="purchase_date" class="mt-1 block text-xs text-rose-600"></small>
        </label>
        <label class="text-sm font-bold">{{ __('Health status') }}
            <input required name="health_status" value="{{ old('health_status', $bird->health_status ?: 'Healthy') }}"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
            <small data-error="health_status" class="mt-1 block text-xs text-rose-600"></small>
        </label>
        <label class="text-sm font-bold sm:col-span-2">{{ __('Description') }}
            <textarea name="description" rows="3"
                class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">{{ old('description', $bird->description) }}</textarea>
            <small data-error="description" class="mt-1 block text-xs text-rose-600"></small>
        </label>
    </div>
    @if ($egg && ! $egg->hatched_at)
        <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
            {{ __('Record the actual hatching date on the egg before creating its bird.') }}
            <a href="{{ route('eggs.edit', $egg) }}" class="font-bold underline">{{ __('Edit egg') }}</a>
        </p>
    @endif
    <div class="flex justify-end gap-3">
        <button type="button" @click="close()" class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button>
        <button data-submit @if ($egg && ! $egg->hatched_at) disabled @endif class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">{{ __('Save bird') }}</button>
    </div>
</form>
