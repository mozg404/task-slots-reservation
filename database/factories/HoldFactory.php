<?php

namespace Database\Factories;

use App\Enum\HoldStatus;
use App\Models\Hold;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hold>
 */
class HoldFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slot_id' => SlotFactory::new(),
            'status' => HoldStatus::Held,
            'idempotency_key' => fake()->uuid(),
            'expires_at' => now()->addMinutes(5),
        ];
    }
}
