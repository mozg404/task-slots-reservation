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
        Slot::factory()->create();
        Hold::factory()->create();
    }
}
