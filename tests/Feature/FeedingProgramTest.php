<?php

namespace Tests\Feature;

use App\Livewire\FeedingPrograms\Index;
use App\Models\Bird;
use App\Models\Cage;
use App\Models\FeedingOccurrence;
use App\Models\FeedingProgram;
use App\Models\Food;
use App\Models\User;
use App\Services\FeedingOccurrenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Concerns\AuthenticatesAsUser;
use Tests\TestCase;

class FeedingProgramTest extends TestCase
{
    use AuthenticatesAsUser;
    use RefreshDatabase;

    public function test_every_days_program_generates_expected_occurrences_without_duplicates(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $food = Food::create(['name' => 'Vitamins', 'category' => 'Vitamins']);
        $program = FeedingProgram::create([
            'name' => 'Vitamin cycle',
            'recurrence_type' => 'every_days',
            'interval_number' => 7,
            'starts_on' => '2026-11-09',
            'feeding_time' => 'morning',
        ]);
        $program->items()->create(['food_id' => $food->id, 'food_name' => $food->name, 'day_of_week' => 1, 'feeding_time' => 'morning']);

        $generator = app(FeedingOccurrenceGenerator::class);
        $this->assertSame(5, $generator->generate(Carbon::today()->toImmutable(), Carbon::today()->addDays(30)->toImmutable()));
        $this->assertSame(0, $generator->generate(Carbon::today()->toImmutable(), Carbon::today()->addDays(30)->toImmutable()));
        $this->assertSame(5, FeedingOccurrence::count());
    }

    public function test_scheduled_generation_creates_occurrences_for_each_users_programs(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $firstUser = auth()->user();
        $firstFood = Food::create(['name' => 'First user food', 'category' => 'Other']);
        $firstProgram = FeedingProgram::create([
            'name' => 'First user plan',
            'recurrence_type' => 'daily',
            'starts_on' => '2026-11-09',
        ]);
        $firstProgram->items()->create(['food_id' => $firstFood->id, 'food_name' => $firstFood->name]);

        $secondUser = User::factory()->create();
        $this->actingAs($secondUser);
        $secondFood = Food::create(['name' => 'Second user food', 'category' => 'Other']);
        $secondProgram = FeedingProgram::create([
            'name' => 'Second user plan',
            'recurrence_type' => 'daily',
            'starts_on' => '2026-11-09',
        ]);
        $secondProgram->items()->create(['food_id' => $secondFood->id, 'food_name' => $secondFood->name]);
        $this->actingAs($firstUser);

        $this->artisan('feeding:generate-occurrences', [
            '--from' => '2026-11-09',
            '--until' => '2026-11-09',
        ])->expectsOutput('Generated 2 feeding occurrence(s).')
            ->assertSuccessful();

        $this->assertDatabaseCount('feeding_occurrences', 2);
        $this->assertAuthenticatedAs($firstUser);
    }

    public function test_arabic_feeding_calendar_events_use_arabic_food_names(): void
    {
        $food = Food::create([
            'name' => 'Calendar Apple',
            'name_ar' => 'تفاح',
            'category' => 'Calendar Test Fruits',
        ]);
        $program = FeedingProgram::create([
            'name' => 'Daily fruit',
            'recurrence_type' => 'daily',
            'starts_on' => '2026-11-09',
        ]);
        $program->items()->create(['food_id' => $food->id, 'food_name' => $food->name]);

        app(FeedingOccurrenceGenerator::class)->generate(
            Carbon::parse('2026-11-09')->toImmutable(),
            Carbon::parse('2026-11-10')->toImmutable(),
        );

        $this->withSession(['locale' => 'ar'])
            ->get(route('feeding.events', ['start' => '2026-11-09', 'end' => '2026-11-10']))
            ->assertOk()
            ->assertJsonPath('0.title', 'التغذية: تفاح');
    }

