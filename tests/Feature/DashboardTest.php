<?php

namespace Tests\Feature;

use App\Models\Cage;
use App\Models\FeedingOccurrence;
use App\Models\FeedingProgram;
use App\Models\Food;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Concerns\AuthenticatesAsUser;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use AuthenticatesAsUser;
    use RefreshDatabase;

    public function test_daily_rhythm_shows_today_feeding_occurrences_without_showing_past_ones(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 09:00:00'));

        $todayFood = Food::create(['name' => 'Morning millet', 'category' => 'Seeds and Normal Food']);
        $yesterdayFood = Food::create(['name' => 'Yesterday carrot', 'category' => 'Vegetables']);
        $cage = Cage::create(['name' => 'C-01', 'capacity' => 6]);
        $program = FeedingProgram::create([
            'name' => 'Daily nutrition',
            'recurrence_type' => 'daily',
            'starts_on' => '2026-11-19',
        ]);
        $todayItem = $program->items()->create(['food_id' => $todayFood->id, 'food_name' => $todayFood->name]);
        $yesterdayItem = $program->items()->create(['food_id' => $yesterdayFood->id, 'food_name' => $yesterdayFood->name]);

        $todayOccurrence = FeedingOccurrence::create([
            'feeding_program_id' => $program->id,
            'feeding_program_item_id' => $todayItem->id,
            'food_id' => $todayFood->id,
            'scheduled_for' => '2026-11-20',
            'status' => 'pending',
        ]);
        FeedingOccurrence::create([
            'feeding_program_id' => $program->id,
            'feeding_program_item_id' => $yesterdayItem->id,
            'food_id' => $yesterdayFood->id,
            'scheduled_for' => '2026-11-19',
            'status' => 'pending',
        ]);
        $todayOccurrence->cages()->attach($cage->id);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Morning millet')
            ->assertSeeText('C-01')
            ->assertSeeText('All day')
            ->assertSeeText('Pending')
            ->assertSeeText('1 tasks today')
            ->assertDontSeeText('Yesterday carrot')
            ->assertDontSeeText('Nothing scheduled today. Enjoy the quiet.');
    }

    public function test_daily_rhythm_shows_quiet_message_when_no_activities_or_feeding_are_scheduled(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Nothing scheduled today. Enjoy the quiet.');
    }

    public function test_sidebar_and_backdrop_stay_hidden_until_mobile_menu_is_opened(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('sidebar: false', false)
            ->assertSee('x-cloak x-show="sidebar"', false)
            ->assertSee('<aside x-cloak', false)
            ->assertSee('@click="sidebar=true"', false);
    }
}
