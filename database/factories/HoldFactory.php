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

    public function withIdempotencyKey(string $idempotencyKey): self
    {
        return $this->state(function (array $attributes) use($idempotencyKey): array {
            return [
                'idempotency_key' => $idempotencyKey,
            ];
        });
    }

    public function isExpired(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'expires_at' => now()->subMinutes(1),
            ];
        });
    }

    public function isCancelled(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => HoldStatus::Cancelled,
            ];
        });
    }

    public function isConfirmed(): self
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => HoldStatus::Confirmed,
            ];
        });
    }
}
