<?php

namespace Tests\Feature;

use App\Livewire\Activities\Index as ActivitiesIndex;
use App\Livewire\Birds\Index;
use App\Livewire\Cages\Index as CagesIndex;
use App\Livewire\Notes\Index as NotesIndex;
use App\Models\Activity;
use App\Models\Bird;
use App\Models\Cage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AuthenticatesAsUser;
use Tests\TestCase;

class BirdManagerWorkflowTest extends TestCase
{
    use AuthenticatesAsUser;
    use RefreshDatabase;

    public function test_bird_modal_rejects_a_mutation_that_does_not_belong_to_the_species(): void
    {
        $response = $this->postJson(route('birds.store'), [
            'name' => 'Pip',
            'ring_number' => 'R-001',
            'species' => 'Canary',
            'color_mutations' => 'Blue',
            'gender' => 'Unknown',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('color_mutations');
        $this->assertDatabaseCount('birds', 0);
    }

    public function test_livewire_bird_form_requires_name_or_ring_number_and_refreshes_with_name_only(): void
    {
        Livewire::test(Index::class)
            ->set('species', 'Canary')
            ->set('colorMutation', 'Normal')
            ->set('gender', 'Unknown')
            ->call('saveBird')
            ->assertHasErrors(['name', 'ringNumber']);

        Livewire::test(Index::class)
            ->set('name', 'Sunny')
            ->set('species', 'Canary')
            ->set('colorMutation', 'Normal')
            ->set('gender', 'Unknown')
            ->call('saveBird')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('birds', [
            'name' => 'Sunny',
            'ring_number' => null,
        ]);
    }

    public function test_bird_table_offers_a_confirmed_delete_action_that_removes_an_unlinked_bird(): void
    {
        $bird = Bird::factory()->create(['name' => 'Delete candidate']);

        Livewire::test(Index::class)
            ->assertSee(route('birds.destroy', $bird), false)
            ->assertSee('data-swal-confirm="Delete this bird?"', false)
            ->assertSee('Delete this bird?', false)
            ->assertSee('name="_method" value="DELETE"', false);

        $response = $this->delete(route('birds.destroy', $bird));

        $response->assertRedirect(route('birds.index'));
        $this->assertDatabaseMissing('birds', ['id' => $bird->id]);
    }

    public function test_bird_with_offspring_cannot_be_deleted_from_the_table(): void
    {
        $parent = Bird::factory()->male()->create();
        $offspring = Bird::factory()->create(['father_bird_id' => $parent->id]);

        $response = $this->from(route('birds.index'))->delete(route('birds.destroy', $parent));

        $response->assertRedirect(route('birds.index'));
        $response->assertSessionHasErrors([
            'bird' => 'This bird is part of breeding history and cannot be deleted.',
        ]);
        $this->assertDatabaseHas('birds', ['id' => $parent->id]);
        $this->assertDatabaseHas('birds', ['id' => $offspring->id]);
    }

    public function test_bird_modal_parent_picklists_are_searchable_overlays(): void
    {
        Livewire::test(Index::class)
            ->call('openCreateModal')
            ->assertSee('Search male birds...', false)
            ->assertSee('Search female birds...', false)
            ->assertSee('@focus="search = \'\'; open = true; $event.target.select()"', false)
            ->assertSee('x-cloak x-show="open"', false)
            ->assertSee('absolute inset-x-0 top-full z-30', false);
    }

    public function test_bird_edit_modal_parent_picklists_are_searchable_overlays(): void
    {
        $father = Bird::factory()->male()->create(['name' => 'Current father']);
        $mother = Bird::factory()->female()->create(['name' => 'Current mother']);
        $bird = Bird::factory()->create([
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
        ]);

        $this->get(route('birds.edit', [$bird, 'modal' => 1]))
            ->assertOk()
            ->assertSee($father->name)
            ->assertSee($mother->name)
            ->assertSee('value="'.$father->name.'"', false)
            ->assertSee('value="'.$mother->name.'"', false)
            ->assertSee('@focus="search = \'\'; open = true; $event.target.select()"', false)
            ->assertSee('x-cloak x-show="open"', false)
            ->assertSee('absolute inset-x-0 top-full z-30', false);
    }

    public function test_cage_can_assign_multiple_unassigned_birds_and_keeps_removed_history(): void
    {
        $birds = collect(['R-001', 'R-002'])->map(fn (string $ring) => Bird::create([
            'name' => $ring,
            'ring_number' => $ring,
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]));

        $this->postJson(route('cages.store'), [
            'name' => 'C-01',
            'bird_ids' => $birds->pluck('id')->all(),
        ])->assertOk();

        $cage = Cage::where('name', 'C-01')->firstOrFail();
        $this->assertCount(2, $cage->fresh()->currentBirds);

        $this->putJson(route('cages.update', $cage), [
            'name' => $cage->name,
            'bird_ids' => [$birds->first()->id],
        ])->assertOk();

        $this->assertDatabaseHas('cage_bird', [
            'cage_id' => $cage->id,
            'bird_id' => $birds->last()->id,
        ]);
        $this->assertNotNull($cage->fresh()->birds()->where('birds.id', $birds->last()->id)->first()->pivot->removed_at);
        $this->assertCount(1, $cage->fresh()->currentBirds);
    }

    public function test_new_cages_are_numbered_sequentially_from_one(): void
    {
        $this->get(route('cages.create'))
            ->assertOk()
            ->assertSee('value="C-01"', false)
            ->assertSee('readonly', false);

        $this->postJson(route('cages.store'), ['bird_ids' => []])
            ->assertOk()
            ->assertJsonPath('cage.name', 'C-01');
        $this->postJson(route('cages.store'), [
            'name' => 'Manually entered number',
            'bird_ids' => [],
        ])->assertOk()->assertJsonPath('cage.name', 'C-02');

        $this->assertDatabaseHas('cages', ['name' => 'C-01']);
        $this->assertDatabaseHas('cages', ['name' => 'C-02']);
    }

    public function test_cage_model_defaults_to_the_next_number_when_name_is_omitted(): void
    {
        Cage::create(['name' => 'C-12', 'capacity' => 10]);

        $cage = Cage::create(['capacity' => 10]);

        $this->assertSame('C-13', $cage->name);
        $this->assertModelExists($cage);
    }

    public function test_cage_cards_compact_bird_previews_on_phones_and_keep_the_details_modal(): void
    {
        $cage = Cage::create([
            'name' => 'Display cage',
            'type' => 'Flight cage',
            'location' => 'Window',
            'capacity' => 6,
        ]);
        $birds = collect([
            Bird::factory()->create(['name' => 'Sunny', 'ring_number' => 'R-150', 'species' => 'Canary']),
            Bird::factory()->create(['name' => 'Robin', 'species' => 'Canary']),
            Bird::factory()->create(['name' => 'Pip', 'species' => 'Canary']),
            Bird::factory()->create(['name' => 'Wren', 'species' => 'Canary']),
        ]);
        foreach ($birds as $bird) {
            $cage->birds()->attach($bird->id, ['assigned_at' => now()]);
        }

        Livewire::test(CagesIndex::class)
            ->assertSee('Display cage')
            ->assertSee('Flight cage')
            ->assertSee('Sunny')
            ->assertSee('R-150')
            ->assertSee('hidden sm:flex', false)
            ->assertSee('4')
            ->assertSee('assigned')
            ->assertSee('+1 more birds')
            ->assertDontSee('Wren')
            ->assertSee('View details')
            ->assertSee(route('cages.show', [$cage, 'modal' => 1]), false);
    }

    public function test_cage_list_filters_by_a_current_bird_count_range_starting_at_zero(): void
    {
        $emptyCage = Cage::create(['name' => 'Empty cage', 'capacity' => 10]);
        $singleBirdCage = Cage::create(['name' => 'Single bird cage', 'capacity' => 10]);
        $doubleBirdCage = Cage::create(['name' => 'Double bird cage', 'capacity' => 10]);
        $tripleBirdCage = Cage::create(['name' => 'Triple bird cage', 'capacity' => 10]);
        $birds = Bird::factory()->count(7)->create(['species' => 'Canary']);

        $emptyCage->birds()->attach($birds[0]->id, [
            'assigned_at' => now()->subDay(),
            'removed_at' => now(),
        ]);
        $singleBirdCage->birds()->attach($birds[1]->id, ['assigned_at' => now()]);
        $doubleBirdCage->birds()->attach($birds[2]->id, ['assigned_at' => now()]);
        $doubleBirdCage->birds()->attach($birds[3]->id, ['assigned_at' => now()]);
        $tripleBirdCage->birds()->attach($birds[4]->id, ['assigned_at' => now()]);
        $tripleBirdCage->birds()->attach($birds[5]->id, ['assigned_at' => now()]);
        $tripleBirdCage->birds()->attach($birds[6]->id, ['assigned_at' => now()]);

        Livewire::test(CagesIndex::class)
            ->assertSee('Number of birds')
            ->set('maxBirdCount', '2')
            ->assertSee('Empty cage')
            ->assertSee('Single bird cage')
            ->assertSee('Double bird cage')
            ->assertDontSee('Triple bird cage')
            ->set('maxBirdCount', '0')
            ->assertSee('Empty cage')
            ->assertDontSee('Double bird cage')
            ->assertDontSee('Single bird cage');
    }

    public function test_cage_list_filters_by_bird_type_and_combines_filters(): void
    {
        $canaryCage = Cage::create(['name' => 'Canary cage', 'capacity' => 10]);
        $mixedCage = Cage::create(['name' => 'Mixed cage', 'capacity' => 10]);
        $finchCage = Cage::create(['name' => 'Finch cage', 'capacity' => 10]);
        $canaryBirds = Bird::factory()->count(2)->create(['species' => 'Canary']);
        $finchBirds = Bird::factory()->count(2)->create(['species' => 'Gouldian Finch']);

        $canaryCage->birds()->attach($canaryBirds[0]->id, ['assigned_at' => now()]);
        $mixedCage->birds()->attach($canaryBirds[1]->id, ['assigned_at' => now()]);
        $mixedCage->birds()->attach($finchBirds[0]->id, ['assigned_at' => now()]);
        $finchCage->birds()->attach($finchBirds[1]->id, ['assigned_at' => now()]);

        Livewire::test(CagesIndex::class)
            ->assertSee('Bird type')
            ->set('birdType', 'Gouldian Finch')
            ->assertSee('Mixed cage')
            ->assertSee('Finch cage')
            ->assertDontSee('Canary cage')
            ->set('maxBirdCount', '1')
            ->assertSee('Finch cage')
            ->assertDontSee('Mixed cage')
            ->call('clearFilters')
            ->assertSet('birdType', '')
            ->assertSet('maxBirdCount', '')
            ->assertSee('Canary cage')
            ->assertSee('Mixed cage')
            ->assertSee('Finch cage');
    }

    public function test_livewire_cage_activity_and_note_forms_store_records(): void
    {
        $bird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-100',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]);

        Livewire::test(CagesIndex::class)
            ->call('openCreateModal')
            ->assertSet('name', 'C-01')
            ->assertSee('readonly', false)
            ->set('selectedBirdIds', [$bird->id])
            ->call('saveCage')
            ->assertHasNoErrors();

        $cage = Cage::where('name', 'C-01')->firstOrFail();

        Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->set('title', 'Check Sunny')
            ->set('birdIds', [$bird->id])
            ->set('cageIds', [$cage->id])
            ->call('saveActivity')
            ->assertHasNoErrors();

        Livewire::test(NotesIndex::class)
            ->call('openCreateModal')
            ->set('title', 'Health observation')
            ->set('description', 'Sunny is active and eating normally.')
            ->set('birdId', $bird->id)
            ->call('saveNote')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('activities', [
            'title' => 'Check Sunny',
            'bird_id' => $bird->id,
            'ends_at' => null,
        ]);
        $activity = Activity::where('title', 'Check Sunny')->firstOrFail();
        $this->assertDatabaseHas('activity_bird', [
            'activity_id' => $activity->id,
            'bird_id' => $bird->id,
        ]);
        $this->assertDatabaseHas('activity_cage', [
            'activity_id' => $activity->id,
            'cage_id' => $cage->id,
        ]);
        $this->assertDatabaseHas('notes', ['title' => 'Health observation', 'bird_id' => $bird->id]);
    }

    public function test_livewire_activity_form_saves_and_reloads_a_date_range(): void
    {
        Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->assertSee('wire:model="startsAt"', false)
            ->assertSee('wire:model="endsAt"', false)
            ->set('title', 'Multi-day check')
            ->set('startsAt', '2030-03-10T09:00')
            ->set('endsAt', '2030-03-12T23:59')
            ->call('saveActivity')
            ->assertHasNoErrors();

        $activity = Activity::where('title', 'Multi-day check')->firstOrFail();
        $this->assertSame('2030-03-10 09:00:00', $activity->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2030-03-12 23:59:00', $activity->ends_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseCount('activity_day_statuses', 3);

        Livewire::test(ActivitiesIndex::class)
            ->call('openEditModal', $activity->id)
            ->assertSet('startsAt', '2030-03-10T09:00')
            ->assertSet('endsAt', '2030-03-12T23:59');
    }

    public function test_livewire_activity_form_saves_multiple_birds_and_cages_and_reloads_them_for_editing(): void
    {
        $birds = collect(['R-210', 'R-211'])->map(fn (string $ring) => Bird::create([
            'name' => $ring,
            'ring_number' => $ring,
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]));
        $cages = collect(['C-210', 'C-211'])->map(fn (string $name) => Cage::create([
            'name' => $name,
            'capacity' => 10,
        ]));

        $component = Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->assertSee('wire:model.live="birdIds"', false)
            ->assertSee('wire:model.live="cageIds"', false)
            ->set('title', 'Multi-bird care')
            ->set('birdIds', $birds->pluck('id')->all())
            ->set('cageIds', $cages->pluck('id')->all())
            ->call('saveActivity')
            ->assertHasNoErrors();

        $activity = Activity::where('title', 'Multi-bird care')->firstOrFail();
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'bird_id' => $birds->first()->id,
            'cage_id' => $cages->first()->id,
        ]);
        foreach ($birds as $bird) {
            $this->assertDatabaseHas('activity_bird', [
                'activity_id' => $activity->id,
                'bird_id' => $bird->id,
            ]);
        }
        foreach ($cages as $cage) {
            $this->assertDatabaseHas('activity_cage', [
                'activity_id' => $activity->id,
                'cage_id' => $cage->id,
            ]);
        }

        $component->call('openEditModal', $activity->id)
            ->assertSet('birdIds', $birds->pluck('id')->all())
            ->assertSet('cageIds', $cages->pluck('id')->all())
            ->set('birdIds', [$birds->last()->id])
            ->set('cageIds', [$cages->last()->id])
            ->call('saveActivity')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('activity_bird', [
            'activity_id' => $activity->id,
            'bird_id' => $birds->first()->id,
        ]);
        $this->assertDatabaseMissing('activity_cage', [
            'activity_id' => $activity->id,
            'cage_id' => $cages->first()->id,
        ]);
        $this->assertDatabaseHas('activity_bird', [
            'activity_id' => $activity->id,
            'bird_id' => $birds->last()->id,
        ]);
        $this->assertDatabaseHas('activity_cage', [
            'activity_id' => $activity->id,
            'cage_id' => $cages->last()->id,
        ]);
    }

    public function test_livewire_activity_form_rejects_unknown_bird_and_cage_ids(): void
    {
        Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->set('title', 'Invalid related records')
            ->set('birdIds', [999999])
            ->set('cageIds', [999999])
            ->call('saveActivity')
            ->assertHasErrors(['birdIds.0', 'cageIds.0']);

        $this->assertDatabaseMissing('activities', ['title' => 'Invalid related records']);
    }

    public function test_livewire_activity_form_rejects_an_end_before_start(): void
    {
        Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->set('title', 'Invalid date range')
            ->set('startsAt', '2030-03-12T09:00')
            ->set('endsAt', '2030-03-11T23:59')
            ->call('saveActivity')
            ->assertHasErrors('endsAt');

        $this->assertDatabaseMissing('activities', ['title' => 'Invalid date range']);
    }

    public function test_livewire_activity_form_creates_weekly_occurrences_for_selected_days(): void
    {
        Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->assertSee('wire:model.live="recurrenceType"', false)
            ->set('title', 'Weekly care')
            ->set('startsAt', '2030-03-11T09:00')
            ->set('endsAt', '2030-03-11T10:00')
            ->set('recurrenceType', 'weekly')
            ->set('weekdays', [1, 3])
            ->set('endsOn', '2030-03-20')
            ->call('saveActivity')
            ->assertHasNoErrors();

        $activity = Activity::where('title', 'Weekly care')->firstOrFail();

        $this->assertSame('weekly', $activity->recurrence_type);
        $this->assertSame([1, 3], $activity->weekdays);
        $this->assertSame('2030-03-20', $activity->ends_on->toDateString());
        $this->assertDatabaseCount('activity_day_statuses', 4);
    }

    public function test_weekly_activity_events_show_only_selected_dates_and_track_each_occurrence_status(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Weekly care',
            'starts_at' => '2030-03-11 09:00:00',
            'ends_at' => '2030-03-11 10:00:00',
            'recurrence_type' => 'weekly',
            'weekdays' => [1, 3],
            'ends_on' => '2030-03-20',
        ])->assertOk();

