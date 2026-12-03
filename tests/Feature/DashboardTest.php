<?php

use App\Livewire\Dashboard;
use App\Models\Miner;
use App\Models\MinerChangeLog;
use App\Models\User;
use Livewire\Livewire;

/**
 * Write a change log row for a miner, as if its owner changed the pool.
 */
function logPoolChange(Miner $miner, string $old, string $new): MinerChangeLog
{
    return $miner->changeLogs()->create([
        'changed_by' => $miner->user_id,
        'field' => 'pool_url',
        'old_value' => $old,
        'new_value' => $new,
        'ip_address' => '203.0.113.9',
    ]);
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('it counts own miners and own pool changes from the last 7 days', function () {
    $user = User::factory()->withTwoFactor()->create();
    [$first, $second] = Miner::factory()->for($user)->count(2)->create();

    $this->travel(-10)->days();
    logPoolChange($first, 'stratum+tcp://a.com:1', 'stratum+tcp://b.com:1');
    $this->travelBack();

    logPoolChange($first, 'stratum+tcp://b.com:1', 'stratum+tcp://c.com:1');
    logPoolChange($second, 'stratum+tcp://d.com:1', 'stratum+tcp://e.com:1');

    $stranger = Miner::factory()->for(User::factory()->withTwoFactor())->create();
    logPoolChange($stranger, 'stratum+tcp://x.com:1', 'stratum+tcp://y.com:1');

    $dashboard = Livewire::actingAs($user)->test(Dashboard::class)->instance();

    expect($dashboard->minerCount)->toBe(2)
        ->and($dashboard->changesThisWeek)->toBe(2);
});

test('recent changes show the latest 5 changes to own miners, newest first', function () {
    $user = User::factory()->withTwoFactor()->create();
    $miner = Miner::factory()->for($user)->create(['name' => 'Rig Alpha']);

    foreach (range(1, 6) as $hour) {
        $this->travelTo(now()->startOfDay()->addHours($hour));
        logPoolChange($miner, "stratum+tcp://old{$hour}.com:3333", "stratum+tcp://new{$hour}.com:3333");
    }
    $this->travelBack();

    $stranger = Miner::factory()->for(User::factory()->withTwoFactor())->create(['name' => 'Stranger Rig']);
    logPoolChange($stranger, 'stratum+tcp://secret-old.com:1', 'stratum+tcp://secret-new.com:1');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'new6.com', 'new5.com', 'new4.com', 'new3.com', 'new2.com',
        ])
        ->assertDontSee('new1.com')
        ->assertDontSee('Stranger Rig')
        ->assertDontSee('secret-new.com');
});

test('a recent change shows the miner, old value, new value and IP', function () {
    $user = User::factory()->withTwoFactor()->create();
    $miner = Miner::factory()->for($user)->create(['name' => 'Rig Alpha']);
    logPoolChange($miner, 'stratum+tcp://old.pool.com:3333', 'stratum+ssl://new.pool.com:443');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSeeInOrder([
            'Rig Alpha', 'Pool URL', 'stratum+tcp://old.pool.com:3333', 'stratum+ssl://new.pool.com:443', '203.0.113.9',
        ]);
});

test('with no miners it links to adding the first one', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee('No changes yet')
        ->assertSee(route('miners.create'));
});

test('without 2FA it asks to turn 2FA on and shows no miner data', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create(['name' => 'Rig Alpha']);
    logPoolChange($miner, 'stratum+tcp://old.pool.com:3333', 'stratum+ssl://new.pool.com:443');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Turn on two-factor authentication')
        ->assertSee(route('security.edit'))
        ->assertDontSee('Rig Alpha')
        ->assertDontSee('new.pool.com');
});
