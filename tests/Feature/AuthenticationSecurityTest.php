<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_and_login_form_is_public(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
    }

    public function test_valid_credentials_authenticate_and_regenerate_session(): void
    {
        $user = User::factory()->create(['password' => 'Correct-Horse-Battery-42']);
        $oldSessionId = session()->getId();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Correct-Horse-Battery-42',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertSame($user->auth_version, session('auth_version'));
    }

    public function test_invalid_and_inactive_credentials_have_the_same_generic_error(): void
    {
        $inactive = User::factory()->create([
            'is_active' => false,
            'password' => 'Correct-Horse-Battery-42',
        ]);

        $inactiveResponse = $this->from(route('login'))->post(route('login.store'), [
            'email' => $inactive->email,
            'password' => 'Correct-Horse-Battery-42',
        ]);
        $inactiveResponse->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $inactiveMessage = session('errors')->first('email');

        $unknownResponse = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'nobody@example.test',
            'password' => 'Correct-Horse-Battery-42',
        ]);
        $unknownResponse->assertSessionHasErrors('email');
        $this->assertSame($inactiveMessage, session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        RateLimiter::clear('login:ratelimit@example.test|127.0.0.1');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'ratelimit@example.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'ratelimit@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertSame(5, RateLimiter::attempts('login:ratelimit@example.test|127.0.0.1'));
    }

    public function test_logout_invalidates_session_and_refreshes_csrf_token(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->withSession(['auth_version' => $user->auth_version]);
        $csrfToken = session()->token();

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotSame($csrfToken, session()->token());
        $this->assertNull(session('auth_version'));
    }

    public function test_account_version_change_invalidates_an_existing_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth_version' => $user->auth_version]);
        $user->increment('auth_version');

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_factory_password_uses_laravels_password_hashing(): void
    {
        $user = User::factory()->create(['password' => 'plain-text-test-password']);

        $this->assertNotSame('plain-text-test-password', $user->password);
        $this->assertTrue(password_verify('plain-text-test-password', $user->password));
    }
}
