<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

test('passkeys are turned off in fortify', function () {
    expect(Features::enabled(Features::passkeys()))->toBeFalse();
});

test('passkey routes are not registered', function (string $routeName) {
    expect(Route::has($routeName))->toBeFalse();
})->with([
    'passkey.login',
    'passkey.login-options',
    'passkey.confirm',
    'passkey.confirm-options',
    'passkey.store',
    'passkey.registration-options',
    'passkey.destroy',
    'well-known.passkeys',
]);

test('login page does not offer passkey sign in', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Sign in with a passkey');
});

test('confirm password page does not offer passkey confirmation', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertDontSee('Confirm with passkey');
});
