<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\MagicLoginLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_with_password(): void
    {
        $this->post('/register', [
            'name' => 'Ada Runner',
            'email' => 'Ada@Example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('settings.edit'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'a@b.test', 'password' => 'secret-pass']);

        $this->post('/login', ['email' => 'a@b.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'a@b.test', 'password' => 'secret-pass'])->assertRedirect(route('feed'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('feed'));
        $this->assertGuest();
    }

    public function test_magic_link_creates_account_and_is_single_use(): void
    {
        Notification::fake();

        $this->post('/login/link', ['email' => 'new@person.test'])->assertSessionHas('status');

        $url = null;
        Notification::assertSentOnDemand(MagicLoginLink::class, function (MagicLoginLink $n) use (&$url) {
            $url = $n->url;

            return true;
        });

        $this->get($url)->assertRedirect(route('settings.edit'));
        $user = User::where('email', 'new@person.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);

        $this->post('/logout');
        $this->get($url)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_magic_link_expires(): void
    {
        Notification::fake();
        $this->post('/login/link', ['email' => 'late@person.test']);
        $url = null;
        Notification::assertSentOnDemand(MagicLoginLink::class, function ($n) use (&$url) {
            $url = $n->url;

            return true;
        });

        $this->travel(21)->minutes();
        $this->get($url)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_google_sign_in_links_existing_account_by_email(): void
    {
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $existing = User::factory()->create(['email' => 'g@person.test']);

        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-123');
        $googleUser->shouldReceive('getEmail')->andReturn('G@person.test');
        $googleUser->shouldReceive('getName')->andReturn('G Person');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://example.com/a.png');
        Socialite::shouldReceive('driver->user')->andReturn($googleUser);

        $this->get('/auth/google/callback')->assertRedirect(route('feed'));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame('google-123', $existing->fresh()->google_id);
    }

    public function test_google_routes_hidden_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Continue with Google');
    }
}
