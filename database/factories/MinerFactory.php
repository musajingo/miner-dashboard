<?php

namespace Database\Factories;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Miner>
 */
class MinerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $rig = fake()->unique()->numberBetween(1, 999);

        return [
            'user_id' => User::factory(),
            'name' => sprintf('Rig %02d', $rig),
            'ip_address' => fake()->localIpv4(),
            'pool_url' => 'stratum+tcp://'.fake()->randomElement(['btc', 'eu', 'us']).'.pool.example.com:3333',
            'worker_name' => fake()->userName().'.rig'.$rig,
        ];
    }
}
