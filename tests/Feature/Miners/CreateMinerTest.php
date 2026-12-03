<?php

use App\Http\Middleware\EnsureTwoFactorEnabled;
use App\Livewire\Miners\Create;
use App\Models\Miner;
use App\Models\User;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Livewire\Livewire;

/**
 * @return array{name: string, ip_address: string, pool_url: string, worker_name: string}
 */
function validMinerInput(): array
{
    return [
        'name' => 'Rig 01',
        'ip_address' => '10.0.1.25',
        'pool_url' => 'stratum+tcp://btc.pool.com:3333',
        'worker_name' => 'musa.rig01',
    ];
}

test('the add miner page opens for a user with 2FA', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('miners.create'))
        ->assertOk()
        ->assertSee('Add miner');
});

test('a user can add a miner and it belongs to them', function () {
    $user = User::factory()->withTwoFactor()->create();

    Livewire::actingAs($user)
        ->test(Create::class)
        ->fill(validMinerInput())
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('miners.index'));

    $miner = Miner::sole();

    expect($miner->user_id)->toBe($user->id)
        ->and($miner->only(['name', 'ip_address', 'pool_url', 'worker_name']))->toBe(validMinerInput());
});

test('surrounding spaces are trimmed before saving', function () {
    $user = User::factory()->withTwoFactor()->create();

    Livewire::actingAs($user)
        ->test(Create::class)
        ->fill([
            'name' => '  Rig 01 ',
            'ip_address' => ' 10.0.1.25 ',
            'pool_url' => ' stratum+tcp://btc.pool.com:3333 ',
            'worker_name' => ' musa.rig01 ',
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect(Miner::sole()->only(['name', 'ip_address', 'pool_url', 'worker_name']))->toBe(validMinerInput());
});

test('invalid input is rejected and nothing is saved', function (string $field, mixed $value) {
    $user = User::factory()->withTwoFactor()->create();

    Livewire::actingAs($user)
        ->test(Create::class)
        ->fill([...validMinerInput(), $field => $value])
        ->call('save')
        ->assertHasErrors($field);

    expect(Miner::count())->toBe(0);
})->with([
    'empty name' => ['name', ''],
    'name over 100 characters' => ['name', str_repeat('a', 101)],
    'impossible IP' => ['ip_address', '999.1.1.1'],
    'hostname instead of IP' => ['ip_address', 'rig01.local'],
    'http pool URL' => ['pool_url', 'http://btc.pool.com:3333'],
    'pool URL without port' => ['pool_url', 'stratum+tcp://btc.pool.com'],
    'worker name with space and symbol' => ['worker_name', 'rig 01!'],
    'empty worker name' => ['worker_name', ''],
    'worker name over 100 characters' => ['worker_name', str_repeat('a', 101)],
]);

test('a user without 2FA cannot add a miner', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Create::class)
        ->assertForbidden();

    expect(Miner::count())->toBe(0);
});

test('Livewire re-checks email verification and 2FA on every action, not only on page load', function () {
    expect(Livewire::getPersistentMiddleware())
        ->toContain(EnsureEmailIsVerified::class)
        ->toContain(EnsureTwoFactorEnabled::class);
});
