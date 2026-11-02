<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_instead_of_automatically_authenticated(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_uses_valid_credentials_and_regenerates_session(): void
    {
        $user = User::factory()->create(['password' => 'Correct-Horse-Battery-42']);
        $sessionId = session()->getId();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Correct-Horse-Battery-42',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertSame($user->auth_version, session('auth_version'));
    }

    public function test_invalid_and_inactive_credentials_produce_the_same_error(): void
    {
        $inactive = User::factory()->create([
            'is_active' => false,
            'password' => 'Correct-Horse-Battery-42',
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $inactive->email,
            'password' => 'Correct-Horse-Battery-42',
        ])->assertSessionHasErrors('email');
        $inactiveMessage = session('errors')->first('email');

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'unknown@example.test',
            'password' => 'Correct-Horse-Battery-42',
        ])->assertSessionHasErrors('email');

        $this->assertSame($inactiveMessage, session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $email = 'throttle@example.test';
        $key = 'login:'.hash('sha256', $email.'|127.0.0.1');
        RateLimiter::clear($key);

        foreach (range(1, 5) as $_) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => $email,
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => $email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertSame(5, RateLimiter::attempts($key));
    }

    public function test_remember_me_issues_a_recaller_and_survives_missing_session_marker(): void
    {
        $user = User::factory()->create(['password' => 'Correct-Horse-Battery-42']);
        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Correct-Horse-Battery-42',
            'remember' => true,
        ]);

        $recallerCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_'));
        $this->assertNotNull($recallerCookie, 'Remember Me should issue a persistent recaller cookie.');
        $this->assertNotEmpty($user->fresh()->getRememberToken());

        // Laravel's recaller restoration creates an authenticated session without
        // our session marker; middleware initializes it from the DB-backed version.
        $this->actingAs($user)->withSession(['auth_version' => null])->get('/dashboard')->assertOk();
        $this->assertSame($user->auth_version, session('auth_version'));
    }

    public function test_logout_invalidates_session_and_regenerates_csrf_token(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth_version' => $user->auth_version]);
        $csrfToken = session()->token();

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull(session('auth_version'));
        $this->assertNotSame($csrfToken, session()->token());
    }

    public function test_database_version_and_remember_token_rotation_revoke_prior_authentication(): void
    {
        $user = User::factory()->create();
        $rememberToken = $user->getRememberToken();
        $this->actingAs($user)->withSession(['auth_version' => $user->auth_version]);

        $user->increment('auth_version');
        $user->setRememberToken(str()->random(60));
        $user->save();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($rememberToken, $user->fresh()->getRememberToken());
    }
}
