<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\GoogleAccountConfirmation;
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

    public function test_google_confirmation_allows_password_change_and_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['google_id' => 'google-subject'])->save();
        $this->actingAs($user);
        $this->post(route('google.confirm'))->assertRedirectContains('https://accounts.google.com/');
        $this->fakeGoogleUser($user->email);
        $this->get(route('google.callback', ['code' => 'test-code']))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas(GoogleAccountConfirmation::SESSION_KEY.'.user_id', $user->id);
        $this->get(route('profile.edit'))->assertOk()->assertSee('Identidade confirmada');

        $this->put(route('password.update'), ['password' => 'nova-senha', 'password_confirmation' => 'nova-senha'])
            ->assertSessionHasNoErrors()->assertSessionMissing(GoogleAccountConfirmation::SESSION_KEY);
        $this->delete(route('profile.destroy'))->assertSessionHasErrorsIn('userDeletion', 'password');
    }

    public function test_google_confirmation_refuses_a_different_google_account(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['google_id' => 'another-subject'])->save();
        $this->actingAs($user)->post(route('google.confirm'))->assertRedirectContains('https://accounts.google.com/');
        $this->fakeGoogleUser($user->email);

        $this->get(route('google.callback', ['code' => 'test-code']))
            ->assertRedirect(route('profile.edit'))->assertSessionHasErrors('google')
            ->assertSessionMissing(GoogleAccountConfirmation::SESSION_KEY);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_confirmation_allows_account_deletion_until_it_expires(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['google_id' => 'google-subject'])->save();
        $this->actingAs($user)->post(route('google.confirm'));
        $this->fakeGoogleUser($user->email);
        $this->get(route('google.callback', ['code' => 'test-code']))->assertRedirect(route('profile.edit'));

        $this->travel(6)->minutes();
        $this->delete(route('profile.destroy'))->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertModelExists($user);

        $this->post(route('google.confirm'));
        $this->get(route('google.callback', ['code' => 'test-code']))->assertRedirect(route('profile.edit'));
        $this->delete(route('profile.destroy'))->assertRedirect('/');
        $this->assertModelMissing($user);
        $this->assertGuest();
    }

    private function fakeGoogleUser(string $email, bool $verified = true): void
    {
        Socialite::fake('google', (new GoogleUser)
            ->setRaw(['email_verified' => $verified])
            ->map(['id' => 'google-subject', 'name' => 'Test User', 'email' => $email]));
    }
}
