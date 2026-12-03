<?php

use App\Models\User;

test('a guest is sent to login', function () {
    $this->get(route('miners.index'))
        ->assertRedirect(route('login'));
});

test('a user without 2FA is sent to the security settings with a notice', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('miners.index'))
        ->assertRedirect(route('security.edit'))
        ->assertSessionHas('two_factor.notice');
});

test('a user who started but never confirmed 2FA is also sent away', function () {
    $user = User::factory()->withTwoFactor()->create(['two_factor_confirmed_at' => null]);

    $this->actingAs($user)
        ->get(route('miners.index'))
        ->assertRedirect(route('security.edit'));
});

test('a user with confirmed 2FA can open the miners page', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->get(route('miners.index'))
        ->assertOk()
        ->assertSee('Miners');
});

test('the security page shows the 2FA notice once', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('miners.index'));

    $this->get(route('security.edit'))
        ->assertOk()
        ->assertSee('Enable 2FA to manage miners.');

    $this->get(route('security.edit'))
        ->assertOk()
        ->assertDontSee('Enable 2FA to manage miners.');
});