    public function test_livewire_saves_program_targets_and_can_complete_an_occurrence(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $bird = Bird::create(['name' => 'Sunny', 'species' => 'Canary', 'color_mutations' => 'Normal', 'gender' => 'Unknown']);
        $cage = Cage::create(['name' => 'C-01', 'capacity' => 10]);
        $food = Food::create(['name' => 'Egg Food', 'category' => 'Egg Food']);

        Livewire::test(Index::class)
            ->set('programName', 'Morning care')
            ->set('recurrenceType', 'weekly')
            ->set('weekdays', [1])
            ->set('startsOn', '2026-11-09')
            ->set('selectedBirdIds', [$bird->id])
            ->set('selectedCageIds', [$cage->id])
            ->set('items', [[
                'food_id' => $food->id,
                'food_name' => 'Egg Food',
                'quantity' => '1 spoon',
                'instructions' => 'Serve fresh',
            ]])
            ->call('saveProgram')
            ->assertHasNoErrors();

        $program = FeedingProgram::where('name', 'Morning care')->firstOrFail();
        $this->assertTrue($program->birds->contains($bird));
        $this->assertTrue($program->cages->contains($cage));
        $occurrence = FeedingOccurrence::firstOrFail();

        Livewire::test(Index::class)->call('markCompleted', $occurrence->id);

        $this->assertDatabaseHas('feeding_occurrences', [
            'id' => $occurrence->id,
            'status' => 'completed',
        ]);
    }

    public function test_profile_program_modal_saves_for_its_bird_and_refreshes_the_profile(): void
    {
        $bird = Bird::create([
            'name' => 'Sunny',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]);
        $otherBird = Bird::create([
            'name' => 'Cloudy',
            'species' => 'Canary',
            'color_mutations' => 'Normal',
            'gender' => 'Unknown',
        ]);
        $food = Food::create(['name' => 'Seeds', 'category' => 'Normal Food']);

        Livewire::test(Index::class, ['contextBirdId' => $bird->id, 'modalOnly' => true])
            ->dispatch('open-profile-feeding-program-modal')
            ->assertSee('disabled', false)
            ->set('programName', 'Profile care')
            ->set('recurrenceType', 'daily')
            ->set('startsOn', today()->toDateString())
            ->set('selectedBirdIds', [$otherBird->id])
            ->set('items', [[
                'food_id' => $food->id,
                'food_name' => 'Seeds',
                'quantity' => '',
                'instructions' => '',
            ]])
            ->call('saveProgram')
            ->assertHasNoErrors()
            ->assertDispatched('bird-manager:changed');

        $program = FeedingProgram::where('name', 'Profile care')->firstOrFail();
        $this->assertTrue($program->birds->contains($bird));
        $this->assertFalse($program->birds->contains($otherBird));
    }

    public function test_profile_program_modal_locks_its_cage_and_refreshes_the_profile(): void
    {
        $cage = Cage::create(['name' => 'C-01', 'capacity' => 10]);
        $otherCage = Cage::create(['name' => 'C-02', 'capacity' => 10]);
        $birds = collect([
            Bird::create(['name' => 'Cage bird one', 'species' => 'Canary', 'color_mutations' => 'Normal', 'gender' => 'Unknown']),
            Bird::create(['name' => 'Cage bird two', 'species' => 'Canary', 'color_mutations' => 'Normal', 'gender' => 'Unknown']),
        ]);
        $otherBird = Bird::create(['name' => 'Other bird', 'species' => 'Canary', 'color_mutations' => 'Normal', 'gender' => 'Unknown']);
        foreach ($birds as $bird) {
            $cage->birds()->attach($bird->id, ['assigned_at' => now()]);
        }
        $food = Food::create(['name' => 'Seeds', 'category' => 'Normal Food']);

        Livewire::test(Index::class, [
            'contextBirdIds' => $birds->pluck('id')->all(),
            'contextCageId' => $cage->id,
            'lockContextRelationships' => true,
            'modalOnly' => true,
        ])
            ->dispatch('open-profile-feeding-program-modal')
            ->assertSee('disabled', false)
            ->set('programName', 'Cage care')
            ->set('recurrenceType', 'daily')
            ->set('startsOn', today()->toDateString())
            ->set('selectedBirdIds', [$otherBird->id])
            ->set('selectedCageIds', [$otherCage->id])
            ->set('items', [[
                'food_id' => $food->id,
                'food_name' => 'Seeds',
                'quantity' => '',
                'instructions' => '',
            ]])
            ->call('saveProgram')
            ->assertHasNoErrors()
            ->assertDispatched('bird-manager:changed');

        $program = FeedingProgram::where('name', 'Cage care')->firstOrFail();
        $this->assertTrue($program->cages->contains($cage));
        $this->assertFalse($program->cages->contains($otherCage));
        $this->assertCount(2, $program->birds);
        $this->assertFalse($program->birds->contains($otherBird));
    }

