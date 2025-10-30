<?php

declare(strict_types=1);

namespace App\Services;

use App\Enum\HoldStatus;
use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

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
}