<?php

declare(strict_types=1);

namespace App\Services;

use App\Enum\HoldStatus;
use App\Exceptions\HoldNotFoundException;
use App\Exceptions\OversailException;
use App\Exceptions\SlotNotFound;
use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class SlotService
{
    public const string CACHE_KEY = 'slots:available';
    public const string CACHE_LOCK_KEY = 'slots:available:lock';

    public function getAvailableSlots(): array
    {
        $slots = Cache::get(self::CACHE_KEY);

        if ($slots !== null) {
            return $slots;
        }

        return Cache::lock(self::CACHE_LOCK_KEY, 5)->block(3, function (): array {
            $cachedData = Cache::get(self::CACHE_KEY);

            if ($cachedData !== null) {
                return $cachedData;
            }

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

            Cache::put(self::CACHE_KEY, $slots, 10 + random_int(-5, 5));

            return $slots;
        });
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

            $this->clearCache();

            return $hold->id;
        });
    }

    public function confirmHold(int $holdId): int
    {
        return DB::transaction(function () use ($holdId): int {
            $hold = Hold::query()
                ->select(['id', 'slot_id'])
                ->where('status', HoldStatus::Held)
                ->where('expires_at', '>', now())
                ->first();

            if (!$hold) {
                throw new HoldNotFoundException();
            }

            $updatedCount = Slot::query()
                ->where('id', $hold->slot_id)
                ->where('remaining', '>', 0)
                ->lockForUpdate()
                ->decrement('remaining');

            if ($updatedCount === 0) {
                throw new OversailException();
            }

            $hold->update(['status' => HoldStatus::Confirmed]);

            $this->clearCache();

            return $holdId;
        });
    }

    public function cancelHold(int $holdId): int
    {
        $updatedCount = Hold::query()
            ->where('id', $holdId)
            ->where('status', HoldStatus::Held)
            ->where('expires_at', '>', now())
            ->update(['status' => HoldStatus::Cancelled]);

        if ($updatedCount === 0) {
            throw new HoldNotFoundException();
        }

        $this->clearCache();

        return $holdId;
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}