        $activity = Activity::where('title', 'Weekly care')->firstOrFail();
        $this->postJson(route('activities.complete', $activity), [
            'activity_date' => '2030-03-13',
        ])->assertOk();

        $events = $this->getJson(route('calendar.events', [
            'start' => '2030-03-11',
            'end' => '2030-03-21',
        ]))->assertOk()->json();

        $this->assertSame([
            '2030-03-11',
            '2030-03-13',
            '2030-03-18',
            '2030-03-20',
        ], collect($events)->map(fn (array $event): string => substr($event['start'], 0, 10))->all());
        $this->assertSame('Completed', $events[1]['extendedProps']['status']);
        $this->assertSame('Pending', $events[0]['extendedProps']['status']);

        $rangeEvents = $this->getJson(route('calendar.events', [
            'start' => '2030-03-13',
            'end' => '2030-03-20',
        ]))->assertOk()->json();

        $this->assertSame([
            '2030-03-13',
            '2030-03-18',
        ], collect($rangeEvents)->map(fn (array $event): string => substr($event['start'], 0, 10))->all());
    }

    public function test_monthly_activity_repeats_on_the_start_day_or_month_end_when_needed(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Monthly care',
            'starts_at' => '2030-01-31 09:00:00',
            'recurrence_type' => 'monthly',
            'ends_on' => '2030-03-31',
        ])->assertOk();

        $events = $this->getJson(route('calendar.events', [
            'start' => '2030-01-01',
            'end' => '2030-04-01',
        ]))->assertOk()->json();

        $this->assertSame([
            '2030-01-31',
            '2030-02-28',
            '2030-03-31',
        ], collect($events)->map(fn (array $event): string => substr($event['start'], 0, 10))->all());
    }

    public function test_repeating_activity_requires_a_weekday_and_end_date(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Incomplete repeat',
            'starts_at' => '2030-03-11 09:00:00',
            'recurrence_type' => 'weekly',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['weekdays', 'ends_on']);

        Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->set('title', 'Incomplete livewire repeat')
            ->set('recurrenceType', 'weekly')
            ->call('saveActivity')
            ->assertHasErrors(['weekdays', 'endsOn']);

        $this->assertDatabaseMissing('activities', ['title' => 'Incomplete repeat']);
        $this->assertDatabaseMissing('activities', ['title' => 'Incomplete livewire repeat']);
    }

    public function test_weekly_activity_can_end_on_its_start_date(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'One-day weekly activity',
            'starts_at' => '2030-03-11 09:00:00',
            'recurrence_type' => 'weekly',
            'weekdays' => [1],
            'ends_on' => '2030-03-11',
        ])->assertOk();

        $activity = Activity::where('title', 'One-day weekly activity')->firstOrFail();

        $this->assertSame(
            ['2030-03-11'],
            $activity->dailyStatuses
                ->map(fn ($status): string => $status->activity_date->toDateString())
                ->all(),
        );
    }

    public function test_repeating_activities_cannot_span_multiple_days(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Multi-day repeat',
            'starts_at' => '2030-01-31 09:00:00',
            'ends_at' => '2030-02-01 09:00:00',
            'recurrence_type' => 'monthly',
            'ends_on' => '2030-03-31',
        ])->assertUnprocessable()->assertJsonValidationErrors('ends_at');

        Livewire::test(ActivitiesIndex::class)
            ->call('openCreateModal')
            ->set('title', 'Multi-day livewire repeat')
            ->set('startsAt', '2030-01-31T09:00')
            ->set('endsAt', '2030-02-01T09:00')
            ->set('recurrenceType', 'monthly')
            ->set('endsOn', '2030-03-31')
            ->call('saveActivity')
            ->assertHasErrors('endsAt');

        $this->assertDatabaseMissing('activities', ['title' => 'Multi-day repeat']);
        $this->assertDatabaseMissing('activities', ['title' => 'Multi-day livewire repeat']);
    }

    public function test_weekly_activity_requires_a_selected_weekday_before_its_end_date(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'No scheduled weekday',
            'starts_at' => '2030-03-11 09:00:00',
            'recurrence_type' => 'weekly',
            'weekdays' => [3],
            'ends_on' => '2030-03-11',
        ])->assertUnprocessable()->assertJsonValidationErrors('weekdays');

        $this->assertDatabaseMissing('activities', ['title' => 'No scheduled weekday']);
    }

    public function test_activity_can_link_multiple_birds_and_cages(): void
    {
        $birds = collect(['R-201', 'R-202'])->map(fn (string $ring) => Bird::create([
            'name' => $ring,
            'ring_number' => $ring,
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]));
        $cages = collect(['C-201', 'C-202'])->map(fn (string $name) => Cage::create([
            'name' => $name,
            'capacity' => 100,
        ]));

        $this->postJson(route('activities.store'), [
            'title' => 'Multi-bird check',
            'starts_at' => now()->addDay()->toDateTimeString(),
            'bird_ids' => $birds->pluck('id')->all(),
            'cage_ids' => $cages->pluck('id')->all(),
        ])->assertOk();

        $activity = Activity::where('title', 'Multi-bird check')->firstOrFail();
        $this->assertCount(2, $activity->birds);
        $this->assertCount(2, $activity->cages);
    }

    public function test_activity_can_be_scheduled_for_a_date_range(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Extended care',
            'starts_at' => '2030-03-10 09:00:00',
            'ends_at' => '2030-03-12 23:59:00',
        ])->assertOk();

        $this->assertDatabaseHas('activities', [
            'title' => 'Extended care',
            'starts_at' => '2030-03-10 09:00:00',
            'ends_at' => '2030-03-12 23:59:00',
        ]);
    }

    public function test_multi_day_activity_days_have_independent_status_and_calendar_colors(): void
    {
        $this->travelTo('2030-03-12 12:00:00');
        $this->get(route('calendar'))->assertOk()->assertSee('Overdue activity');
        $this->postJson(route('activities.store'), [
            'title' => 'Three day care',
            'starts_at' => '2030-03-10 09:00:00',
            'ends_at' => '2030-03-12 23:59:00',
        ])->assertOk();

        $activity = Activity::where('title', 'Three day care')->firstOrFail();
        $this->assertDatabaseCount('activity_day_statuses', 3);

        $this->get(route('activities.details', [
            $activity,
            'activity_date' => '2030-03-10',
        ]))->assertOk()->assertSee('Complete this day');
        $this->postJson(route('activities.complete', $activity))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('activity_date');
        $this->postJson(route('activities.complete', $activity), ['activity_date' => '2030-03-10'])
            ->assertOk();

        $this->assertDatabaseHas('activity_day_statuses', [
            'activity_id' => $activity->id,
            'activity_date' => '2030-03-10 00:00:00',
            'status' => 'Completed',
        ]);
        $this->assertDatabaseHas('activity_day_statuses', [
            'activity_id' => $activity->id,
            'activity_date' => '2030-03-11 00:00:00',
            'status' => 'Pending',
        ]);
        $this->assertDatabaseHas('activities', ['id' => $activity->id, 'status' => 'Pending']);
        $this->get(route('activities.details', [
            $activity,
            'activity_date' => '2030-03-10',
        ]))->assertOk()
            ->assertSee('Mark day pending')
            ->assertSee('value="2030-03-10"', false);

        $events = collect($this->getJson(route('calendar.events', [
            'date_from' => '2030-03-10',
            'date_to' => '2030-03-12',
        ]))->assertOk()->json())->keyBy('extendedProps.activityDate');

        $this->assertCount(3, $events);
        $this->assertSame('#16a34a', $events['2030-03-10']['backgroundColor']);
        $this->assertSame('#dc2626', $events['2030-03-11']['backgroundColor']);
        $this->assertSame('#facc15', $events['2030-03-12']['backgroundColor']);

        $this->postJson(route('activities.complete', $activity), [
            'activity_date' => '2030-03-11',
        ])->assertOk();
        $this->postJson(route('activities.complete', $activity), [
            'activity_date' => '2030-03-12',
        ])->assertOk();
        $this->assertDatabaseHas('activities', ['id' => $activity->id, 'status' => 'Completed']);

        $this->postJson(route('activities.complete', $activity), [
            'activity_date' => '2030-03-10',
            'status' => 'Pending',
        ])->assertOk();
        $this->assertDatabaseHas('activities', ['id' => $activity->id, 'status' => 'Pending']);
    }

    public function test_extending_a_multi_day_activity_preserves_completed_dates(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Extended care',
            'starts_at' => '2030-03-10 09:00:00',
            'ends_at' => '2030-03-12 23:59:00',
        ])->assertOk();

        $activity = Activity::where('title', 'Extended care')->firstOrFail();
        $this->postJson(route('activities.complete', $activity), [
            'activity_date' => '2030-03-10',
        ])->assertOk();

        $this->putJson(route('activities.update', $activity), [
            'title' => $activity->title,
            'starts_at' => '2030-03-10 09:00:00',
            'ends_at' => '2030-03-13 23:59:00',
        ])->assertOk();

        $this->assertDatabaseCount('activity_day_statuses', 4);
        $this->assertDatabaseHas('activity_day_statuses', [
            'activity_id' => $activity->id,
            'activity_date' => '2030-03-10 00:00:00',
            'status' => 'Completed',
        ]);
        $this->assertDatabaseHas('activity_day_statuses', [
            'activity_id' => $activity->id,
            'activity_date' => '2030-03-13 00:00:00',
            'status' => 'Pending',
        ]);
    }

    public function test_activity_modal_prefills_the_selected_date_range(): void
    {
        $this->get(route('activities.create', [
            'modal' => 1,
            'starts_at' => '2030-03-10T09:00',
            'ends_at' => '2030-03-12T23:59',
        ]))->assertOk()
            ->assertSee('value="2030-03-10T09:00"', false)
            ->assertSee('value="2030-03-12T23:59"', false);
    }

    public function test_activity_create_prefills_and_persists_a_context_bird(): void
    {
        $bird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-400',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]);

        $this->get(route('activities.create', ['modal' => 1, 'bird_id' => $bird->id]))
            ->assertOk()
            ->assertSee('x-data="recordPicker(JSON.parse(\'['.$bird->id.']\'), true, null, \'\')"', false);

        $this->postJson(route('activities.store'), [
            'title' => 'Inspect Sunny',
            'starts_at' => '2030-04-01 09:00:00',
            'bird_id' => $bird->id,
        ])->assertOk();

        $activity = Activity::where('title', 'Inspect Sunny')->firstOrFail();
        $this->assertDatabaseHas('activity_bird', [
            'activity_id' => $activity->id,
            'bird_id' => $bird->id,
        ]);
    }

    public function test_activity_cage_search_shows_current_birds_in_create_and_edit_modals(): void
    {
        $cage = Cage::create(['name' => 'C-300', 'capacity' => 10]);
        $currentBird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-300',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]);
        $removedBird = Bird::create([
            'name' => 'Former resident',
            'ring_number' => 'R-301',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]);
        $cage->birds()->attach($currentBird->id, ['assigned_at' => now()]);
        $cage->birds()->attach($removedBird->id, [
            'assigned_at' => now()->subDay(),
            'removed_at' => now(),
        ]);
        $activity = Activity::create([
            'title' => 'Check cage',
            'starts_at' => now()->addDay(),
            'type' => 'Other',
            'status' => 'Pending',
        ]);

        foreach ([
            route('activities.create', ['modal' => 1]),
            route('activities.edit', [$activity, 'modal' => 1]),
        ] as $url) {
            $response = $this->get($url)->assertOk();
            preg_match_all('/data-search="([^"]*)"/', $response->getContent(), $matches);
            $cageSearch = collect($matches[1])->first(fn ($search) => str_starts_with($search, 'c-300 '));

            $this->assertNotNull($cageSearch);
            $this->assertStringContainsString('sunny #r-300', $cageSearch);
            $this->assertStringNotContainsString('former resident', $cageSearch);
        }
    }

    public function test_activity_rejects_an_end_date_before_its_start_date(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Invalid date range',
            'starts_at' => '2030-03-12 09:00:00',
            'ends_at' => '2030-03-11 23:59:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('ends_at');

        $this->assertDatabaseMissing('activities', ['title' => 'Invalid date range']);
    }

    public function test_cages_reject_more_than_ten_birds(): void
    {
        $birds = collect(range(1, 11))->map(fn (int $number) => Bird::create([
            'name' => "Bird {$number}",
            'ring_number' => "R-{$number}",
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]));

        $this->postJson(route('cages.store'), [
            'name' => 'Too full',
            'bird_ids' => $birds->pluck('id')->all(),
        ])->assertUnprocessable()->assertJsonValidationErrors('bird_ids');

        $this->assertDatabaseMissing('cages', ['name' => 'Too full']);
    }

    public function test_calendar_colors_pending_completed_and_overdue_activities(): void
    {
        $this->postJson(route('activities.store'), [
            'title' => 'Future pending',
            'starts_at' => now()->addDay()->toDateTimeString(),
        ])->assertOk();
        $this->postJson(route('activities.store'), [
            'title' => 'Completed care',
            'starts_at' => now()->subDay()->toDateTimeString(),
        ])->assertOk();
        $completed = Activity::where('title', 'Completed care')->firstOrFail();
        $completed->update(['status' => 'Completed']);
        $this->postJson(route('activities.store'), [
            'title' => 'Overdue care',
            'starts_at' => now()->subHour()->toDateTimeString(),
        ])->assertOk();

        $events = $this->getJson(route('calendar.events'))->json();
        $colors = collect($events)->pluck('backgroundColor', 'title');
        $this->assertSame('#facc15', $colors['Future pending']);
        $this->assertSame('#16a34a', $colors['Completed care']);
        $this->assertSame('#dc2626', $colors['Overdue care']);
    }
}
