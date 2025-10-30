<?php

declare(strict_types=1);

namespace Tests\Feature\Controllers;

use App\Enum\HoldStatus;
use App\Enum\ResponseStatus;
use App\Exceptions\HoldNotFoundException;
use App\Exceptions\OversailException;
use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HoldControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function confirm_success(): void
    {
        $hold = Hold::factory()->create();

        $response = $this->post(route('holds.confirm', $hold->id));
        $response->assertStatus(200);
        $response->assertJson([
            'status' => HoldStatus::Confirmed->value,
            'hold_id' => $hold->id,
        ]);
    }

    #[Test]
    public function confirm_holdNotFound(): void
    {
        $response = $this->post(route('holds.confirm', 999));
        $response->assertStatus(404);
        $response->assertJson([
            'status' => ResponseStatus::Error->value,
            'message' => HoldNotFoundException::MESSAGE,
        ]);
    }

    #[Test]
    public function confirm_oversail(): void
    {
        $slot = Slot::factory()->withData(5,0)->create();
        $hold = Hold::factory()->for($slot)->create();

        $response = $this->post(route('holds.confirm', $hold->id));
        $response->assertStatus(409);
        $response->assertJson([
            'status' => ResponseStatus::Error->value,
            'message' => OversailException::MESSAGE,
        ]);
    }


    # -------------------------------


    #[Test]
    public function cancel_success(): void
    {
        $hold = Hold::factory()->create();

        $response = $this->delete(route('holds.cancel', $hold->id));
        $response->assertStatus(200);
        $response->assertJson([
            'status' => HoldStatus::Cancelled->value,
            'hold_id' => $hold->id,
        ]);
    }

    #[Test]
    public function cancel_holdNotFound(): void
    {
        $response = $this->delete(route('holds.cancel', 999));
        $response->assertStatus(404);
        $response->assertJson([
            'status' => ResponseStatus::Error->value,
            'message' => HoldNotFoundException::MESSAGE,
        ]);
    }
}