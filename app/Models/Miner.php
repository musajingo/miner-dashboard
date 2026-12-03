<?php

namespace App\Models;

use Database\Factories\MinerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A customer's mining machine and where it sends its work.
 *
 * `user_id` is deliberately not fillable: the owner always comes from the logged-in user.
 *
 * @property string $id
 * @property string $user_id
 * @property string $name
 * @property string $ip_address
 * @property string $pool_url
 * @property string $worker_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Collection<int, MinerChangeLog> $changeLogs
 */
#[Fillable(['name', 'ip_address', 'pool_url', 'worker_name'])]
class Miner extends Model
{
    /** @use HasFactory<MinerFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<MinerChangeLog, $this>
     */
    public function changeLogs(): HasMany
    {
        return $this->hasMany(MinerChangeLog::class);
    }
}
