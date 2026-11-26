<?php

namespace Tests\Feature;

use App\Livewire\FeedingPrograms\Index as FeedingProgramsIndex;
use App\Models\Activity;
use App\Models\Bird;
use App\Models\Cage;
use App\Models\FeedingProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_birds_and_cages_receive_stable_qr_tokens_and_scan_profiles(): void
    {
        $bird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-01',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);
        $cage = Cage::create(['name' => 'C-01', 'capacity' => 10]);

        $birdToken = $bird->qr_token;
        $cageToken = $cage->qr_token;

        $this->get(route('qr.bird.scan', $birdToken))
            ->assertOk()
            ->assertSee('Sunny')
            ->assertSee('Canary')
            ->assertSee('Ring number')
            ->assertSee('Activity and notes')
            ->assertSee('rounded-2xl bg-[#E8F5E9]/60')
            ->assertDontSee('&lt;div');
        $this->get(route('qr.cage.scan', $cageToken))
            ->assertOk()
            ->assertSee('C-01')
            ->assertSee('Assigned birds')
            ->assertSee('No birds assigned yet.')
            ->assertSee('rounded-2xl bg-[#E8F5E9]/60')
            ->assertDontSee('&lt;div');

        $bird->update(['name' => 'Sunny updated']);
        $cage->update(['name' => 'C-01 updated']);

        $this->assertSame($birdToken, $bird->fresh()->qr_token);
        $this->assertSame($cageToken, $cage->fresh()->qr_token);
    }

    public function test_qr_record_lists_search_cages_by_their_current_birds(): void
    {
        $bird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-01',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);
        $cage = Cage::create(['name' => 'C-01', 'capacity' => 10]);
        $cage->birds()->attach($bird->id, ['assigned_at' => now()]);

        $this->get(route('qr.index'))
            ->assertOk()
            ->assertSee('Search birds...')
            ->assertSee('Search cages or birds...')
            ->assertSee('aria-controls="bird-qr-items"', false)
            ->assertSee('aria-controls="cage-qr-items"', false)
            ->assertSee('qr-download-labels', false)
            ->assertSee('data-search="c-01 sunny r-01"', false);
    }

    public function test_scanned_bird_actions_open_as_modals_and_keep_the_bird_context(): void
    {
        $bird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-01',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);
        $cage = Cage::create(['name' => 'Current cage', 'capacity' => 10]);
        $cage->birds()->attach($bird->id, ['assigned_at' => now()]);

        $this->get(route('qr.bird.scan', $bird->qr_token))
            ->assertOk()
            ->assertSee('Bird details')
            ->assertSee('data-modal-url="'.e(route('birds.edit', [$bird, 'modal' => 1, 'lock_relationships' => 1])).'"', false)
            ->assertSee('data-modal-url="'.e(route('notes.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'bird_id' => $bird->id, 'cage_id' => $cage->id])).'"', false)
            ->assertSee('data-modal-url="'.e(route('activities.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'bird_ids' => [$bird->id], 'cage_ids' => [$cage->id]])).'"', false)
            ->assertSee('open-profile-feeding-program-modal', false);

        Livewire::test(FeedingProgramsIndex::class, [
            'contextBirdId' => $bird->id,
            'contextCageId' => $cage->id,
            'lockContextRelationships' => true,
            'modalOnly' => true,
        ])
            ->dispatch('open-profile-feeding-program-modal')
            ->assertSet('showProgramModal', true)
            ->assertSet('selectedBirdIds', [$bird->id])
            ->assertSet('selectedCageIds', [$cage->id])
            ->assertSee(__('Program name'));
    }

    public function test_scanned_cage_actions_open_as_modals_and_keep_the_cage_context(): void
    {
        $cage = Cage::create(['name' => 'C-01', 'capacity' => 10]);
        $birds = collect([
            Bird::factory()->create(['name' => 'Bird one']),
            Bird::factory()->create(['name' => 'Bird two']),
        ]);
        foreach ($birds as $bird) {
            $cage->birds()->attach($bird->id, ['assigned_at' => now()]);
        }

        $this->get(route('qr.cage.scan', $cage->qr_token))
            ->assertOk()
            ->assertSee('Cage details')
            ->assertSee('data-modal-url="'.e(route('cages.edit', [$cage, 'modal' => 1, 'lock_relationships' => 1])).'"', false)
            ->assertSee('data-modal-url="'.e(route('notes.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'cage_id' => $cage->id])).'"', false)
            ->assertSee('data-modal-url="'.e(route('activities.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'bird_ids' => $birds->pluck('id')->all(), 'cage_ids' => [$cage->id]])).'"', false)
            ->assertSee('open-profile-feeding-program-modal', false);

        Livewire::test(FeedingProgramsIndex::class, [
            'contextBirdIds' => $birds->pluck('id')->all(),
            'contextCageId' => $cage->id,
            'lockContextRelationships' => true,
            'modalOnly' => true,
        ])
            ->dispatch('open-profile-feeding-program-modal')
            ->assertSet('showProgramModal', true)
            ->assertSet('selectedBirdIds', $birds->pluck('id')->map(fn ($id): int => (int) $id)->all())
            ->assertSet('selectedCageIds', [$cage->id])
            ->assertSee(__('Program name'));
    }

    public function test_bird_scan_edit_locks_parent_picklists_and_preserves_parent_relationships(): void
    {
        $father = Bird::factory()->male()->create(['name' => 'Current father']);
        $mother = Bird::factory()->female()->create(['name' => 'Current mother']);
        $otherFather = Bird::factory()->male()->create(['name' => 'Other father']);
        $otherMother = Bird::factory()->female()->create(['name' => 'Other mother']);
        $bird = Bird::factory()->create([
            'name' => 'Sunny',
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
        ]);
        $editUrl = route('birds.edit', [$bird, 'modal' => 1, 'lock_relationships' => 1]);

        $this->get($editUrl)
            ->assertOk()
            ->assertSee('value="'.$father->id.'"', false)
            ->assertSee('value="'.$mother->id.'"', false)
            ->assertSee('disabled', false)
            ->assertSee('lock_relationships=1', false);

        $this->put(route('birds.update', [$bird, 'lock_relationships' => 1]), [
            'name' => 'Sunny updated',
            'ring_number' => $bird->ring_number,
            'species' => $bird->species,
            'color_mutations' => $bird->color_mutations,
            'gender' => $bird->gender,
            'father_bird_id' => $otherFather->id,
            'mother_bird_id' => $otherMother->id,
        ])->assertRedirect(route('birds.show', $bird));

        $this->assertSame($father->id, $bird->fresh()->father_bird_id);
        $this->assertSame($mother->id, $bird->fresh()->mother_bird_id);
        $this->assertSame('Sunny updated', $bird->fresh()->name);
    }

    public function test_cage_scan_edit_locks_bird_picker_and_preserves_assignments(): void
    {
        $cage = Cage::create(['name' => 'C-01', 'capacity' => 10]);
        $assignedBird = Bird::factory()->create(['name' => 'Assigned bird']);
        $otherBird = Bird::factory()->create(['name' => 'Other bird']);
        $cage->birds()->attach($assignedBird->id, ['assigned_at' => now()]);
        $editUrl = route('cages.edit', [$cage, 'modal' => 1, 'lock_relationships' => 1]);

        $this->get($editUrl)
            ->assertOk()
            ->assertSee('value="'.$assignedBird->id.'"', false)
            ->assertSee('disabled', false)
            ->assertSee('lock_relationships=1', false);

        $this->put(route('cages.update', [$cage, 'lock_relationships' => 1]), [
            'name' => 'C-01 updated',
            'bird_ids' => [$otherBird->id],
        ])->assertRedirect(route('cages.show', $cage));

        $this->assertTrue($cage->fresh()->currentBirds->contains($assignedBird));
        $this->assertFalse($cage->fresh()->currentBirds->contains($otherBird));
        $this->assertSame('C-01 updated', $cage->fresh()->name);
    }

    public function test_profile_note_modals_lock_the_scanned_bird_or_cage_relationship(): void
    {
        $bird = Bird::factory()->create(['name' => 'Scanned bird']);
        $otherBird = Bird::factory()->create(['name' => 'Other bird']);
        $cage = Cage::create(['name' => 'Scanned cage', 'capacity' => 10]);
        $otherCage = Cage::create(['name' => 'Other cage', 'capacity' => 10]);
        $birdCage = Cage::create(['name' => 'Bird cage', 'capacity' => 10]);
        $cageBird = Bird::factory()->create(['name' => 'Cage bird']);
        $secondCageBird = Bird::factory()->create(['name' => 'Second cage bird']);
        $birdCage->birds()->attach($bird->id, ['assigned_at' => now()]);
        $cage->birds()->attach($cageBird->id, ['assigned_at' => now()]);
        $cage->birds()->attach($secondCageBird->id, ['assigned_at' => now()]);

        $birdNoteUrl = route('notes.create', [
            'modal' => 1,
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'bird_id' => $bird->id,
            'cage_id' => $birdCage->id,
        ]);
        $this->get($birdNoteUrl)
            ->assertOk()
            ->assertSee('disabled', false)
            ->assertSee('lock_relationships=1', false);

        $this->post(route('notes.store', [
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'bird_id' => $bird->id,
            'cage_id' => $birdCage->id,
        ]), [
            'title' => 'Scanned bird note',
            'description' => 'Bird note details',
            'recorded_at' => now()->toDateTimeString(),
            'category' => 'General',
            'bird_id' => $otherBird->id,
            'cage_id' => $otherCage->id,
        ])->assertRedirect(route('notes.index'));

        $this->assertDatabaseHas('notes', [
            'title' => 'Scanned bird note',
            'bird_id' => $bird->id,
            'cage_id' => $birdCage->id,
        ]);

        $cageNoteUrl = route('notes.create', [
            'modal' => 1,
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'bird_id' => null,
            'cage_id' => $cage->id,
        ]);
        $this->get($cageNoteUrl)
            ->assertOk()
            ->assertSee('disabled', false)
            ->assertSee('lock_relationships=1', false);

        $this->post(route('notes.store', [
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'cage_id' => $cage->id,
        ]), [
            'title' => 'Scanned cage note',
            'description' => 'Cage note details',
            'recorded_at' => now()->toDateTimeString(),
            'category' => 'General',
            'bird_id' => $otherBird->id,
            'cage_id' => $otherCage->id,
        ])->assertRedirect(route('notes.index'));

        $this->assertDatabaseHas('notes', [
            'title' => 'Scanned cage note',
            'bird_id' => null,
            'cage_id' => $cage->id,
        ]);
    }

    public function test_profile_activity_modals_lock_the_scanned_bird_or_cage_relationship(): void
    {
        $bird = Bird::factory()->create(['name' => 'Scanned bird']);
        $otherBird = Bird::factory()->create(['name' => 'Other bird']);
        $cage = Cage::create(['name' => 'Scanned cage', 'capacity' => 10]);
        $otherCage = Cage::create(['name' => 'Other cage', 'capacity' => 10]);
        $birdCage = Cage::create(['name' => 'Bird cage', 'capacity' => 10]);
        $cageBird = Bird::factory()->create(['name' => 'Cage bird']);
        $secondCageBird = Bird::factory()->create(['name' => 'Second cage bird']);
        $birdCage->birds()->attach($bird->id, ['assigned_at' => now()]);
        $cage->birds()->attach($cageBird->id, ['assigned_at' => now()]);
        $cage->birds()->attach($secondCageBird->id, ['assigned_at' => now()]);

        $birdActivityUrl = route('activities.create', [
            'modal' => 1,
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'bird_ids' => [$bird->id],
            'cage_ids' => [$birdCage->id],
        ]);
        $this->get($birdActivityUrl)
            ->assertOk()
            ->assertSee('disabled', false)
            ->assertSee('lock_relationships=1', false);

        $this->post(route('activities.store', [
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'bird_ids' => [$bird->id],
            'cage_ids' => [$birdCage->id],
        ]), [
            'title' => 'Scanned bird activity',
            'starts_at' => now()->toDateTimeString(),
            'bird_ids' => [$otherBird->id],
            'cage_ids' => [$otherCage->id],
        ])->assertRedirect(route('activities.index'));

        $this->assertDatabaseHas('activities', [
            'title' => 'Scanned bird activity',
            'bird_id' => $bird->id,
            'cage_id' => $birdCage->id,
        ]);

        $cageActivityUrl = route('activities.create', [
            'modal' => 1,
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'bird_ids' => [$cageBird->id, $secondCageBird->id],
            'cage_ids' => [$cage->id],
        ]);
        $this->get($cageActivityUrl)
            ->assertOk()
            ->assertSee('disabled', false)
            ->assertSee('lock_relationships=1', false);

        $this->post(route('activities.store', [
            'lock_relationships' => 1,
            'lock_bird' => 1,
            'lock_cage' => 1,
            'bird_ids' => [$cageBird->id, $secondCageBird->id],
            'cage_ids' => [$cage->id],
        ]), [
            'title' => 'Scanned cage activity',
            'starts_at' => now()->toDateTimeString(),
            'bird_ids' => [$otherBird->id],
            'cage_ids' => [$otherCage->id],
        ])->assertRedirect(route('activities.index'));

        $this->assertDatabaseHas('activities', [
            'title' => 'Scanned cage activity',
            'bird_id' => $cageBird->id,
            'cage_id' => $cage->id,
        ]);
        $activity = Activity::where('title', 'Scanned cage activity')->firstOrFail();
        $this->assertDatabaseHas('activity_bird', ['activity_id' => $activity->id, 'bird_id' => $cageBird->id]);
        $this->assertDatabaseHas('activity_bird', ['activity_id' => $activity->id, 'bird_id' => $secondCageBird->id]);
        $this->assertDatabaseMissing('activity_bird', ['activity_id' => $activity->id, 'bird_id' => $otherBird->id]);
    }

    public function test_scanned_bird_includes_only_its_current_cage_activities_and_feeding_programs(): void
    {
        $bird = Bird::create([
            'name' => 'Sunny',
            'ring_number' => 'R-01',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);
        $cage = Cage::create(['name' => 'Current cage', 'capacity' => 10]);
        $oldCage = Cage::create(['name' => 'Previous cage', 'capacity' => 10]);
        $cage->birds()->attach($bird->id, ['assigned_at' => now()]);
        $oldCage->birds()->attach($bird->id, ['assigned_at' => now()->subDay(), 'removed_at' => now()]);

        $sharedActivity = Activity::create([
            'title' => 'Shared cage activity',
            'starts_at' => now(),
            'type' => 'Other',
            'status' => 'Pending',
            'bird_id' => $bird->id,
            'cage_id' => $cage->id,
        ]);
        $cage->activities()->attach($sharedActivity->id);

        $cageActivity = Activity::create([
            'title' => 'Current cage activity',
            'starts_at' => now()->addHour(),
            'type' => 'Other',
            'status' => 'Pending',
            'cage_id' => $cage->id,
        ]);
        $cage->activities()->attach($cageActivity->id);

        $oldActivity = Activity::create([
            'title' => 'Previous cage activity',
            'starts_at' => now(),
            'type' => 'Other',
            'status' => 'Pending',
            'cage_id' => $oldCage->id,
        ]);
        $oldCage->activities()->attach($oldActivity->id);

        $cageProgram = FeedingProgram::create([
            'name' => 'Current cage program',
            'recurrence_type' => 'daily',
            'starts_on' => today()->toDateString(),
        ]);
        $cageProgram->items()->create(['food_name' => 'Cage seeds']);
        $cageProgram->cages()->attach($cage->id);

        $oldProgram = FeedingProgram::create([
            'name' => 'Previous cage program',
            'recurrence_type' => 'daily',
            'starts_on' => today()->toDateString(),
        ]);
        $oldProgram->cages()->attach($oldCage->id);

        $sharedProgram = FeedingProgram::create([
            'name' => 'Shared feeding program',
            'recurrence_type' => 'daily',
            'starts_on' => today()->toDateString(),
        ]);
        $sharedProgram->items()->create(['food_name' => 'Shared food']);
        $sharedProgram->birds()->attach($bird->id);
        $sharedProgram->cages()->attach($cage->id);

        $response = $this->get(route('qr.bird.scan', $bird->qr_token))
            ->assertOk()
            ->assertSee('Current cage activity')
            ->assertSee('Current cage program')
            ->assertSee('Cage seeds')
            ->assertSee('Shared feeding program')
            ->assertDontSee('Previous cage activity')
            ->assertDontSee('Previous cage program');

        $this->assertSame(1, substr_count($response->getContent(), 'Shared cage activity'));
        $this->assertSame(1, substr_count($response->getContent(), 'Shared feeding program'));
    }

    public function test_qr_images_and_revocation_work(): void
    {
        $bird = Bird::create([
            'name' => 'Cloudy',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);

        $this->get(route('qr.bird.image', $bird->qr_token))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->get(route('qr.bird.svg', $bird->qr_token))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $bird->update(['qr_revoked_at' => now()]);

        $this->get(route('qr.bird.scan', $bird->qr_token))->assertNotFound();
    }

    public function test_selected_records_can_be_downloaded_as_a_pdf_label_sheet(): void
    {
        $bird = Bird::create([
            'name' => 'Label bird',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);
        $cage = Cage::create(['name' => 'Label cage', 'capacity' => 10]);

        $response = $this->get(route('qr.pdf', [
            'birds' => [$bird->id],
            'cages' => [$cage->id],
            'size' => 'medium',
        ]))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString('PlaypenSans', $response->getContent());
    }

    public function test_qr_urls_can_use_an_explicit_host_when_the_application_is_opened_over_lan(): void
    {
        $bird = Bird::create([
            'name' => 'LAN bird',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);
        $cage = Cage::create(['name' => 'LAN cage', 'capacity' => 10]);

        $this->assertSame('http://192.168.1.25:8000/scan/bird/'.$bird->qr_token, $bird->qrUrlForHost('http://192.168.1.25:8000'));
        $this->assertSame('http://192.168.1.25:8000/scan/cage/'.$cage->qr_token, $cage->qrUrlForHost('http://192.168.1.25:8000'));
    }

    public function test_qr_codes_keep_the_configured_url_while_view_links_use_the_current_app_host(): void
    {
        config(['qr.public_url' => 'http://192.168.1.35:8000']);

        $bird = Bird::create([
            'name' => 'Configured bird',
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
        ]);
        $cage = Cage::create(['name' => 'Configured cage', 'capacity' => 10]);

        $birdUrl = 'http://192.168.1.35:8000/scan/bird/'.$bird->qr_token;
        $cageUrl = 'http://192.168.1.35:8000/scan/cage/'.$cage->qr_token;

        $this->assertSame($birdUrl, $bird->qrUrl());
        $this->assertSame($cageUrl, $cage->qrUrl());

        $this->get(route('qr.index'))
            ->assertOk()
            ->assertSee('href="'.route('qr.bird.scan', $bird->qr_token).'"', false)
            ->assertSee('href="'.route('qr.cage.scan', $cage->qr_token).'"', false)
            ->assertDontSee('href="'.$birdUrl.'"', false)
            ->assertDontSee('href="'.$cageUrl.'"', false);
    }

    public function test_invalid_qr_tokens_show_a_real_not_found_page(): void
    {
        $this->get('/scan/bird/not-a-real-token')
            ->assertNotFound()
            ->assertSee(__('The requested bird or cage profile could not be found, or its QR code has been revoked.'));
    }
}
