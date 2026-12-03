<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One changed field of a miner: who changed it, from where, old and new value.
 * Insert-only: the app can add rows but never edit or delete them.
 *
 * @property string $id
 * @property string|null $miner_id
 * @property string|null $changed_by
 * @property string $field
 * @property string|null $old_value
 * @property string|null $new_value
 * @property string $ip_address
 * @property Carbon|null $created_at
 * @property-read Miner|null $miner
 * @property-read User|null $changedBy
 */
#[Fillable(['changed_by', 'field', 'old_value', 'new_value', 'ip_address'])]
class MinerChangeLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Miner change logs cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Miner change logs cannot be deleted.'));
    }

    /**
     * @return BelongsTo<Miner, $this>
     */
    public function miner(): BelongsTo
    {
        return $this->belongsTo(Miner::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
