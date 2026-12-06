@php
    $layingDate = old('laying_date', $egg->laying_date?->format('Y-m-d') ?? today()->toDateString());
    $incubationStartDate = old('incubation_start_date', $egg->incubation_start_date?->format('Y-m-d') ?? $layingDate);
    $selectedCageId = old('cage_id', $egg->cage_id ?? ($initialCageId ?? ''));
    $selectedSpecies = old('species', $egg->species ?? '');
    $selectedFatherBirdId = old('father_bird_id', $initialFatherBirdId);
    $selectedMotherBirdId = old('mother_bird_id', $initialMotherBirdId);
    $startDateWasCustomized = old('incubation_start_date') !== null
        ? $incubationStartDate !== old('laying_date', $layingDate)
        : ($egg->exists && $incubationStartDate !== $layingDate);
@endphp
    <div class="mx-auto max-w-3xl">
        @unless ($modal ?? false)
            <a href="{{ $egg->exists ? route('eggs.show', $egg) : route('eggs.index') }}" class="text-sm font-bold text-emerald-700">← {{ __('Back to eggs') }}</a>
        @endunless
        <form data-modal-form method="POST" action="{{ $egg->exists ? route('eggs.update', $egg) : route('eggs.store') }}"
            x-data="window.eggForm(@js($cageBirds), @js($cageOptions ?? []), @js($speciesSettings), @js((string) $selectedCageId), @js($selectedSpecies), @js($layingDate), @js($incubationStartDate), @js((string) $selectedFatherBirdId), @js((string) $selectedMotherBirdId), @js($startDateWasCustomized), @js($egg->exists))"
            x-init="init()"
            class="mt-4 space-y-5 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800 md:p-7">
            @csrf
            @if ($egg->exists)
                @method('PUT')
            @endif
            @if (! $egg->exists)
                <input type="hidden" name="cage_id" :value="cageId">
                <div class="relative" @click.outside="cagePickerOpen = false">
                    <label for="egg-cage-search" class="text-sm font-bold">{{ __('Breeding cage') }}</label>
                    <input id="egg-cage-search" type="search" x-model="cageSearch"
                        @focus="cagePickerOpen = true" @input="if (cageId) { cageId = ''; changeCage(); }"
                        placeholder="{{ __('Search cages or assigned birds...') }}"
                        class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    <div x-cloak x-show="cagePickerOpen || cageSearch"
                        class="absolute z-20 mt-1 max-h-48 w-full space-y-1 overflow-y-auto rounded-xl border bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                        <template x-for="cage in filteredCages" :key="cage.id">
                            <button type="button" @click="selectCage(cage)"
                                class="flex w-full flex-col rounded-lg px-3 py-2 text-left text-sm hover:bg-emerald-50 dark:hover:bg-slate-700">
                                <span class="font-semibold" x-text="cage.name"></span>
                                <span class="text-xs text-slate-400"
                                    x-text="`${cage.birds.length ? cage.birds.map(bird => bird.name || bird.ringNumber || @js(__('Unnamed bird'))).join(', ') : @js(__('No current birds'))} · ${cage.birds.length} ${@js(__('assigned birds'))}`"></span>
                            </button>
                        </template>
                        <p x-show="filteredCages.length === 0" class="p-3 text-sm text-slate-400">{{ __('No cages found.') }}</p>
                    </div>
                    <p x-cloak x-show="selectedCage" class="mt-2 text-xs text-slate-500"
                        x-text="selectedCage ? `${selectedCage.name} · ${selectedCage.birds.length} ${@js(__('assigned birds'))}` : ''"></p>
                    <small data-error="cage_id" class="mt-1 block text-xs text-rose-600">{{ $errors->first('cage_id') }}</small>
                </div>
            @else
                <div class="rounded-2xl bg-slate-50 p-4 text-sm dark:bg-slate-800">
                    <span class="text-xs font-bold uppercase text-slate-400">{{ __('Cage and parents saved with this egg') }}</span>
                    <p class="mt-1 font-bold">{{ $egg->cage->name }} · {{ $egg->fatherBird->name ?: __('Unnamed male') }} + {{ $egg->motherBird->name ?: __('Unnamed female') }}</p>
                </div>
            @endif

            @if (! $egg->exists)
                <div x-cloak x-show="cageId && manualParentSelection" class="grid gap-4 sm:grid-cols-2">
                    <div class="relative" @click.outside="fatherPickerOpen = false">
                        <input type="hidden" name="father_bird_id" :value="fatherBirdId">
                        <label for="egg-father-search" class="text-sm font-bold">{{ __('Father') }}</label>
                        <input id="egg-father-search" type="search" x-model="fatherSearch"
                            @focus="fatherPickerOpen = true" placeholder="{{ __('Search male birds...') }}"
                            class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                        <div x-cloak x-show="fatherPickerOpen || fatherSearch"
                            class="absolute z-20 mt-1 max-h-40 w-full space-y-1 overflow-y-auto rounded-xl border bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                            <button type="button" @click="selectFather(null)"
                                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-emerald-50 dark:hover:bg-slate-700">
                                <span class="font-semibold">{{ __('No father selected') }}</span>
                            </button>
                            <template x-for="bird in filteredMales" :key="bird.id">
                                <button type="button" @click="selectFather(bird)"
                                    class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-emerald-50 dark:hover:bg-slate-700">
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold" x-text="bird.name || @js(__('Unnamed bird'))"></span>
                                        <span class="block truncate text-xs text-slate-400"
                                            x-text="`${bird.ringNumber || @js(__('No ring'))} · ${bird.species}`"></span>
                                    </span>
                                    <b x-text="fatherBirdId === bird.id ? '✓' : '+'"></b>
                                </button>
                            </template>
                            <p x-show="filteredMales.length === 0" class="p-3 text-sm text-slate-400">{{ __('No male birds found.') }}</p>
                        </div>
                        <p x-cloak x-show="selectedFather" class="mt-2 text-xs text-slate-500"
                            x-text="selectedFather ? `${selectedFather.name || @js(__('Unnamed bird'))} · #${selectedFather.ringNumber || @js(__('No ring'))}` : ''"></p>
                        <small data-error="father_bird_id" class="mt-1 block text-xs text-rose-600">{{ $errors->first('father_bird_id') }}</small>
                    </div>
                    <div class="relative" @click.outside="motherPickerOpen = false">
                        <input type="hidden" name="mother_bird_id" :value="motherBirdId">
                        <label for="egg-mother-search" class="text-sm font-bold">{{ __('Mother') }}</label>
                        <input id="egg-mother-search" type="search" x-model="motherSearch"
                            @focus="motherPickerOpen = true" placeholder="{{ __('Search female birds...') }}"
                            class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                        <div x-cloak x-show="motherPickerOpen || motherSearch"
                            class="absolute z-20 mt-1 max-h-40 w-full space-y-1 overflow-y-auto rounded-xl border bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                            <button type="button" @click="selectMother(null)"
                                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-emerald-50 dark:hover:bg-slate-700">
                                <span class="font-semibold">{{ __('No mother selected') }}</span>
                            </button>
                            <template x-for="bird in filteredFemales" :key="bird.id">
                                <button type="button" @click="selectMother(bird)"
                                    class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-emerald-50 dark:hover:bg-slate-700">
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold" x-text="bird.name || @js(__('Unnamed bird'))"></span>
                                        <span class="block truncate text-xs text-slate-400"
                                            x-text="`${bird.ringNumber || @js(__('No ring'))} · ${bird.species}`"></span>
                                    </span>
                                    <b x-text="motherBirdId === bird.id ? '✓' : '+'"></b>
                                </button>
                            </template>
                            <p x-show="filteredFemales.length === 0" class="p-3 text-sm text-slate-400">{{ __('No female birds found.') }}</p>
                        </div>
                        <p x-cloak x-show="selectedMother" class="mt-2 text-xs text-slate-500"
                            x-text="selectedMother ? `${selectedMother.name || @js(__('Unnamed bird'))} · #${selectedMother.ringNumber || @js(__('No ring'))}` : ''"></p>
                        <small data-error="mother_bird_id" class="mt-1 block text-xs text-rose-600">{{ $errors->first('mother_bird_id') }}</small>
                    </div>
                    <p x-cloak x-show="cageId && (!males.length || !females.length)" class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800 sm:col-span-2">
                        {{ __('This cage does not have both a male and female assigned. Assign a complete pair to the cage before registering an egg.') }}
                    </p>
                    <p x-cloak x-show="cageId && males.length && females.length" class="rounded-xl bg-blue-50 p-3 text-sm text-blue-800 sm:col-span-2">
                        {{ __('This cage has multiple birds. Select the father and mother for this egg; no pair will be chosen automatically.') }}
                    </p>
                </div>
                <template x-if="cageId && !manualParentSelection && fatherBirdId && motherBirdId">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <input type="hidden" name="father_bird_id" :value="fatherBirdId">
                        <input type="hidden" name="mother_bird_id" :value="motherBirdId">
                        <div class="rounded-2xl bg-emerald-50 p-4 text-sm dark:bg-emerald-500/10">
                            <p class="text-xs font-bold uppercase text-emerald-700">{{ __('Father · automatically selected') }}</p>
                            <p class="mt-1 font-bold" x-text="selectedPair?.father?.name"></p>
                            <p class="text-xs text-slate-500" x-text="`#${selectedPair?.father?.ringNumber}`"></p>
                        </div>
                        <div class="rounded-2xl bg-emerald-50 p-4 text-sm dark:bg-emerald-500/10">
                            <p class="text-xs font-bold uppercase text-emerald-700">{{ __('Mother · automatically selected') }}</p>
                            <p class="mt-1 font-bold" x-text="selectedPair?.mother?.name"></p>
                            <p class="text-xs text-slate-500" x-text="`#${selectedPair?.mother?.ringNumber}`"></p>
                        </div>
                    </div>
                </template>
            @else
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-emerald-50 p-4 text-sm dark:bg-emerald-500/10">
                        <p class="text-xs font-bold uppercase text-emerald-700">{{ __('Saved father') }}</p>
                        <p class="mt-1 font-bold">{{ $egg->fatherBird->name ?: __('Unnamed bird') }}</p>
                        <p class="text-xs text-slate-500">#{{ $egg->fatherBird->ring_number ?: __('No ring') }}</p>
                    </div>
                    <div class="rounded-2xl bg-emerald-50 p-4 text-sm dark:bg-emerald-500/10">
                        <p class="text-xs font-bold uppercase text-emerald-700">{{ __('Saved mother') }}</p>
                        <p class="mt-1 font-bold">{{ $egg->motherBird->name ?: __('Unnamed bird') }}</p>
                        <p class="text-xs text-slate-500">#{{ $egg->motherBird->ring_number ?: __('No ring') }}</p>
                    </div>
                </div>
            @endif

            <label class="block text-sm font-bold">{{ __('Egg species') }}
                <select required name="species" x-model="species" @change="calculate()" :disabled="!isEditing && !selectedPair" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800">
                    <option value="">{{ __('Select a configured species') }}</option>
                    <template x-if="species && !settings[species]">
                        <option :value="species" x-text="species"></option>
                    </template>
                    @foreach ($settings as $setting)
                        <option value="{{ $setting->species }}">{{ __($setting->species) }} · {{ $setting->minimum_days }}–{{ $setting->maximum_days }} {{ __('days') }}</option>
                    @endforeach
                </select>
                <small data-error="species" class="mt-1 block text-xs text-rose-600">{{ $errors->first('species') }}</small>
            </label>
            <p x-cloak x-show="species && !settings[species]" class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                {{ __('No incubation settings are configured for this species.') }} <a href="{{ route('incubation-settings.index') }}" class="font-bold underline">{{ __('Configure incubation settings') }}</a> {{ __('first.') }}
            </p>
            <p x-cloak x-show="selectedPair && selectedPair.father.species !== selectedPair.mother.species && !species" class="rounded-xl bg-blue-50 p-3 text-sm text-blue-800">
                {{ __('These parents are different species. Choose the egg species to use for incubation estimates.') }}
            </p>
            <p x-show="Object.keys(settings).length === 0" class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                {{ __('No incubation settings exist yet.') }} <a href="{{ route('incubation-settings.index') }}" class="font-bold underline">{{ __('Add species settings') }}</a> {{ __('before registering an egg.') }}
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-bold">{{ __('Laying date') }}
                    <input required type="date" name="laying_date" x-model="layingDate" @change="changeLayingDate()" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    <small data-error="laying_date" class="mt-1 block text-xs text-rose-600">{{ $errors->first('laying_date') }}</small>
                </label>
                <label class="text-sm font-bold">{{ __('Incubation start date') }}
                    <input required type="date" name="incubation_start_date" x-model="incubationStartDate" @change="startDateCustomized = true; calculate()" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    <small data-error="incubation_start_date" class="mt-1 block text-xs text-rose-600">{{ $errors->first('incubation_start_date') }}</small>
                </label>
            </div>

            <div x-cloak x-show="preview" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-500/10">
                <p class="text-sm font-black text-emerald-900 dark:text-emerald-100">{{ __('Expected hatching window') }} <span class="font-normal text-emerald-800 dark:text-emerald-200">({{ __('estimate only') }})</span></p>
                <div class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                    <p>{{ __('Earliest') }} <b class="block" x-text="preview?.minimum"></b></p>
                    <p>{{ __('Estimated') }} <b class="block" x-text="preview?.estimated"></b></p>
                    <p>{{ __('Latest') }} <b class="block" x-text="preview?.maximum"></b></p>
                </div>
            </div>
            @if ($egg->exists)
                <label class="block text-sm font-bold">{{ __('Status') }}
                    <select required name="status" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                        @foreach (\App\Models\Egg::STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('status', $egg->status) === $status)>{{ __($status) }}</option>
                        @endforeach
                    </select>
                    <small data-error="status" class="mt-1 block text-xs text-rose-600">{{ $errors->first('status') }}</small>
                </label>
                <label class="block text-sm font-bold">{{ __('Actual hatching date') }}
                    <input type="date" name="hatched_at" value="{{ old('hatched_at', $egg->hatched_at?->format('Y-m-d')) }}"
                        class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('When first marked Hatched, this defaults to today if left blank. Enter the actual date if it hatched earlier.') }}</span>
                    <small data-error="hatched_at" class="mt-1 block text-xs text-rose-600">{{ $errors->first('hatched_at') }}</small>
                </label>
            @endif
            <label class="block text-sm font-bold">{{ __('Notes') }}
                <textarea name="notes" rows="4" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">{{ old('notes', $egg->notes) }}</textarea>
                <small data-error="notes" class="mt-1 block text-xs text-rose-600">{{ $errors->first('notes') }}</small>
            </label>
            <div class="flex flex-wrap justify-end gap-3">
                @if ($modal ?? false)
                    <button type="button" @click="close()" class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button>
                @else
                    <a href="{{ $egg->exists ? route('eggs.show', $egg) : route('eggs.index') }}" class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</a>
                @endif
                <button data-submit :disabled="!species || !settings[species] || (!isEditing && !selectedPair)" class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">{{ $egg->exists ? __('Save changes') : __('Register egg') }}</button>
            </div>
        </form>
    </div>
