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
use Tests\TestCase;

class BirdManagerWorkflowTest extends TestCase
{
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

    public function test_cage_cards_show_assigned_birds_and_keep_the_details_modal(): void
    {
        $cage = Cage::create([
            'name' => 'Display cage',
            'type' => 'Flight cage',
            'location' => 'Window',
            'capacity' => 6,
        ]);
        $bird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-150',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Female',
        ]);
        $cage->birds()->attach($bird->id, ['assigned_at' => now()]);

        Livewire::test(CagesIndex::class)
            ->assertSee('Display cage')
            ->assertSee('Flight cage')
            ->assertSee('Sunny')
            ->assertSee('R-150')
            ->assertSee('View details')
            ->assertSee(route('cages.show', [$cage, 'modal' => 1]), false);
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
            ->set('name', 'C-100')
            ->set('selectedBirdIds', [$bird->id])
            ->call('saveCage')
            ->assertHasNoErrors();

        $cage = Cage::where('name', 'C-100')->firstOrFail();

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
