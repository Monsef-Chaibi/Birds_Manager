<?php

namespace Tests\Feature;

use App\Livewire\Auth\Access;
use App\Livewire\Auth\Verify;
use App\Livewire\FeedingPrograms\Index as FeedingProgramsIndex;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Mail\EmailVerificationCode;
use App\Models\Bird;
use App\Models\BrowserToken;
use App\Models\EmailOtp;
use App\Models\FeedingProgram;
use App\Models\User;
use App\Services\BrowserTokenService;
use App\Services\EggIncubationCalculator;
use App\Services\PasswordlessAuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordlessAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_login_without_a_trusted_cookie_requires_an_otp(): void
    {
        Mail::fake();

        Livewire::test(Access::class)
            ->set('email', '  KEEPER@EXAMPLE.COM ')
            ->call('sendCode')
            ->assertRedirect(route('verify'));

        $code = $this->sentCodeTo('keeper@example.com');
        $otp = EmailOtp::query()->where('email', 'keeper@example.com')->firstOrFail();

        $this->assertNotSame($code, $otp->code_hash);
        $this->assertTrue(Hash::check($code, $otp->code_hash));
        $this->assertSame(now()->addMinutes(5)->timestamp, $otp->expires_at->timestamp);
        $this->assertSame('keeper@example.com', session('passwordless.email'));
        $this->assertGuest();
        $this->assertDatabaseCount('browser_tokens', 0);
    }

    public function test_trusted_browser_logs_in_without_sending_an_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'keeper@example.com']);
        $tokens = app(BrowserTokenService::class);
        $token = $tokens->issue($user, 'Chrome on macOS');

        Livewire::withCookies([
            $tokens->cookieName() => $token,
        ])->test(Access::class)
            ->set('email', ' KEEPER@example.com ')
            ->call('sendCode')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        Mail::assertSent(EmailVerificationCode::class, 0);
        $this->assertModelExists(BrowserToken::query()->where('token_hash', hash('sha256', $token))->firstOrFail());
    }

    public function test_trusted_browser_redirects_administrators_to_the_admin_dashboard(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);
        $tokens = app(BrowserTokenService::class);
        $token = $tokens->issue($user, 'Chrome on macOS');

        Livewire::withCookies([
            $tokens->cookieName() => $token,
        ])->test(Access::class)
            ->set('email', $user->email)
            ->call('sendCode')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        Mail::assertSent(EmailVerificationCode::class, 0);
    }

    public function test_logout_suppression_allows_explicit_trusted_login_without_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'keeper@example.com']);
        $tokens = app(BrowserTokenService::class);
        $token = $tokens->issue($user, 'Chrome on macOS');

        Livewire::withCookies([
            $tokens->cookieName() => $token,
            $tokens->logoutSuppressionCookieName() => '1',
        ])->test(Access::class)
            ->set('email', 'keeper@example.com')
            ->call('sendCode')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        Mail::assertSent(EmailVerificationCode::class, 0);
    }

    public function test_another_browser_without_the_trusted_cookie_still_requires_an_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'keeper@example.com']);
        app(BrowserTokenService::class)->issue($user, 'First browser');

        Livewire::test(Access::class)
            ->set('email', 'keeper@example.com')
            ->call('sendCode')
            ->assertRedirect(route('verify'));

        Mail::assertSent(EmailVerificationCode::class, 1);
        $this->assertGuest();
    }

    public function test_incorrect_code_increments_attempts_without_authenticating(): void
    {
        Mail::fake();
        $code = $this->issueCode('keeper@example.com');
        session(['passwordless.email' => 'keeper@example.com']);

        Livewire::test(Verify::class)
            ->set('code', $code === '000000' ? '000001' : '000000')
            ->call('verifyCode')
            ->assertHasErrors('code');

        $this->assertDatabaseHas('email_otps', [
            'email' => 'keeper@example.com',
            'attempts' => 1,
        ]);
        $this->assertGuest();
    }

    public function test_five_incorrect_attempts_invalidate_the_code(): void
    {
        Mail::fake();
        $code = $this->issueCode('keeper@example.com');
        $wrongCode = $code === '000000' ? '000001' : '000000';
        session(['passwordless.email' => 'keeper@example.com']);
        $component = Livewire::test(Verify::class);

        foreach (range(1, 5) as $attempt) {
            $component->set('code', $wrongCode)
                ->call('verifyCode')
                ->assertHasErrors('code');
        }

        $this->assertDatabaseMissing('email_otps', ['email' => 'keeper@example.com']);
        $this->assertGuest();
    }

    public function test_expired_code_is_rejected_and_removed(): void
    {
        Mail::fake();
        $this->travelTo(now()->startOfSecond());
        $this->issueCode('keeper@example.com');
        session(['passwordless.email' => 'keeper@example.com']);
        $this->travel(6)->minutes();

        Livewire::test(Verify::class)
            ->set('code', '123456')
            ->call('verifyCode')
            ->assertHasErrors('code');

        $this->assertDatabaseMissing('email_otps', ['email' => 'keeper@example.com']);
        $this->assertGuest();
    }

    public function test_resend_is_blocked_during_the_cooldown(): void
    {
        Mail::fake();
        $this->issueCode('keeper@example.com');
        session(['passwordless.email' => 'keeper@example.com']);

        Livewire::test(Verify::class)
            ->call('resendCode')
            ->assertHasErrors('email');

        Mail::assertSent(EmailVerificationCode::class, 1);
    }

    public function test_code_requests_are_rate_limited_per_email(): void
    {
        Mail::fake();
        $this->travelTo(now()->startOfSecond());
        $authentication = app(PasswordlessAuthenticationService::class);

        foreach (range(1, 5) as $requestNumber) {
            $authentication->sendCode('keeper@example.com', request());
            $this->travel(61)->seconds();
        }

        try {
            $authentication->sendCode('keeper@example.com', request());
            $this->fail('A sixth request should be rate limited.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
        }

        Mail::assertSent(EmailVerificationCode::class, 5);
    }

    public function test_smtp_failures_are_reported_without_logging_sensitive_transport_details(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('keeper@example.com')
            ->andThrow(new \RuntimeException('SMTP password and OTP must not be logged.'));
        Log::shouldReceive('error')
            ->once()
            ->with('Passwordless verification email delivery failed.', [
                'exception_type' => \RuntimeException::class,
            ]);

        try {
            app(PasswordlessAuthenticationService::class)->sendCode('keeper@example.com', request());
            $this->fail('A failed SMTP request should remain an explicit validation error.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
            $this->assertSame(
                'We could not send the verification code. Please try again later.',
                $exception->errors()['email'][0],
            );
        }
    }

    public function test_resending_after_the_cooldown_invalidates_the_previous_code(): void
    {
        Mail::fake();
        $oldCode = $this->issueCode('keeper@example.com');
        $oldHash = EmailOtp::query()->where('email', 'keeper@example.com')->value('code_hash');
        session(['passwordless.email' => 'keeper@example.com']);
        $this->travel(61)->seconds();

        Livewire::test(Verify::class)
            ->call('resendCode')
            ->assertHasNoErrors();

        $newCode = $this->sentCodeTo('keeper@example.com');
        $newHash = EmailOtp::query()->where('email', 'keeper@example.com')->value('code_hash');

        $this->assertNotSame($oldHash, $newHash);
        $this->assertNotSame($oldCode, $newCode);

        Livewire::test(Verify::class)
            ->set('code', $oldCode)
            ->call('verifyCode')
            ->assertHasErrors('code');
    }

    public function test_correct_code_creates_an_account_and_a_persistent_browser_token(): void
    {
        Mail::fake();
        $code = $this->issueCode('new-keeper@example.com');
        session(['passwordless.email' => 'new-keeper@example.com']);

        Livewire::test(Verify::class)
            ->set('code', $code)
            ->call('verifyCode')
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'new-keeper@example.com')->firstOrFail();
        $token = BrowserToken::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(64, strlen($token->token_hash));
        $this->assertSame(now()->addDays(365)->timestamp, $token->expires_at->timestamp);
        $this->assertDatabaseMissing('email_otps', ['email' => 'new-keeper@example.com']);
    }

    public function test_correct_code_redirects_administrators_to_the_admin_dashboard(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);
        $code = $this->issueCode($user->email);
        session(['passwordless.email' => $user->email]);

        Livewire::test(Verify::class)
            ->set('code', $code)
            ->call('verifyCode')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_correct_code_authenticates_the_existing_normalized_account(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'keeper@example.com']);
        $code = $this->issueCode('KEEPER@example.com');
        session(['passwordless.email' => 'keeper@example.com']);

        Livewire::test(Verify::class)
            ->set('code', $code)
            ->call('verifyCode')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('browser_tokens', ['user_id' => $user->id]);
    }

    public function test_browser_token_restores_authentication_after_the_session_is_missing(): void
    {
        $user = User::factory()->create();
        $token = app(BrowserTokenService::class)->issue($user, 'Chrome on macOS');

        $cookieName = config('auth.browser_cookie_name');
        $this->withCookie($cookieName, $token)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(BrowserToken::query()->firstOrFail()->last_used_at);
    }

    public function test_missing_browser_cookie_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();
        $token = app(BrowserTokenService::class)->issue($user, null);
        $cookieName = config('auth.browser_cookie_name');

        $this->withCookie($cookieName, $token)
            ->get(route('dashboard'))
            ->assertOk();

        $this->withCookie($cookieName, '')
            ->get(route('dashboard'))
            ->assertRedirect(route('access'));

        $this->assertGuest();
    }

    public function test_browser_cookie_is_http_only_secure_lax_and_expires_after_one_year(): void
    {
        $this->travelTo(now()->startOfSecond());
        config(['session.secure' => true]);
        $user = User::factory()->create();
        $token = app(BrowserTokenService::class)->issue($user, null);
        $cookie = Cookie::queued(config('auth.browser_cookie_name'));

        $this->assertSame(64, strlen($token));
        $this->assertSame(now()->addDays(365)->timestamp, $cookie->getExpiresTime());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_expired_browser_token_does_not_restore_authentication(): void
    {
        $user = User::factory()->create();
        $token = app(BrowserTokenService::class)->issue($user, null);
        BrowserToken::query()->where('token_hash', hash('sha256', $token))->update([
            'expires_at' => now()->subSecond(),
        ]);

        $cookieName = config('auth.browser_cookie_name');
        $this->withCookie($cookieName, $token)
            ->get(route('dashboard'))
            ->assertRedirect(route('access'));

        $this->assertGuest();
    }

    public function test_logout_preserves_the_current_token_and_suppresses_automatic_restore(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $tokens = app(BrowserTokenService::class);
        $currentToken = $tokens->issue($user, 'Current browser');
        $otherRecord = $user->browserTokens()->create([
            'token_hash' => hash('sha256', 'other-browser-token'),
            'expires_at' => now()->addDays(365),
            'last_used_at' => now(),
            'user_agent' => 'Other browser',
        ]);
        $currentRecord = BrowserToken::query()->where('token_hash', hash('sha256', $currentToken))->firstOrFail();

        $this->withCookie($tokens->cookieName(), $currentToken)
            ->get(route('dashboard'))
            ->assertOk();

        $this->post(route('logout'))
            ->assertRedirect(route('access'))
            ->assertCookie($tokens->logoutSuppressionCookieName(), '1')
            ->assertCookie($tokens->cookieName(), $currentToken)
            ->assertCookieNotExpired($tokens->cookieName());

        $this->assertModelExists($currentRecord);
        $this->assertModelExists($otherRecord);
        $this->assertGuest();

        $this->withCookies([
            $tokens->cookieName() => $currentToken,
            $tokens->logoutSuppressionCookieName() => '1',
        ])->get(route('dashboard'))
            ->assertRedirect(route('access'));

        $this->assertGuest();

        Livewire::withCookies([
            $tokens->cookieName() => $currentToken,
            $tokens->logoutSuppressionCookieName() => '1',
        ])->test(Access::class)
            ->set('email', $user->email)
            ->call('sendCode')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertModelExists($currentRecord);
        Mail::assertSent(EmailVerificationCode::class, 0);
    }

    public function test_expired_trusted_token_falls_back_to_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'keeper@example.com']);
        $tokens = app(BrowserTokenService::class);
        $token = $tokens->issue($user, null);
        BrowserToken::query()->where('token_hash', hash('sha256', $token))->update([
            'expires_at' => now()->subSecond(),
        ]);
        Livewire::withCookies([
            $tokens->cookieName() => $token,
            $tokens->logoutSuppressionCookieName() => '1',
        ])->test(Access::class)
            ->set('email', 'keeper@example.com')
            ->call('sendCode')
            ->assertRedirect(route('verify'));

        Mail::assertSent(EmailVerificationCode::class, 1);
        $this->assertGuest();
    }

    public function test_revoked_trusted_token_falls_back_to_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'keeper@example.com']);
        $tokens = app(BrowserTokenService::class);
        $token = $tokens->issue($user, null);
        BrowserToken::query()->where('token_hash', hash('sha256', $token))->delete();
        Livewire::withCookies([
            $tokens->cookieName() => $token,
            $tokens->logoutSuppressionCookieName() => '1',
        ])->test(Access::class)
            ->set('email', 'keeper@example.com')
            ->call('sendCode')
            ->assertRedirect(route('verify'));

        Mail::assertSent(EmailVerificationCode::class, 1);
        $this->assertGuest();
    }

    public function test_token_for_another_account_cannot_authenticate_the_submitted_email(): void
    {
        Mail::fake();
        $tokenOwner = User::factory()->create(['email' => 'owner@example.com']);
        $submittedUser = User::factory()->create(['email' => 'keeper@example.com']);
        $tokens = app(BrowserTokenService::class);
        $token = $tokens->issue($tokenOwner, null);
        Livewire::withCookies([
            $tokens->cookieName() => $token,
            $tokens->logoutSuppressionCookieName() => '1',
        ])->test(Access::class)
            ->set('email', 'keeper@example.com')
            ->call('sendCode')
            ->assertRedirect(route('verify'));

        $this->assertGuest();
        $this->assertDatabaseHas('email_otps', ['email' => 'keeper@example.com']);
        $this->assertDatabaseMissing('email_otps', ['email' => $tokenOwner->email]);
        Mail::assertSent(
            EmailVerificationCode::class,
            fn (EmailVerificationCode $mail): bool => $mail->hasTo($submittedUser->email),
        );
    }

    public function test_private_pages_redirect_guests_to_the_access_page(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('access'));
    }

    public function test_records_and_livewire_actions_are_scoped_to_the_current_user(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $bird = Bird::factory()->create();
        $program = FeedingProgram::create([
            'name' => 'Private feeding plan',
            'recurrence_type' => 'daily',
            'starts_on' => today(),
        ]);

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser);

        $this->get(route('birds.show', $bird))
            ->assertNotFound();

        Livewire::test(FeedingProgramsIndex::class)
            ->call('deleteProgram', $program->id)
            ->assertNotFound();

        $this->assertDatabaseHas('feeding_programs', ['id' => $program->id]);
    }

    public function test_users_cannot_revoke_another_users_browser_token(): void
    {
        $owner = User::factory()->create();
        $token = app(BrowserTokenService::class)->issue($owner, 'Owner device');
        $browserToken = BrowserToken::query()->where('token_hash', hash('sha256', $token))->firstOrFail();
        $this->actingAs(User::factory()->create());

        Livewire::test(SettingsIndex::class)
            ->call('revokeDevice', $browserToken->id)
            ->assertNotFound();

        $this->assertModelExists($browserToken);
    }

    public function test_revoking_another_device_keeps_the_current_browser_authenticated(): void
    {
        $user = User::factory()->create();
        $tokens = app(BrowserTokenService::class);
        $currentToken = $tokens->issue($user, 'Current browser');
        $otherToken = $tokens->issue($user, 'Other browser');
        $otherDevice = BrowserToken::query()
            ->where('token_hash', hash('sha256', $otherToken))
            ->firstOrFail();
        $cookieName = config('auth.browser_cookie_name');

        $this->withCookie($cookieName, $currentToken)
            ->get(route('dashboard'))
            ->assertOk();

        Livewire::test(SettingsIndex::class)
            ->call('revokeDevice', $otherDevice->id)
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('browser_tokens', [
            'token_hash' => hash('sha256', $currentToken),
        ]);
        $this->assertDatabaseMissing('browser_tokens', [
            'token_hash' => hash('sha256', $otherToken),
        ]);
    }

    public function test_incubation_setting_overrides_are_private_to_their_owner(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)
            ->post(route('incubation-settings.store'), [
                'species' => 'Canary',
                'minimum_days' => 10,
                'maximum_days' => 11,
            ])
            ->assertRedirect(route('incubation-settings.index'));

        $this->assertDatabaseHas('incubation_settings', [
            'species' => 'Canary',
            'minimum_days' => 10,
            'user_id' => $owner->id,
            'is_global' => 0,
        ]);
        $this->assertSame(10, app(EggIncubationCalculator::class)->calculate('Canary', '2026-01-01')['minimum_incubation_days']);

        $this->actingAs(User::factory()->create());

        $this->assertSame(13, app(EggIncubationCalculator::class)->calculate('Canary', '2026-01-01')['minimum_incubation_days']);
    }

    private function issueCode(string $email): string
    {
        app(PasswordlessAuthenticationService::class)->sendCode($email, request());

        return $this->sentCodeTo(strtolower($email));
    }

    private function sentCodeTo(string $email): string
    {
        $code = null;

        Mail::assertSent(EmailVerificationCode::class, function (EmailVerificationCode $mail) use (&$code, $email): bool {
            if (! $mail->hasTo($email)) {
                return false;
            }

            $code = $mail->code;

            return preg_match('/\A\d{6}\z/', $code) === 1;
        });

        $this->assertIsString($code);

        return $code;
    }
}
