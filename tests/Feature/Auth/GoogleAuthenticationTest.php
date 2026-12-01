<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => [
            'client_id' => 'test-client',
            'client_secret' => 'test-secret',
            'redirect' => 'http://localhost/auth/google/callback',
        ]]);
    }

    public function test_google_redirect_uses_session_state_and_pkce(): void
    {
        $response = $this->get(route('google.redirect'));
        $response->assertRedirectContains('https://accounts.google.com/');

        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['state']);
        $response->assertSessionHas('state', $query['state']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertNotEmpty($query['code_challenge']);
    }

    public function test_callback_rejects_invalid_state(): void
    {
        $this->withSession(['state' => 'expected-state'])
            ->get(route('google.callback', ['code' => 'test-code', 'state' => 'incorrect-state']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_verified_google_user_can_register_and_sign_in_by_google_id(): void
    {
        $this->fakeGoogleUser('person@example.com');
        $this->get(route('google.callback', ['code' => 'test-code']))
            ->assertRedirect(route('dashboard'));

        $user = User::where('google_id', 'google-subject')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);

        $this->post(route('logout'));
        $this->fakeGoogleUser('updated@example.com');
        $this->get(route('google.callback', ['code' => 'test-code']))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_cannot_take_over_an_existing_password_account(): void
    {
        $user = User::factory()->create(['email' => 'Person@example.com']);
        $this->fakeGoogleUser('person@example.com');

        $this->get(route('google.callback', ['code' => 'test-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_unverified_google_email_cannot_create_an_account(): void
    {
        $this->fakeGoogleUser('person@example.com', verified: false);

        $this->get(route('google.callback', ['code' => 'test-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    private function fakeGoogleUser(string $email, bool $verified = true): void
    {
        Socialite::fake('google', (new GoogleUser)
            ->setRaw(['email_verified' => $verified])
            ->map(['id' => 'google-subject', 'name' => 'Test User', 'email' => $email]));
    }
}
