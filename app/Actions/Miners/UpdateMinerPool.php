<?php

namespace App\Actions\Miners;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Change a miner's pool settings and log every changed field, all in one transaction:
 * either the change and its log rows are saved together, or nothing is.
 */
class UpdateMinerPool
{
    /**
     * @return int The number of log rows written (0 when nothing changed).
     */
    public function handle(Miner $miner, User $changedBy, string $poolUrl, string $workerName, string $ipAddress): int
    {
        return DB::transaction(function () use ($miner, $changedBy, $poolUrl, $workerName, $ipAddress): int {
            // Lock the row so two changes at once can't both read the same "old" value.
            $current = Miner::query()->whereKey($miner->getKey())->lockForUpdate()->firstOrFail();

            $changes = array_filter(
                ['pool_url' => $poolUrl, 'worker_name' => $workerName],
                fn (string $newValue, string $field): bool => $current->getAttribute($field) !== $newValue,
                ARRAY_FILTER_USE_BOTH,
            );

            foreach ($changes as $field => $newValue) {
                $current->changeLogs()->create([
                    'changed_by' => $changedBy->getKey(),
                    'field' => $field,
                    'old_value' => $current->getAttribute($field),
                    'new_value' => $newValue,
                    'ip_address' => $ipAddress,
                ]);
            }

            $current->update($changes);
            $miner->setRawAttributes($current->getAttributes(), sync: true);

            return count($changes);
        });
    }
}
