<?php

use App\Models\Miner;
use App\Models\MinerChangeLog;
use App\Models\User;
use Illuminate\Support\Str;

const OLD_POOL = 'stratum+tcp://old.pool.com:3333';
const NEW_POOL = 'stratum+ssl://new.pool.com:443';

/**
 * A miner owned by a user who has 2FA, as every miner owner must.
 */
function minerOwnedByUserWithTwoFactor(): Miner
{
    return Miner::factory()
        ->for(User::factory()->withTwoFactor())
        ->create(['pool_url' => OLD_POOL, 'worker_name' => 'owner.rig01']);
}

test('a user cannot change another user\'s miner', function () {
    $miner = minerOwnedByUserWithTwoFactor();
    $attacker = User::factory()->withTwoFactor()->create();

    $this->actingAs($attacker)
        ->patch(route('miners.pool.update', $miner), [
            'pool_url' => 'stratum+tcp://attacker.pool.com:3333',
            'worker_name' => 'attacker.rig01',
        ])
        ->assertForbidden();

    expect($miner->fresh())
        ->pool_url->toBe(OLD_POOL)
        ->worker_name->toBe('owner.rig01');

    expect(MinerChangeLog::count())->toBe(0);
});

test('another user gets 403 even when sending invalid data', function () {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->patch(route('miners.pool.update', $miner), ['pool_url' => 'not-a-url'])
        ->assertForbidden();
});

test('another user cannot open the change pool page', function () {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('miners.pool.edit', $miner))
        ->assertForbidden();
});

test('the owner can open the change pool page', function () {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->actingAs($miner->user)
        ->get(route('miners.pool.edit', $miner))
        ->assertOk()
        ->assertSee(OLD_POOL);
});

test('the owner can change the pool URL and worker name', function () {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->actingAs($miner->user)
        ->patch(route('miners.pool.update', $miner), [
            'pool_url' => NEW_POOL,
            'worker_name' => 'owner.rig01b',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('miners.index'));

    expect($miner->fresh())
        ->pool_url->toBe(NEW_POOL)
        ->worker_name->toBe('owner.rig01b');
});

test('only the pool URL and worker name can be changed through this form', function () {
    $miner = minerOwnedByUserWithTwoFactor();
    $original = $miner->only(['user_id', 'name', 'ip_address']);

    $this->actingAs($miner->user)
        ->patch(route('miners.pool.update', $miner), [
            'pool_url' => NEW_POOL,
            'worker_name' => 'owner.rig01',
            'user_id' => User::factory()->create()->id,
            'name' => 'Renamed',
            'ip_address' => '10.9.9.9',
        ])
        ->assertSessionHasNoErrors();

    expect($miner->fresh()->only(['user_id', 'name', 'ip_address']))->toBe($original);
});

test('an invalid pool URL is rejected and nothing changes', function (string $poolUrl) {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->actingAs($miner->user)
        ->from(route('miners.pool.edit', $miner))
        ->patch(route('miners.pool.update', $miner), [
            'pool_url' => $poolUrl,
            'worker_name' => 'owner.rig01',
        ])
        ->assertRedirect(route('miners.pool.edit', $miner))
        ->assertSessionHasErrors('pool_url');

    expect($miner->fresh()->pool_url)->toBe(OLD_POOL);
})->with([
    'http scheme' => 'http://new.pool.com:3333',
    'no port' => 'stratum+tcp://new.pool.com',
    'empty' => '',
]);

test('an invalid worker name is rejected', function () {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->actingAs($miner->user)
        ->patch(route('miners.pool.update', $miner), [
            'pool_url' => NEW_POOL,
            'worker_name' => 'rig 01!',
        ])
        ->assertSessionHasErrors('worker_name');

    expect($miner->fresh()->pool_url)->toBe(OLD_POOL);
});

test('a guest is sent to login and nothing changes', function () {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->patch(route('miners.pool.update', $miner), ['pool_url' => NEW_POOL, 'worker_name' => 'x'])
        ->assertRedirect(route('login'));

    expect($miner->fresh()->pool_url)->toBe(OLD_POOL);
});

test('an unknown miner id gives 404', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->patch(route('miners.pool.update', (string) Str::uuid7()), ['pool_url' => NEW_POOL, 'worker_name' => 'x'])
        ->assertNotFound();
});

test('a miner id that is not a UUID gives 404', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get('/miners/12345/pool')
        ->assertNotFound();
});

test('the miners list links to the change pool page', function () {
    $miner = minerOwnedByUserWithTwoFactor();

    $this->actingAs($miner->user)
        ->get(route('miners.index'))
        ->assertSee(route('miners.pool.edit', $miner));
});
