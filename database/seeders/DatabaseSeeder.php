<?php

namespace Database\Seeders;

use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $slot1 = Slot::factory()->create();
        Hold::factory()->for($slot1)->create();

        $slot2 = Slot::factory()->create();
        Hold::factory()->for($slot2)->create();
        Hold::factory()->for($slot2)->create();
    }
}