    public function test_select_all_birds_and_cages_are_synced_to_the_program(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $birds = collect([
            Bird::create(['name' => 'Sunny', 'species' => 'Canary', 'color_mutations' => 'Normal', 'gender' => 'Unknown']),
            Bird::create(['name' => 'Cloudy', 'species' => 'Canary', 'color_mutations' => 'Normal', 'gender' => 'Unknown']),
        ]);
        $cages = collect([
            Cage::create(['name' => 'C-01', 'capacity' => 10]),
            Cage::create(['name' => 'C-02', 'capacity' => 10]),
        ]);
        $food = Food::create(['name' => 'Normal Food', 'category' => 'Normal Food']);

        Livewire::test(Index::class)
            ->call('selectAllBirds')
            ->call('selectAllCages')
            ->assertSet('selectedBirdIds', $birds->pluck('id')->map(fn ($id): int => (int) $id)->all())
            ->assertSet('selectedCageIds', $cages->pluck('id')->map(fn ($id): int => (int) $id)->all())
            ->set('programName', 'All aviary care')
            ->set('recurrenceType', 'daily')
            ->set('startsOn', '2026-11-09')
            ->set('items', [['food_id' => $food->id, 'food_name' => '', 'quantity' => '', 'instructions' => '']])
            ->call('saveProgram')
            ->assertHasNoErrors();

        $program = FeedingProgram::where('name', 'All aviary care')->firstOrFail();
        $this->assertCount(2, $program->birds);
        $this->assertCount(2, $program->cages);
    }

    public function test_paused_program_does_not_generate_occurrences(): void
    {
        FeedingProgram::create([
            'name' => 'Paused care',
            'recurrence_type' => 'daily',
            'starts_on' => today(),
            'feeding_time' => 'morning',
            'status' => 'paused',
        ])->items()->create(['food_name' => 'Seeds', 'day_of_week' => 1, 'feeding_time' => 'morning']);

        app(FeedingOccurrenceGenerator::class)->generate();

        $this->assertDatabaseCount('feeding_occurrences', 0);
    }

    public function test_program_persists_selected_foods_and_edit_replaces_pending_schedule(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $firstFood = Food::create(['name' => 'Normal Food', 'category' => 'Normal Food']);
        $secondFood = Food::create(['name' => 'Egg Food', 'category' => 'Egg Food']);

        $component = Livewire::test(Index::class)
            ->set('programName', 'Weekly meals')
            ->set('weekdays', [1, 3])
            ->set('startsOn', '2026-11-09')
            ->set('items', [
                ['food_id' => $firstFood->id, 'food_name' => '', 'quantity' => '', 'instructions' => ''],
                ['food_id' => $secondFood->id, 'food_name' => '', 'quantity' => '', 'instructions' => ''],
            ])
            ->call('saveProgram')
            ->assertHasNoErrors();

        $program = FeedingProgram::where('name', 'Weekly meals')->firstOrFail();
        $this->assertCount(2, $program->items);
        $this->assertSame(['Normal Food', 'Egg Food'], $program->items->pluck('food_name')->all());
        $this->assertDatabaseHas('feeding_occurrences', [
            'feeding_program_id' => $program->id,
            'scheduled_for' => '2026-11-09 00:00:00',
        ]);

        $component->set('editingProgramId', $program->id)
            ->set('programName', 'Updated meals')
            ->set('items', [
                ['food_id' => $secondFood->id, 'food_name' => '', 'quantity' => '', 'instructions' => ''],
            ])
            ->call('saveProgram')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('feeding_programs', ['id' => $program->id, 'name' => 'Updated meals']);
        $this->assertDatabaseCount('feeding_programs', 1);
        $this->assertDatabaseHas('feeding_program_items', ['feeding_program_id' => $program->id, 'food_name' => 'Egg Food', 'day_of_week' => null]);
    }

