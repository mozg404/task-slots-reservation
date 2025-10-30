<?php

declare(strict_types=1);

namespace App\Services;

use App\Enum\HoldStatus;
use App\Exceptions\OversailException;
use App\Exceptions\SlotNotFound;
use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Throwable;

class SlotService
{
    public function getAvailableSlots(): array
    {
        $slots = Slot::query()
            ->select([
                'slots.id',
                'slots.capacity',
                'slots.remaining',
                DB::raw('COUNT(holds.id) as active_holds')
            ])
            ->leftJoin('holds', function (JoinClause $join) {
                $join->on('slots.id', '=', 'holds.slot_id')
                    ->where('holds.status', '=', HoldStatus::Held)
                    ->where('holds.expires_at', '>', now());
            })
            ->groupBy('slots.id', 'slots.capacity', 'slots.remaining')
            ->get()
            ->map(function ($slot) {
                return [
                    'slot_id' => $slot->id,
                    'capacity' => $slot->capacity,
                    'remaining' => $slot->remaining - $slot->active_holds,
                ];
            })
            ->toArray();

        return $slots;
    }

    /**
     * @throws Throwable
     */
    public function createHold(int $slotId, string $idempotencyKey): int
    {
        if (Hold::query()->where('idempotency_key', $idempotencyKey)->exists()) {
            return Hold::query()->where('idempotency_key', $idempotencyKey)->first('id')->id;
        }

        return DB::transaction(function () use ($slotId, $idempotencyKey): int {
            $slot = Slot::query()
                ->select([
                    'slots.id',
                    'slots.remaining',
                    DB::raw('COUNT(holds.id) as active_holds')
                ])
                ->leftJoin('holds', function (JoinClause $join) {
                    $join->on('slots.id', '=', 'holds.slot_id')
                        ->where('holds.status', '=', HoldStatus::Held)
                        ->where('holds.expires_at', '>', now());
                })
                ->groupBy('slots.id', 'slots.remaining')
                ->where('slots.id', $slotId)
                ->lockForUpdate()
                ->first();

            if (!$slot) {
                throw new SlotNotFound();
            }

            if ($slot->remaining - $slot->active_holds <= 0) {
                throw new OversailException();
            }

            $hold = Hold::create([
                'slot_id' => $slotId,
                'idempotency_key' => $idempotencyKey,
                'status' => HoldStatus::Held,
                'expires_at' => now()->addMinutes(5),
            ]);

            return $hold->id;
        });
    }
}