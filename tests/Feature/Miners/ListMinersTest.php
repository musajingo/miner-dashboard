<?php

use App\Models\Miner;
use App\Models\User;

test('the list shows my miners and not other people\'s', function () {
    $me = User::factory()->withTwoFactor()->create();
    $someoneElse = User::factory()->create();

    Miner::factory()->for($me)->create(['name' => 'My Rig', 'pool_url' => 'stratum+tcp://mine.pool.com:3333']);
    Miner::factory()->for($someoneElse)->create(['name' => 'Their Rig', 'pool_url' => 'stratum+tcp://theirs.pool.com:3333']);

    $this->actingAs($me)
        ->get(route('miners.index'))
        ->assertOk()
        ->assertSee('My Rig')
        ->assertSee('stratum+tcp://mine.pool.com:3333')
        ->assertDontSee('Their Rig')
        ->assertDontSee('theirs.pool.com');
});

test('the list shows a friendly message when I have no miners', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('miners.index'))
        ->assertOk()
        ->assertSee('No miners yet');
});

test('the sidebar links to the miners page', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('miners.index'));
});
