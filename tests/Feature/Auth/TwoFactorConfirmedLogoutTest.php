<?php

use App\Livewire\Settings\Security;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;
use Livewire\Livewire;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    config(['session.driver' => 'database']);
});

/**
 * Store a session row as if the user were logged in on another device.
 */
function storeSessionRow(string $sessionId, User $user): void
{
    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $user->id,
        'ip_address' => '198.51.100.7',
        'user_agent' => 'Other device',
        'payload' => base64_encode(serialize([])),
        'last_activity' => time(),
    ]);
}

/**
 * Confirm 2FA for a user who has scanned the QR code but not yet typed a code.
 */
function confirmTwoFactor(User $user): void
{
    test()->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.confirm'), ['code' => currentTwoFactorCode($user)])
        ->assertSessionHasNoErrors();
}

test('confirming 2FA logs out the user\'s other sessions', function () {
    $user = User::factory()->withTwoFactor()->create(['two_factor_confirmed_at' => null]);
    storeSessionRow('users-laptop-session', $user);

    confirmTwoFactor($user);

    expect(DB::table('sessions')->where('id', 'users-laptop-session')->exists())->toBeFalse();
});

test('confirming 2FA leaves other users\' sessions alone', function () {
    $user = User::factory()->withTwoFactor()->create(['two_factor_confirmed_at' => null]);
    $someoneElse = User::factory()->create();
    storeSessionRow('someone-elses-session', $someoneElse);

    confirmTwoFactor($user);

    expect(DB::table('sessions')->where('id', 'someone-elses-session')->exists())->toBeTrue();
});

test('confirming 2FA keeps the current session logged in with a new session id', function () {
    $user = User::factory()->withTwoFactor()->create(['two_factor_confirmed_at' => null]);
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    $oldSessionId = session()->getId();

    // Send the session cookie, like a browser would, so the request keeps the same session.
    $this->withCookie(config('session.cookie'), $oldSessionId)
        ->post(route('two-factor.confirm'), ['code' => currentTwoFactorCode($user)])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($oldSessionId);
});

test('confirming 2FA invalidates remember-me logins on other devices', function () {
    $user = User::factory()->withTwoFactor()->create([
        'two_factor_confirmed_at' => null,
        'remember_token' => 'token-saved-on-another-device',
    ]);

    confirmTwoFactor($user);

    expect($user->fresh()->remember_token)->not->toBe('token-saved-on-another-device');
});

test('turning on 2FA from the security settings page also logs out other sessions', function () {
    $user = User::factory()->create();
    storeSessionRow('users-laptop-session', $user);

    $component = Livewire::actingAs($user)->test(Security::class)->call('enable');

    $component->set('code', currentTwoFactorCode($user->fresh()))
        ->call('confirmTwoFactor')
        ->assertHasNoErrors();

    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'users-laptop-session')->exists())->toBeFalse();
});
