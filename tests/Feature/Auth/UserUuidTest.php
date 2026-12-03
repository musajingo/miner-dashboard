<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('a new user gets a UUIDv7 id', function () {
    $user = User::factory()->create();

    expect(Str::isUuid($user->id, 7))->toBeTrue();
});

test('user ids sort in creation order', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    expect(strcmp($first->id, $second->id))->toBeLessThan(0);
});

test('a registered user gets a UUIDv7 id', function () {
    $this->post(route('register.store'), [
        'name' => 'Musa',
        'email' => 'musa@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'musa@example.com')->firstOrFail();

    expect(Str::isUuid($user->id, 7))->toBeTrue();
});

test('the session row stores the uuid user id', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();

    DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => '',
        'last_activity' => time(),
    ]);

    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeTrue();
});
