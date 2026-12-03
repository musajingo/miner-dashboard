<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

/**
 * The code an authenticator app would show right now for this user.
 */
function currentTwoFactorCode(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));
}

/**
 * Pass the password step, leaving the user on the two-factor challenge.
 */
function passPasswordStep(User $user): void
{
    test()->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));
}

test('a valid authenticator code logs the user in', function () {
    $user = User::factory()->withTwoFactor()->create();
    passPasswordStep($user);

    $this->post(route('two-factor.login.store'), ['code' => currentTwoFactorCode($user)])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('a wrong authenticator code is rejected', function () {
    $user = User::factory()->withTwoFactor()->create();
    passPasswordStep($user);

    $validCode = (int) currentTwoFactorCode($user);
    $wrongCode = sprintf('%06d', ($validCode + 500000) % 1000000);

    $this->post(route('two-factor.login.store'), ['code' => $wrongCode])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('an authenticator code cannot be used twice', function () {
    $user = User::factory()->withTwoFactor()->create();
    $code = currentTwoFactorCode($user);

    passPasswordStep($user);
    $this->post(route('two-factor.login.store'), ['code' => $code]);
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'));

    passPasswordStep($user);
    $this->post(route('two-factor.login.store'), ['code' => $code])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('a recovery code works only once', function () {
    $user = User::factory()->withTwoFactor()->create();
    $recoveryCode = $user->recoveryCodes()[0];

    passPasswordStep($user);
    $this->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode]);
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'));

    passPasswordStep($user);
    $this->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode])
        ->assertSessionHasErrors('recovery_code');

    $this->assertGuest();
});

test('login is blocked after 5 attempts in a minute', function () {
    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertTooManyRequests();

    $this->assertGuest();
});

test('the two-factor challenge is blocked after 5 attempts in a minute', function () {
    $user = User::factory()->withTwoFactor()->create();
    passPasswordStep($user);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post(route('two-factor.login.store'), ['code' => '000000']);
    }

    $this->post(route('two-factor.login.store'), ['code' => currentTwoFactorCode($user)])
        ->assertTooManyRequests();

    $this->assertGuest();
});

test('the two-factor secret and recovery codes are encrypted in the database', function () {
    $user = User::factory()->withTwoFactor()->create();

    $row = DB::table('users')->where('id', $user->id)->first();

    expect(decrypt($row->two_factor_secret))->toMatch('/^[A-Z2-7]{16,}$/')
        ->and($row->two_factor_secret)->not->toBe(decrypt($row->two_factor_secret))
        ->and($row->two_factor_recovery_codes)->not->toContain($user->recoveryCodes()[0]);
});
