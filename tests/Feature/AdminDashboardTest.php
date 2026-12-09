<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureBrowserAuthentication;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Auth\Access;
use App\Livewire\Auth\Verify;
use App\Models\Bird;
use App\Models\BreedingPair;
use App\Models\BrowserToken;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\User;
use App\Services\AdminUserManagement;
use App\Services\BrowserTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_regular_user_is_forbidden_from_admin_routes(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('access'));

        $user = User::factory()->create(['is_active' => true]);
        $this->assertTrue($user->fresh()->is_active);
        $this->withoutMiddleware(EnsureBrowserAuthentication::class);

        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertForbidden();

        Livewire::actingAs($user->fresh())
            ->test(Dashboard::class)
            ->assertForbidden();
    }

    public function test_authenticated_administrators_are_redirected_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertRedirect(route('admin.dashboard'));

        Livewire::actingAs($admin)
            ->test(Access::class)
            ->assertRedirect(route('admin.dashboard'));

        Livewire::actingAs($admin)
            ->test(Verify::class)
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_overview_and_bird_directory_include_other_users_real_records(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $owner = User::factory()->create([
            'name' => 'Aviary owner',
            'email' => 'owner@example.test',
            'is_active' => true,
        ]);
        $this->assertTrue($admin->fresh()->is_active);
        Auth::login($owner->fresh());
        $bird = Bird::factory()->create(['name' => 'Platform Canary']);
        Cage::factory()->create(['name' => 'Owner cage']);

        $this->withoutMiddleware(EnsureBrowserAuthentication::class);
        $this->actingAs($admin->fresh());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Platform overview')
            ->assertSeeText('Platform Canary');

        $this->get(route('admin.birds.index'))
            ->assertOk()
            ->assertSeeText('Platform Canary')
            ->assertSeeText('owner@example.test');

        $anotherUser = User::factory()->create(['is_active' => true]);

        $this->actingAs($anotherUser)
            ->get(route('birds.show', $bird))
            ->assertNotFound();
    }

    public function test_all_global_management_pages_render_for_an_administrator(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $owner = User::factory()->create(['is_active' => true]);
        BrowserToken::query()->create([
            'user_id' => $owner->id,
            'token_hash' => hash('sha256', 'admin-dashboard-last-activity'),
            'expires_at' => now()->addDay(),
            'last_used_at' => now()->subHour(),
            'user_agent' => 'Admin dashboard feature test',
        ]);
        Auth::login($owner->fresh());
        $father = Bird::factory()->male()->create();
        $mother = Bird::factory()->female()->create();
        $cage = Cage::factory()->create();
        $cage->birds()->attach($father->id, ['assigned_at' => now()]);
        BreedingPair::factory()->create([
            'cage_id' => $cage->id,
            'male_bird_id' => $father->id,
            'female_bird_id' => $mother->id,
        ]);
        Egg::factory()->create([
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
        ]);

        $this->withoutMiddleware(EnsureBrowserAuthentication::class);
        $this->actingAs($admin->fresh());

        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.users.show', $owner))->assertOk();
        $this->get(route('admin.birds.show', $father))->assertOk();
        $this->get(route('admin.cages.index'))->assertOk();
        $this->get(route('admin.breeding.index'))->assertOk();
        $this->get(route('admin.activity.index'))->assertOk();
        $this->get(route('admin.system.index'))->assertOk();
    }

    public function test_admin_interface_uses_arabic_and_rtl_when_selected(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertTrue($admin->fresh()->is_active);

        $this->withoutMiddleware(EnsureBrowserAuthentication::class);
        $this->actingAs($admin);

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSeeText('نظرة عامة على المنصة');
    }

    public function test_deactivating_a_user_revokes_trusted_tokens_and_logs_the_change(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $owner = User::factory()->create(['is_active' => true]);
        Auth::login($owner->fresh());
        $token = app(BrowserTokenService::class)->issue($owner, 'Test browser');
        Auth::login($admin->fresh());
        $this->withoutMiddleware(EnsureBrowserAuthentication::class);
        $this->assertAuthenticatedAs($admin);

        app(AdminUserManagement::class)->setActive($owner, false);

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'is_active' => false]);
        $this->assertDatabaseMissing('browser_tokens', ['user_id' => $owner->id]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'event' => 'user.status_changed',
            'subject_id' => $owner->id,
        ]);
        $this->assertNull(app(BrowserTokenService::class)->findValid($token));
    }

    public function test_disabled_users_cannot_complete_passwordless_login(): void
    {
        $user = User::factory()->create([
            'email' => 'disabled@example.test',
            'is_active' => false,
        ]);
        DB::table('email_otps')->insert([
            'email' => $user->email,
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        session(['passwordless.email' => $user->email]);

        Livewire::test(Verify::class)
            ->set('code', '123456')
            ->call('verifyCode')
            ->assertHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseMissing('email_otps', ['email' => $user->email]);
    }

    public function test_user_deletion_removes_owned_breeding_records_and_preserves_other_accounts(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $owner = User::factory()->create(['is_active' => true]);
        Auth::login($owner->fresh());
        $father = Bird::factory()->male()->create();
        $mother = Bird::factory()->female()->create();
        $cage = Cage::factory()->create();
        $pair = BreedingPair::factory()->create([
            'cage_id' => $cage->id,
            'male_bird_id' => $father->id,
            'female_bird_id' => $mother->id,
        ]);
        $egg = Egg::factory()->create([
            'cage_id' => $cage->id,
            'father_bird_id' => $father->id,
            'mother_bird_id' => $mother->id,
        ]);

        $otherOwner = User::factory()->create();
        Auth::login($otherOwner->fresh());
        $otherBird = Bird::factory()->create();
        $otherCage = Cage::factory()->create();

        Auth::login($admin->fresh());
        $this->assertAuthenticatedAs($admin);
        app(AdminUserManagement::class)->delete($owner);

        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('birds', ['id' => $father->id]);
        $this->assertDatabaseMissing('birds', ['id' => $mother->id]);
        $this->assertDatabaseMissing('cages', ['id' => $cage->id]);
        $this->assertDatabaseMissing('breeding_pairs', ['id' => $pair->id]);
        $this->assertDatabaseMissing('eggs', ['id' => $egg->id]);
        $this->assertDatabaseHas('birds', ['id' => $otherBird->id, 'user_id' => $otherOwner->id]);
        $this->assertDatabaseHas('cages', ['id' => $otherCage->id, 'user_id' => $otherOwner->id]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'event' => 'user.deleted',
            'subject_id' => $owner->id,
        ]);
    }

    public function test_promotion_command_only_promotes_an_existing_active_user(): void
    {
        $user = User::factory()->create(['email' => 'keeper@example.test', 'is_active' => true]);
        $inactiveUser = User::factory()->create([
            'email' => 'disabled@example.test',
            'is_active' => false,
        ]);

        $this->artisan('admin:promote', ['email' => 'KEEPER@example.test'])
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_admin' => true]);

        $this->artisan('admin:promote', ['email' => $inactiveUser->email])
            ->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $inactiveUser->id, 'is_admin' => false]);
    }
}
