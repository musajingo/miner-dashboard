<?php

use App\Models\Miner;
use App\Models\MinerChangeLog;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/**
 * Send one pool change as the miner's owner, using a different port each time so it's a real change.
 */
function changePoolToPort(Miner $miner, int $port): TestResponse
{
    return test()->actingAs($miner->user)
        ->patch(route('miners.pool.update', $miner), [
            'pool_url' => "stratum+tcp://pool.example.com:{$port}",
            'worker_name' => 'owner.rig01',
        ]);
}

function minerForRateLimit(): Miner
{
    return Miner::factory()
        ->for(User::factory()->withTwoFactor())
        ->create(['pool_url' => 'stratum+tcp://pool.example.com:3000', 'worker_name' => 'owner.rig01']);
}

test('5 pool changes in a minute are allowed, the 6th is blocked', function () {
    $miner = minerForRateLimit();

    foreach ([3001, 3002, 3003, 3004, 3005] as $port) {
        changePoolToPort($miner, $port)->assertRedirect(route('miners.index'));
    }

    changePoolToPort($miner, 3006)->assertTooManyRequests();

    expect($miner->fresh()->pool_url)->toBe('stratum+tcp://pool.example.com:3005')
        ->and(MinerChangeLog::count())->toBe(5);
});

test('the limit is per user, so one user hitting it does not block another', function () {
    $busyMiner = minerForRateLimit();
    $otherMiner = minerForRateLimit();

    foreach ([3001, 3002, 3003, 3004, 3005, 3006] as $port) {
        changePoolToPort($busyMiner, $port);
    }

    changePoolToPort($otherMiner, 4001)->assertRedirect(route('miners.index'));

    expect($otherMiner->fresh()->pool_url)->toBe('stratum+tcp://pool.example.com:4001');
});

test('the limit resets after a minute', function () {
    $miner = minerForRateLimit();

    foreach ([3001, 3002, 3003, 3004, 3005] as $port) {
        changePoolToPort($miner, $port);
    }

    $this->travel(61)->seconds();

    changePoolToPort($miner, 3006)->assertRedirect(route('miners.index'));
});
