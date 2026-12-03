<?php

use App\Models\Miner;
use App\Models\MinerChangeLog;
use App\Models\User;

/**
 * A miner with known pool settings, owned by a user with 2FA.
 */
function minerForChangeLog(): Miner
{
    return Miner::factory()
        ->for(User::factory()->withTwoFactor())
        ->create([
            'pool_url' => 'stratum+tcp://old.pool.com:3333',
            'worker_name' => 'owner.rig01',
        ]);
}

/**
 * Submit the change pool form as the miner's owner, from a known IP address.
 *
 * @param  array<string, string>  $input
 */
function changePoolAsOwner(Miner $miner, array $input): void
{
    test()->actingAs($miner->user)
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->patch(route('miners.pool.update', $miner), $input)
        ->assertSessionHasNoErrors();
}

test('changing the pool URL and worker name writes one log row per field', function () {
    $miner = minerForChangeLog();

    changePoolAsOwner($miner, [
        'pool_url' => 'stratum+ssl://new.pool.com:443',
        'worker_name' => 'owner.rig01b',
    ]);

    $logs = MinerChangeLog::query()->orderBy('field')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs->map->only(['miner_id', 'changed_by', 'field', 'old_value', 'new_value', 'ip_address'])->all())->toBe([
            [
                'miner_id' => $miner->id,
                'changed_by' => $miner->user_id,
                'field' => 'pool_url',
                'old_value' => 'stratum+tcp://old.pool.com:3333',
                'new_value' => 'stratum+ssl://new.pool.com:443',
                'ip_address' => '203.0.113.9',
            ],
            [
                'miner_id' => $miner->id,
                'changed_by' => $miner->user_id,
                'field' => 'worker_name',
                'old_value' => 'owner.rig01',
                'new_value' => 'owner.rig01b',
                'ip_address' => '203.0.113.9',
            ],
        ])
        ->and($logs->every(fn (MinerChangeLog $log) => $log->created_at !== null))->toBeTrue();
});

test('changing only the pool URL writes one log row', function () {
    $miner = minerForChangeLog();

    changePoolAsOwner($miner, [
        'pool_url' => 'stratum+ssl://new.pool.com:443',
        'worker_name' => 'owner.rig01',
    ]);

    expect(MinerChangeLog::sole()->field)->toBe('pool_url');
});

test('saving the same values writes no log rows', function () {
    $miner = minerForChangeLog();

    changePoolAsOwner($miner, [
        'pool_url' => 'stratum+tcp://old.pool.com:3333',
        'worker_name' => 'owner.rig01',
    ]);

    expect(MinerChangeLog::count())->toBe(0);
});

test('a rejected change writes no log rows', function () {
    $miner = minerForChangeLog();

    $this->actingAs($miner->user)
        ->patch(route('miners.pool.update', $miner), [
            'pool_url' => 'http://new.pool.com:3333',
            'worker_name' => 'owner.rig01b',
        ])
        ->assertSessionHasErrors('pool_url');

    expect(MinerChangeLog::count())->toBe(0);
});

test('a miner\'s change log lists its changes', function () {
    $miner = minerForChangeLog();

    changePoolAsOwner($miner, ['pool_url' => 'stratum+ssl://new.pool.com:443', 'worker_name' => 'owner.rig01']);

    expect($miner->changeLogs)->toHaveCount(1)
        ->and($miner->changeLogs->first()->changedBy->is($miner->user))->toBeTrue();
});

test('log rows cannot be edited', function () {
    $miner = minerForChangeLog();
    changePoolAsOwner($miner, ['pool_url' => 'stratum+ssl://new.pool.com:443', 'worker_name' => 'owner.rig01']);

    expect(fn () => MinerChangeLog::sole()->update(['new_value' => 'stratum+tcp://hidden.pool.com:3333']))
        ->toThrow(LogicException::class);

    expect(MinerChangeLog::sole()->new_value)->toBe('stratum+ssl://new.pool.com:443');
});

test('log rows cannot be deleted', function () {
    $miner = minerForChangeLog();
    changePoolAsOwner($miner, ['pool_url' => 'stratum+ssl://new.pool.com:443', 'worker_name' => 'owner.rig01']);

    expect(fn () => MinerChangeLog::sole()->delete())->toThrow(LogicException::class);

    expect(MinerChangeLog::count())->toBe(1);
});

test('log rows stay when the miner is deleted', function () {
    $miner = minerForChangeLog();
    changePoolAsOwner($miner, ['pool_url' => 'stratum+ssl://new.pool.com:443', 'worker_name' => 'owner.rig01']);

    $miner->delete();

    expect(MinerChangeLog::sole())
        ->miner_id->toBeNull()
        ->changed_by->not->toBeNull();
});

test('log rows stay when the user is deleted', function () {
    $miner = minerForChangeLog();
    changePoolAsOwner($miner, ['pool_url' => 'stratum+ssl://new.pool.com:443', 'worker_name' => 'owner.rig01']);

    $miner->user->delete();

    expect(MinerChangeLog::sole())
        ->changed_by->toBeNull()
        ->new_value->toBe('stratum+ssl://new.pool.com:443');
});