    public function test_all_food_items_follow_program_repeat_days_without_item_days(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $normalFood = Food::create(['name' => 'Normal Food', 'category' => 'Normal Food']);
        $eggFood = Food::create(['name' => 'Egg Food', 'category' => 'Egg Food']);

        Livewire::test(Index::class)
            ->set('programName', 'Daily meals')
            ->set('recurrenceType', 'daily')
            ->set('startsOn', '2026-11-09')
            ->set('items', [
                ['food_id' => $normalFood->id, 'food_name' => '', 'quantity' => '', 'instructions' => ''],
                ['food_id' => $eggFood->id, 'food_name' => '', 'quantity' => '', 'instructions' => ''],
            ])
            ->call('saveProgram')
            ->assertHasNoErrors();

        $program = FeedingProgram::where('name', 'Daily meals')->firstOrFail();
        $this->assertSame(62, FeedingOccurrence::where('feeding_program_id', $program->id)->count());
        $this->assertSame(2, $program->items()->whereNull('day_of_week')->count());
    }

    public function test_program_can_be_deleted_and_intervals_generate_dates_without_duplicates(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $food = Food::create(['name' => 'Vitamins', 'category' => 'Vitamins']);

        foreach ([7, 10, 15] as $interval) {
            $program = FeedingProgram::create([
                'name' => "Every {$interval} days",
                'recurrence_type' => 'every_days',
                'interval_number' => $interval,
                'starts_on' => '2026-11-09',
            ]);
            $program->items()->create(['food_id' => $food->id, 'food_name' => $food->name, 'day_of_week' => 1]);
        }

        $generator = app(FeedingOccurrenceGenerator::class);
        $generator->generate(Carbon::today()->toImmutable(), Carbon::today()->addDays(30)->toImmutable());
        $generator->generate(Carbon::today()->toImmutable(), Carbon::today()->addDays(30)->toImmutable());

        $this->assertSame(12, FeedingOccurrence::count());
        Livewire::test(Index::class)->call('deleteProgram', FeedingProgram::firstOrFail()->id);
        $this->assertDatabaseCount('feeding_programs', 2);
        $this->assertDatabaseCount('feeding_occurrences', 7);
    }

    public function test_weekly_day_and_program_details_open_with_all_scheduled_foods(): void
    {
        $this->travelTo(Carbon::parse('2026-11-09 08:00:00'));
        $firstFood = Food::create(['name' => 'Test canary seed', 'category' => 'Seeds and Normal Food']);
        $secondFood = Food::create(['name' => 'Test carrot', 'category' => 'Vegetables']);

        Livewire::test(Index::class)
            ->set('programName', 'Monday care')
            ->set('weekdays', [1])
            ->set('startsOn', '2026-11-09')
            ->set('items', [
                ['food_id' => $firstFood->id, 'food_name' => '', 'quantity' => '', 'instructions' => ''],
                ['food_id' => $secondFood->id, 'food_name' => '', 'quantity' => '', 'instructions' => ''],
            ])
            ->call('saveProgram')
            ->assertHasNoErrors();

        $program = FeedingProgram::where('name', 'Monday care')->firstOrFail();
        $component = Livewire::test(Index::class)
            ->call('openDay', '2026-11-09')
            ->assertSet('showDayModal', true)
            ->assertSet('selectedDate', '2026-11-09')
            ->call('openProgramDetails', $program->id)
            ->assertSet('showProgramDetailsModal', true)
            ->assertSet('selectedProgramId', $program->id);

        $this->assertCount(2, $program->items);
        $component->call('closeDetails')->assertSet('showProgramDetailsModal', false);
    }

    public function test_food_catalog_persists_bilingual_details_and_archives_used_food(): void
    {
        $food = Food::create([
            'name' => 'Custom blend',
            'name_ar' => 'خلطة خاصة',
            'category' => 'Custom',
            'description' => 'A house blend',
            'notes' => 'Keep dry',
            'active' => true,
        ]);
        $program = FeedingProgram::create([
            'name' => 'Custom care',
            'recurrence_type' => 'daily',
            'starts_on' => today(),
        ]);
        $program->items()->create(['food_id' => $food->id, 'food_name' => $food->name]);

        Livewire::test(Index::class)
            ->call('deleteFood', $food->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('foods', [
            'id' => $food->id,
            'name_ar' => 'خلطة خاصة',
            'description' => 'A house blend',
            'active' => 0,
        ]);
    }
}
