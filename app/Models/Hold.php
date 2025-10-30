<?php

namespace App\Models;

use App\Enum\HoldStatus;
use Database\Factories\HoldFactory;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $slot_id
 * @property HoldStatus $status
 * @property string $idempotency_key
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Slot $slot
 * @method static HoldFactory factory($count = null, $state = [])
 * @method static Builder<static>|Hold newModelQuery()
 * @method static Builder<static>|Hold newQuery()
 * @method static Builder<static>|Hold query()
 * @method static Builder<static>|Hold whereCreatedAt($value)
 * @method static Builder<static>|Hold whereExpiresAt($value)
 * @method static Builder<static>|Hold whereId($value)
 * @method static Builder<static>|Hold whereIdempotencyKey($value)
 * @method static Builder<static>|Hold whereSlotId($value)
 * @method static Builder<static>|Hold whereStatus($value)
 * @method static Builder<static>|Hold whereUpdatedAt($value)
 * @mixin Eloquent
 */
class Hold extends Model
{
    /** @use HasFactory<HoldFactory> */
    use HasFactory;

    protected $casts = [
        'status' => HoldStatus::class,
        'expires_at' => 'datetime',
    ];

    protected $fillable = ['slot_id', 'idempotency_key', 'status', 'expires_at'];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }

    protected static function newFactory(): HoldFactory
    {
        return HoldFactory::new();
    }
}
