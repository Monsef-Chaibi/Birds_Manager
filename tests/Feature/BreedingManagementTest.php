<?php

namespace Tests\Feature;

use App\Livewire\Eggs\Index as EggsIndex;
use App\Models\Bird;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\IncubationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AuthenticatesAsUser;
use Tests\TestCase;

class BreedingManagementTest extends TestCase
{
    use AuthenticatesAsUser;
    use RefreshDatabase;

    public function test_bird_creation_links_a_male_father_and_female_mother(): void
    {
        $father = Bird::factory()->male()->create(['name' => 'Father']);
        $mother = Bird::factory()->female()->create(['name' => 'Mother']);

        $this->postJson(route('birds.store'), [
            'name' => 'Chick',
            'ring_number' => 'CH-001',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
        ])->assertOk();

        $chick = Bird::where('ring_number', 'CH-001')->firstOrFail();
        $this->assertSame($father->id, $chick->fatherBird->id);
        $this->assertSame($mother->id, $chick->motherBird->id);
        $this->get(route('birds.show', $chick))->assertOk()->assertSee('Father')->assertSee('Mother');
    }

    public function test_bird_creation_rejects_parents_with_the_wrong_gender(): void
    {
        $female = Bird::factory()->female()->create();
        $male = Bird::factory()->male()->create();

        $this->postJson(route('birds.store'), [
            'name' => 'Invalid chick',
            'ring_number' => 'CH-002',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
            'father_bird_id' => $female->id,
            'mother_bird_id' => $male->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['father_bird_id', 'mother_bird_id']);

        $this->assertDatabaseMissing('birds', ['ring_number' => 'CH-002']);
    }

    public function test_a_bird_cannot_be_its_own_parent(): void
    {
        $bird = Bird::factory()->male()->create();

        $this->putJson(route('birds.update', $bird), [
            'name' => $bird->name,
            'ring_number' => $bird->ring_number,
            'species' => $bird->species,
            'color_mutations' => $bird->color_mutations,
            'gender' => 'Male',
            'father_bird_id' => $bird->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('father_bird_id');
    }

    public function test_egg_form_uses_only_birds_currently_assigned_to_each_cage(): void
    {
        $cage = Cage::factory()->create();
        $father = Bird::factory()->male()->create(['name' => 'Current father']);
        $mother = Bird::factory()->female()->create(['name' => 'Current mother']);
        $extraMale = Bird::factory()->male()->create(['name' => 'Extra current male']);
        $extraFemale = Bird::factory()->female()->create(['name' => 'Extra current female']);
        $removedBird = Bird::factory()->male()->create(['name' => 'Former cage bird']);
        $this->assignBirdsToCage($cage, $father, $mother, $extraMale, $extraFemale, $removedBird);
        $cage->birds()->updateExistingPivot($removedBird->id, ['removed_at' => now()]);

        $this->get(route('eggs.create'))
            ->assertOk()
            ->assertSee($father->name)
            ->assertSee($mother->name)
            ->assertSee($extraMale->name)
            ->assertSee($extraFemale->name)
            ->assertDontSee($removedBird->name);
    }

    public function test_egg_creation_modal_returns_a_form_fragment(): void
    {
        $this->get(route('eggs.create', ['modal' => 1]))
            ->assertOk()
            ->assertSee('data-modal-form', false)
            ->assertSee('Register egg')
            ->assertDontSee('Bird Manager');

        $this->get(route('eggs.index'))
            ->assertOk()
            ->assertSee('data-modal-url', false)
            ->assertSee('data-egg-rows', false);
    }

    public function test_egg_creation_prefills_the_cage_from_a_scanned_cage_profile(): void
    {
        $cage = Cage::factory()->create();

        $this->get(route('eggs.create', ['modal' => 1, 'cage_id' => $cage->id]))
            ->assertOk()
            ->assertViewHas('initialCageId', $cage->id);
    }

    public function test_egg_creation_rejects_parents_not_currently_assigned_to_the_selected_cage(): void
    {
        $cage = Cage::factory()->create();
        $otherCage = Cage::factory()->create();
        $father = Bird::factory()->male()->create();
        $mother = Bird::factory()->female()->create();
        $this->assignBirdsToCage($cage, $father);
        $this->assignBirdsToCage($otherCage, $mother);

        $this->postJson(route('eggs.store'), [
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-10',
        ])->assertUnprocessable()->assertJsonValidationErrors('mother_bird_id');

        $this->assertDatabaseCount('eggs', 0);
    }

    public function test_egg_creation_rejects_a_bird_with_the_wrong_parent_gender(): void
    {
        $cage = Cage::factory()->create();
        $male = Bird::factory()->male()->create();
        $female = Bird::factory()->female()->create();
        $this->assignBirdsToCage($cage, $male, $female);

        $this->postJson(route('eggs.store'), [
            'cage_id' => $cage->id,
            'father_bird_id' => $female->id,
            'mother_bird_id' => $male->id,
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-10',
        ])->assertUnprocessable()->assertJsonValidationErrors(['father_bird_id', 'mother_bird_id']);

        $this->assertDatabaseCount('eggs', 0);
    }

    public function test_egg_creation_rejects_the_same_bird_as_both_parents(): void
    {
        $cage = Cage::factory()->create();
        $male = Bird::factory()->male()->create();
        $this->assignBirdsToCage($cage, $male);

        $this->postJson(route('eggs.store'), [
            'cage_id' => $cage->id,
            'father_bird_id' => $male->id,
            'mother_bird_id' => $male->id,
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-10',
        ])->assertUnprocessable()->assertJsonValidationErrors('mother_bird_id');

        $this->assertDatabaseCount('eggs', 0);
    }

    public function test_mixed_species_egg_requires_a_species_choice(): void
    {
        $cage = Cage::factory()->create();
        $father = Bird::factory()->male()->create(['species' => 'Canary']);
        $mother = Bird::factory()->female()->create(['species' => 'Gouldian Finch']);
        $this->assignBirdsToCage($cage, $father, $mother);
        $eggData = [
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-10',
        ];

        $this->postJson(route('eggs.store'), $eggData)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('species');

        $this->postJson(route('eggs.store'), $eggData + ['species' => 'Gouldian Finch'])
            ->assertCreated();

        $this->assertDatabaseHas('eggs', [
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
            'species' => 'Gouldian Finch',
        ]);
    }

    public function test_egg_creation_uses_the_cages_pair_and_calculates_hatch_dates(): void
    {
        $cage = Cage::factory()->create();
        $father = Bird::factory()->male()->create(['species' => 'Canary']);
        $mother = Bird::factory()->female()->create(['species' => 'Canary']);
        $this->assignBirdsToCage($cage, $father, $mother);

        $response = $this->postJson(route('eggs.store'), [
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-11',
            'notes' => 'First clutch egg',
        ]);
        $response->assertCreated()->assertJsonStructure(['egg', 'rowHtml']);

        $this->assertStringContainsString('Mar 10, 2030', $response->json('rowHtml'));
        $this->assertStringContainsString('Cage eggs: 1', $response->json('rowHtml'));
        $this->assertStringContainsString('Pair eggs: 1', $response->json('rowHtml'));

        $egg = Egg::with(['fatherBird', 'motherBird'])->firstOrFail();
        $this->assertSame($father->id, $egg->father_bird_id);
        $this->assertSame($mother->id, $egg->mother_bird_id);
        $this->assertSame('Canary', $egg->species);
        $this->assertSame('2030-03-24', $egg->minimum_hatch_date->toDateString());
        $this->assertSame('2030-03-25', $egg->estimated_hatch_date->toDateString());
        $this->assertSame('2030-03-25', $egg->maximum_hatch_date->toDateString());
        $this->assertNotEmpty($egg->egg_number);

        $newFather = Bird::factory()->male()->create();
        $newMother = Bird::factory()->female()->create();
        $cage->birds()->updateExistingPivot($father->id, ['removed_at' => now()]);
        $cage->birds()->updateExistingPivot($mother->id, ['removed_at' => now()]);
        $this->assignBirdsToCage($cage, $newFather, $newMother);

        $this->assertSame($father->id, $egg->fresh()->father_bird_id);
        $this->assertSame($mother->id, $egg->fresh()->mother_bird_id);
    }

    public function test_egg_creation_uses_the_explicit_pair_when_a_cage_has_multiple_birds(): void
    {
        $cage = Cage::factory()->create();
        $firstMale = Bird::factory()->male()->create(['species' => 'Canary']);
        $selectedMale = Bird::factory()->male()->create(['species' => 'Canary']);
        $female = Bird::factory()->female()->create(['species' => 'Canary']);
        $this->assignBirdsToCage($cage, $firstMale, $selectedMale, $female);

        $this->get(route('eggs.create'))
            ->assertOk()
            ->assertSee($firstMale->name)
            ->assertSee($selectedMale->name)
            ->assertSee($female->name);

        $this->postJson(route('eggs.store'), [
            'cage_id' => $cage->id,
            'father_bird_id' => $selectedMale->id,
            'mother_bird_id' => $female->id,
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-10',
        ])->assertCreated();

        $egg = Egg::query()->firstOrFail();
        $this->assertSame($selectedMale->id, $egg->father_bird_id);
        $this->assertSame($female->id, $egg->mother_bird_id);
    }

    public function test_egg_dates_recalculate_and_missing_species_settings_are_rejected(): void
    {
        $egg = Egg::factory()->create([
            'species' => 'Canary',
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-10',
        ]);

        $this->putJson(route('eggs.update', $egg), [
            'species' => 'Gouldian Finch',
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-12',
            'status' => 'Incubating',
            'notes' => '',
        ])->assertOk();

        $egg->refresh();
        $this->assertSame('2030-03-26', $egg->minimum_hatch_date->toDateString());
        $this->assertSame('2030-03-27', $egg->estimated_hatch_date->toDateString());
        $this->assertSame('2030-03-28', $egg->maximum_hatch_date->toDateString());
        $this->assertSame(14, $egg->minimum_incubation_days);
        $this->assertSame(16, $egg->maximum_incubation_days);

        $this->putJson(route('eggs.update', $egg), [
            'species' => 'Gouldian Finch',
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-12',
            'status' => 'Failed',
            'notes' => '',
        ])->assertOk();
        $this->assertDatabaseHas('eggs', ['id' => $egg->id, 'status' => 'Failed']);

        IncubationSetting::query()->where('species', 'Canary')->delete();
        $response = $this->putJson(route('eggs.update', $egg), [
            'species' => 'Canary',
            'laying_date' => '2030-03-10',
            'incubation_start_date' => '2030-03-12',
            'status' => 'Incubating',
            'notes' => '',
        ]);
        $response->assertUnprocessable()->assertJsonValidationErrors('species');
        $this->assertStringContainsString('configure', $response->json('errors.species.0'));
    }

    public function test_hatched_egg_creates_a_bird_with_saved_details_and_prevents_duplicates(): void
    {
        $father = Bird::factory()->male()->create(['species' => 'Canary']);
        $mother = Bird::factory()->female()->create(['species' => 'Canary']);
        $otherFather = Bird::factory()->male()->create(['species' => 'Canary']);
        $otherMother = Bird::factory()->female()->create(['species' => 'Canary']);
        $hatchDate = '2030-03-17';
        $egg = Egg::factory()->create([
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
            'species' => 'Canary',
            'status' => 'Hatched',
            'hatched_at' => $hatchDate,
        ]);

        $this->get(route('birds.create', ['egg_id' => $egg->id]))
            ->assertOk()
            ->assertSee('name="egg_id"', false)
            ->assertSee('value="'.$father->id.'"', false)
            ->assertSee('value="'.$mother->id.'"', false)
            ->assertSee('value="'.$hatchDate.'"', false)
            ->assertSee('readonly', false);

        $payload = [
            'egg_id' => $egg->id,
            'name' => 'Egg chick',
            'ring_number' => 'EGG-CHICK-001',
            'species' => 'Gouldian Finch',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
            'father_bird_id' => $otherFather->id,
            'mother_bird_id' => $otherMother->id,
            'date_of_birth' => '2020-01-01',
        ];

        $response = $this->post(route('birds.store'), $payload);
        $bird = Bird::where('ring_number', 'EGG-CHICK-001')->firstOrFail();

        $response->assertRedirect(route('birds.show', $bird))
            ->assertSessionHas('success', 'Bird added to your collection.');
        $this->assertSame('Canary', $bird->species);
        $this->assertSame($father->id, $bird->father_bird_id);
        $this->assertSame($mother->id, $bird->mother_bird_id);
        $this->assertSame($hatchDate, $bird->date_of_birth->toDateString());
        $this->assertSame($bird->id, $egg->fresh()->hatched_bird_id);
        $this->assertSame('Hatched', $egg->fresh()->status);
        $this->assertSame($hatchDate, $egg->fresh()->hatched_at->toDateString());

        $this->postJson(route('birds.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('egg_id');
        $this->assertDatabaseCount('birds', 5);
    }

    public function test_marking_an_egg_hatched_records_today_or_the_entered_actual_date(): void
    {
        $defaultDateEgg = Egg::factory()->create();
        $enteredDateEgg = Egg::factory()->create();

        $this->get(route('eggs.edit', $enteredDateEgg))
            ->assertOk()
            ->assertSee('Actual hatching date')
            ->assertSee('name="hatched_at"', false);

        $this->putJson(route('eggs.update', $defaultDateEgg), [
            'species' => 'Canary',
            'laying_date' => $defaultDateEgg->laying_date->toDateString(),
            'incubation_start_date' => $defaultDateEgg->incubation_start_date->toDateString(),
            'status' => 'Hatched',
            'hatched_at' => '',
            'notes' => '',
        ])->assertOk();

        $this->putJson(route('eggs.update', $enteredDateEgg), [
            'species' => 'Canary',
            'laying_date' => $enteredDateEgg->laying_date->toDateString(),
            'incubation_start_date' => $enteredDateEgg->incubation_start_date->toDateString(),
            'status' => 'Hatched',
            'hatched_at' => '2030-03-17',
            'notes' => '',
        ])->assertOk();

        $this->assertSame(today()->toDateString(), $defaultDateEgg->fresh()->hatched_at->toDateString());
        $this->assertSame('2030-03-17', $enteredDateEgg->fresh()->hatched_at->toDateString());
    }

    public function test_hatched_egg_without_actual_hatch_date_cannot_create_a_bird(): void
    {
        $egg = Egg::factory()->create(['status' => 'Hatched']);

        $this->postJson(route('birds.store'), [
            'egg_id' => $egg->id,
            'name' => 'Egg chick',
            'ring_number' => 'EGG-CHICK-NO-DATE',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
            'father_bird_id' => $egg->father_bird_id,
            'mother_bird_id' => $egg->mother_bird_id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['egg_id' => 'Record the actual hatching date on the egg before creating its bird.']);

        $this->assertDatabaseCount('birds', 2);
        $this->assertNull($egg->fresh()->hatched_bird_id);
    }

    public function test_correcting_a_linked_eggs_hatch_date_updates_the_birds_birth_date(): void
    {
        $bird = Bird::factory()->create(['date_of_birth' => '2030-03-17']);
        $egg = Egg::factory()->create([
            'status' => 'Hatched',
            'hatched_at' => '2030-03-17',
            'hatched_bird_id' => $bird->id,
        ]);

        $this->putJson(route('eggs.update', $egg), [
            'species' => $egg->species,
            'laying_date' => $egg->laying_date->toDateString(),
            'incubation_start_date' => $egg->incubation_start_date->toDateString(),
            'status' => 'Hatched',
            'hatched_at' => '2030-03-18',
            'notes' => '',
        ])->assertOk();

        $this->assertSame('2030-03-18', $egg->fresh()->hatched_at->toDateString());
        $this->assertSame('2030-03-18', $bird->fresh()->date_of_birth->toDateString());
    }

    public function test_create_bird_actions_only_appear_for_unlinked_hatched_eggs(): void
    {
        $createdBird = Bird::factory()->create(['name' => 'Hatched chick']);
        $hatchedEgg = Egg::factory()->create(['status' => 'Hatched', 'hatched_at' => '2030-03-17']);
        $linkedEgg = Egg::factory()->create([
            'status' => 'Hatched',
            'hatched_bird_id' => $createdBird->id,
        ]);
        $otherStatusEggs = collect(['Incubating', 'Infertile', 'Failed', 'Removed'])
            ->map(fn (string $status): Egg => Egg::factory()->create(['status' => $status]));

        $eggManagementResponse = $this->get(route('eggs.index'))
            ->assertOk()
            ->assertSee('Create Bird')
            ->assertSee(route('birds.create', ['egg_id' => $hatchedEgg->id]), false)
            ->assertSee('Bird Created')
            ->assertSee(route('birds.show', $createdBird), false);
        $eggManagementHtml = $eggManagementResponse->getContent();

        $this->get(route('eggs.show', $hatchedEgg))
            ->assertOk()
            ->assertSee('Create Bird')
            ->assertSee(route('birds.create', ['egg_id' => $hatchedEgg->id]), false);
        $this->get(route('eggs.details', $hatchedEgg))
            ->assertOk()
            ->assertSee('Create Bird');
        $this->get(route('eggs.show', $linkedEgg))
            ->assertOk()
            ->assertSee('Bird Created')
            ->assertSee(route('birds.show', $createdBird), false);

        foreach ($otherStatusEggs as $egg) {
            $this->get(route('eggs.show', $egg))
                ->assertOk()
                ->assertSee('Create Bird becomes available after this egg is marked Hatched.')
                ->assertDontSee(route('birds.create', ['egg_id' => $egg->id]), false);
            $this->assertStringNotContainsString(route('birds.create', ['egg_id' => $egg->id]), $eggManagementHtml);
        }
    }

    public function test_egg_rows_delete_eggs_with_a_livewire_request_without_page_navigation(): void
    {
        $egg = Egg::factory()->create();

        $this->get(route('eggs.index'))
            ->assertOk()
            ->assertSee('<table', false)
            ->assertSee('<thead data-egg-header', false)
            ->assertSee('<tbody data-egg-rows', false)
            ->assertSee('<tr id="egg-row-'.$egg->id.'"', false)
            ->assertSee('wire:click="deleteEgg('.$egg->id.')"', false)
            ->assertSee('data-swal-confirm="Delete this egg?"', false)
            ->assertDontSee('method="POST" action="'.route('eggs.destroy', $egg).'"', false);

        Livewire::test(EggsIndex::class)
            ->call('deleteEgg', $egg->id)
            ->assertDontSee($egg->egg_number)
            ->assertSee(__('No eggs registered yet'));

        $this->assertDatabaseMissing('eggs', ['id' => $egg->id]);
    }

    public function test_egg_deletion_cannot_remove_another_users_egg(): void
    {
        $egg = Egg::factory()->create();
        $otherUser = User::factory()->create();

        Livewire::actingAs($otherUser)
            ->test(EggsIndex::class)
            ->call('deleteEgg', $egg->id)
            ->assertNotFound();

        $this->assertDatabaseHas('eggs', ['id' => $egg->id]);
    }

    public function test_egg_deletion_returns_json_for_json_requests(): void
    {
        $egg = Egg::factory()->create();

        $this->deleteJson(route('eggs.destroy', $egg))
            ->assertOk()
            ->assertJsonPath('message', __('Egg removed.'));

        $this->assertDatabaseMissing('eggs', ['id' => $egg->id]);
    }

    public function test_calendar_shows_hatching_ranges_and_status_colors(): void
    {
        $approachingEgg = Egg::factory()->create([
            'status' => 'Incubating',
            'estimated_hatch_date' => today()->addDays(2),
            'minimum_hatch_date' => today()->addDay(),
            'maximum_hatch_date' => today()->addDays(4),
        ]);
        $hatchedEgg = Egg::factory()->create(['status' => 'Hatched']);
        $failedEgg = Egg::factory()->create(['status' => 'Failed']);
        $infertileEgg = Egg::factory()->create(['status' => 'Infertile']);
        $removedEgg = Egg::factory()->create(['status' => 'Removed']);
        $incubatingEgg = Egg::factory()->create([
            'status' => 'Incubating',
            'estimated_hatch_date' => today()->addDays(20),
        ]);

        $events = collect($this->getJson(route('calendar.events'))->json())->keyBy('id');

        $this->assertSame('#f59e0b', $events['egg-'.$approachingEgg->id]['backgroundColor']);
        $this->assertSame('#16a34a', $events['egg-'.$hatchedEgg->id]['backgroundColor']);
        $this->assertSame('#dc2626', $events['egg-'.$failedEgg->id]['backgroundColor']);
        $this->assertSame('#7c3aed', $events['egg-'.$infertileEgg->id]['backgroundColor']);
        $this->assertSame('#64748b', $events['egg-'.$removedEgg->id]['backgroundColor']);
        $this->assertSame('#2563eb', $events['egg-'.$incubatingEgg->id]['backgroundColor']);
        $this->assertSame($approachingEgg->minimum_hatch_date->toDateString(), $events['egg-'.$approachingEgg->id]['extendedProps']['earliestHatchDate']);
        $this->assertSame($approachingEgg->maximum_hatch_date->toDateString(), $events['egg-'.$approachingEgg->id]['extendedProps']['latestHatchDate']);

        $this->get(route('dashboard'))->assertOk()->assertSee($approachingEgg->egg_number);
    }

    public function test_incubation_settings_can_be_added_and_updated(): void
    {
        $setting = IncubationSetting::where('species', 'Canary')->firstOrFail();
        $egg = Egg::factory()->create([
            'species' => 'Canary',
            'incubation_start_date' => '2030-04-01',
        ]);

        $response = $this->putJson(route('incubation-settings.update', $setting), [
            'minimum_days' => 15,
            'maximum_days' => 17,
        ])->assertOk();

        $response->assertJsonPath('setting.minimum_days', 15)
            ->assertJsonPath('setting.maximum_days', 17);
        $this->assertDatabaseHas('incubation_settings', [
            'species' => 'Canary',
            'minimum_days' => 15,
            'maximum_days' => 17,
            'user_id' => auth()->id(),
        ]);
        $this->assertDatabaseHas('incubation_settings', [
            'id' => $setting->id,
            'minimum_days' => 13,
            'maximum_days' => 14,
            'user_id' => null,
        ]);
        $egg->refresh();
        $this->assertSame('2030-04-16', $egg->minimum_hatch_date->toDateString());
        $this->assertSame('2030-04-17', $egg->estimated_hatch_date->toDateString());
        $this->assertSame('2030-04-18', $egg->maximum_hatch_date->toDateString());

        $this->postJson(route('incubation-settings.store'), [
            'species' => 'Custom Finch',
            'minimum_days' => 14,
            'maximum_days' => 18,
        ])->assertCreated();

        $this->assertDatabaseHas('incubation_settings', [
            'species' => 'Custom Finch',
            'minimum_days' => 14,
            'maximum_days' => 18,
        ]);
    }

    public function test_egg_management_filters_by_cage_species_and_status(): void
    {
        $cage = Cage::factory()->create();
        $bird = Bird::factory()->male()->create(['name' => 'Filter bird']);
        $this->assignBirdsToCage($cage, $bird);
        $matchingEgg = Egg::factory()->create([
            'cage_id' => $cage->id,
            'species' => 'Canary',
            'status' => 'Hatched',
            'egg_number' => 'EGG-FILTER-MATCH',
        ]);
        Egg::factory()->create([
            'species' => 'Gouldian Finch',
            'status' => 'Incubating',
            'egg_number' => 'EGG-FILTER-OTHER',
        ]);

        $this->get(route('eggs.index', [
            'cage_id' => $cage->id,
            'species' => 'Canary',
            'status' => 'Hatched',
        ]))->assertOk()
            ->assertSee($matchingEgg->egg_number)
            ->assertSee($bird->name)
            ->assertSee('wire:model.live.debounce.300ms="search"', false)
            ->assertSee('@focus="search = \'\'; open = true; $event.target.select()"', false)
            ->assertSee('x-cloak x-show="open"', false)
            ->assertSee('absolute inset-x-0 top-full z-30', false)
            ->assertDontSee('EGG-FILTER-OTHER');

        $this->get(route('eggs.index', ['search' => 'Canary']))
            ->assertOk()
            ->assertSee($matchingEgg->egg_number)
            ->assertDontSee('EGG-FILTER-OTHER')
            ->assertSee('wire:model.live.debounce.300ms="search"', false);
    }

    public function test_egg_list_filters_with_livewire_without_a_page_reload(): void
    {
        $cage = Cage::factory()->create();
        $otherCage = Cage::factory()->create();
        $canaryEgg = Egg::factory()->create([
            'cage_id' => $cage->id,
            'egg_number' => 'EGG-LIVEWIRE-CANARY',
            'species' => 'Canary',
        ]);
        $finchEgg = Egg::factory()->create([
            'cage_id' => $otherCage->id,
            'egg_number' => 'EGG-LIVEWIRE-FINCH',
            'species' => 'Gouldian Finch',
        ]);

        Livewire::test(EggsIndex::class)
            ->assertSee($canaryEgg->egg_number)
            ->assertSee($finchEgg->egg_number)
            ->assertSee('wire:model.live="species"', false)
            ->set('search', 'Canary')
            ->assertSee($canaryEgg->egg_number)
            ->assertDontSee($finchEgg->egg_number)
            ->set('search', '')
            ->set('cageId', (string) $cage->id)
            ->assertSee($canaryEgg->egg_number)
            ->assertDontSee($finchEgg->egg_number)
            ->set('cageId', '')
            ->set('species', 'Gouldian Finch')
            ->assertSee($finchEgg->egg_number)
            ->assertDontSee($canaryEgg->egg_number)
            ->call('clearFilters')
            ->assertSee($canaryEgg->egg_number)
            ->assertSee($finchEgg->egg_number);
    }

    public function test_egg_rows_are_ordered_by_laying_date_newest_first(): void
    {
        $oldestEgg = Egg::factory()->create([
            'egg_number' => 'EGG-ORDER-OLDEST',
            'laying_date' => '2030-03-10',
        ]);
        $newestEgg = Egg::factory()->create([
            'egg_number' => 'EGG-ORDER-NEWEST',
            'laying_date' => '2030-03-12',
        ]);
        $middleEgg = Egg::factory()->create([
            'egg_number' => 'EGG-ORDER-MIDDLE',
            'laying_date' => '2030-03-11',
        ]);

        $this->get(route('eggs.index'))
            ->assertOk()
            ->assertSeeTextInOrder([
                $newestEgg->egg_number,
                $middleEgg->egg_number,
                $oldestEgg->egg_number,
            ])
            ->assertSee('data-laying-date="2030-03-12"', false);
    }

    public function test_egg_rows_show_laying_date_and_cage_and_pair_egg_totals(): void
    {
        $cage = Cage::factory()->create();
        $otherCage = Cage::factory()->create();
        $father = Bird::factory()->male()->create();
        $mother = Bird::factory()->female()->create();
        $otherFather = Bird::factory()->male()->create();
        $otherMother = Bird::factory()->female()->create();

        $matchingEgg = Egg::factory()->create([
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
            'laying_date' => '2030-03-10',
        ]);
        Egg::factory()->create([
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
        ]);
        Egg::factory()->create([
            'cage_id' => $otherCage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
        ]);
        Egg::factory()->count(2)->create([
            'cage_id' => $cage->id,
            'father_bird_id' => $otherFather->id,
            'mother_bird_id' => $otherMother->id,
        ]);

        $this->get(route('eggs.index'))
            ->assertOk()
            ->assertSee($matchingEgg->egg_number)
            ->assertSee('Mar 10, 2030')
            ->assertSee('Cage eggs: 4')
            ->assertSee('Pair eggs: 3')
            ->assertSee('Pair eggs: 2');
    }

    public function test_breeding_pairs_url_redirects_to_cages(): void
    {
        $this->get('/breeding-pairs')
            ->assertStatus(301)
            ->assertRedirect(route('cages.index'));

        $this->get(route('eggs.index'))->assertOk()->assertDontSee('Breeding Pairs');
    }

    private function assignBirdsToCage(Cage $cage, Bird ...$birds): void
    {
        foreach ($birds as $bird) {
            $cage->birds()->attach($bird->id, ['assigned_at' => now()]);
        }
    }
}
