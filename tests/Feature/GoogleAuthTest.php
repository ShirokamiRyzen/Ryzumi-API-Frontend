<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function mockGoogleSocialiteUser(string $id, string $email, string $name = 'Google User'): void
{
    $socialiteUser = new SocialiteUser();
    $socialiteUser->id = $id;
    $socialiteUser->email = $email;
    $socialiteUser->name = $name;

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

    Socialite::shouldReceive('driver')
        ->with('google')
        ->once()
        ->andReturn($provider);
}

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);
});

it('logs in an existing user linked with google', function () {
    $user = User::factory()->create([
        'google_id' => 'google-123',
        'google_email' => 'dev@example.com',
        'password' => null,
    ]);

    mockGoogleSocialiteUser('google-123', 'dev@example.com');

    $response = $this->withSession(['google_auth_intent' => 'login'])
        ->get(route('auth.google.callback'));

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('blocks suspended user from logging in via google', function () {
    User::factory()->create([
        'google_id' => 'google-suspended',
        'google_email' => 'suspended@example.com',
        'is_suspended' => true,
        'suspended_note' => 'Violation of ToS',
    ]);

    mockGoogleSocialiteUser('google-suspended', 'suspended@example.com');

    $response = $this->withSession(['google_auth_intent' => 'login'])
        ->get(route('auth.google.callback'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('does not auto-login an unlinked existing email account via google', function () {
    User::factory()->create([
        'email' => 'existing@example.com',
        'google_id' => null,
    ]);

    mockGoogleSocialiteUser('google-999', 'existing@example.com');

    $response = $this->withSession(['google_auth_intent' => 'login'])
        ->get(route('auth.google.callback'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('google_error');
    $this->assertGuest();
});

it('redirects new google register user to register page with prefilled session', function () {
    mockGoogleSocialiteUser('google-new-1', 'newdev@example.com', 'New Dev');

    $response = $this->withSession(['google_auth_intent' => 'register'])
        ->get(route('auth.google.callback'));

    $response->assertRedirect(route('register'));
    $response->assertSessionHas('google_register', [
        'google_id' => 'google-new-1',
        'email' => 'newdev@example.com',
        'name' => 'New Dev',
    ]);
});

it('registers a user via google without password while keeping email unverified and enforcing google email', function () {
    Event::fake([Registered::class]);
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
    ]);

    session()->put('google_register', [
        'google_id' => 'google-reg-42',
        'email' => 'googleuser@example.com',
        'name' => 'Google User',
    ]);

    Livewire::test('auth.register')
        ->assertSet('isGoogleRegister', true)
        ->assertSet('email', 'googleuser@example.com')
        ->set('username', 'google_dev')
        ->set('email', 'tampered@example.com')
        ->set('phone', '081234567890')
        ->set('password', '')
        ->set('password_confirmation', '')
        ->set('turnstileResponse', 'valid-token')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $user = User::where('username', 'google_dev')->first();

    expect($user)->not->toBeNull();
    expect($user->email)->toBe('googleuser@example.com');
    expect($user->google_id)->toBe('google-reg-42');
    expect($user->google_email)->toBe('googleuser@example.com');
    expect($user->password)->toBeNull();
    expect($user->hasPassword())->toBeFalse();
    expect($user->email_verified_at)->toBeNull();

    Event::assertDispatched(Registered::class);
});

it('shows helpful error when passwordless google user tries password login', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
    ]);

    User::factory()->create([
        'username' => 'nopassuser',
        'email' => 'nopass@example.com',
        'google_id' => 'google-nopass',
        'password' => null,
    ]);

    Livewire::test('auth.login')
        ->set('login', 'nopassuser')
        ->set('password', 'anypassword')
        ->set('turnstileResponse', 'valid-token')
        ->call('submit')
        ->assertHasErrors('login');

    $this->assertGuest();
});

it('warns passwordless user in profile, blocks google unbind until password is set, then allows unbind', function () {
    $user = User::factory()->create([
        'google_id' => 'google-bind-1',
        'google_email' => 'linked@example.com',
        'password' => null,
    ]);

    $this->actingAs($user);

    // 1. Cannot unbind without password, and warning is shown
    Livewire::test('dashboards.profile')
        ->assertSee(__('Password Not Set'))
        ->assertSee(__('You must set a password first before unbinding your Google account.'))
        ->call('unbindGoogle')
        ->assertSet('hasGoogleLinked', true);

    expect($user->fresh()->google_id)->toBe('google-bind-1');

    // 2. Can set password without current_password
    Livewire::test('dashboards.profile')
        ->set('new_password', 'secret1234')
        ->set('new_password_confirmation', 'secret1234')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('hasPassword', true);

    expect($user->fresh()->hasPassword())->toBeTrue();
    expect(Hash::check('secret1234', $user->fresh()->password))->toBeTrue();

    // 3. Now can unbind Google account
    Livewire::test('dashboards.profile')
        ->assertDontSee(__('Password Not Set'))
        ->call('unbindGoogle')
        ->assertSet('hasGoogleLinked', false);

    expect($user->fresh()->google_id)->toBeNull();
    expect($user->fresh()->google_email)->toBeNull();
});

it('binds google account from profile and rejects already-linked google accounts', function () {
    $user = User::factory()->create([
        'google_id' => null,
        'google_email' => null,
    ]);

    $otherUser = User::factory()->create([
        'google_id' => 'google-taken',
        'google_email' => 'taken@example.com',
    ]);

    // Reject already linked Google ID
    mockGoogleSocialiteUser('google-taken', 'taken@example.com');

    $this->actingAs($user)
        ->withSession(['google_auth_intent' => 'bind'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('dashboard.profile'))
        ->assertSessionHas('google_error');

    expect($user->fresh()->google_id)->toBeNull();

    // Allow linking unused Google ID
    mockGoogleSocialiteUser('google-fresh-bind', 'fresh@example.com');

    $this->actingAs($user)
        ->withSession(['google_auth_intent' => 'bind'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('dashboard.profile'))
        ->assertSessionHas('google_success');

    expect($user->fresh()->google_id)->toBe('google-fresh-bind');
    expect($user->fresh()->google_email)->toBe('fresh@example.com');
});
