<?php

namespace Database\Factories;

use App\Models\Slot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Slot>
 */
class SlotFactory extends Factory
{
    protected $model = Slot::class;

    public function definition(): array
    {
        return [
            'capacity' => 5,
            'remaining' => 5,
        ];
    }

    public function withData(int $capacity, int $remaining): self
    {
        return $this->state(function (array $attributes) use ($capacity, $remaining) {
            return [
                'capacity' => $capacity,
                'remaining' => $remaining,
            ];
        });
    }
}
