<?php

declare(strict_types=1);

namespace Tests\Feature\Controllers;

use App\Enum\HoldStatus;
use App\Enum\ResponseStatus;
use App\Exceptions\OversailException;
use App\Exceptions\SlotNotFound;
use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AvailabilityControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function index_canGetAvailableSlots(): void
    {
        $slot1 = Slot::factory()->create();
        Hold::factory()->for($slot1)->create();
        Hold::factory()->isCancelled()->for($slot1)->create();
        $slot2 = Slot::factory()->create();
        Hold::factory()->isExpired()->for($slot2)->create();

        $response = $this->get(route('slots.availability.index'));
        $response->assertStatus(200);
        $response->assertJson([
            [
                'slot_id' => $slot1->id,
                'capacity' => $slot1->capacity,
                'remaining' => $slot1->remaining - 1,
            ],
            [
                'slot_id' => $slot2->id,
                'capacity' => $slot2->capacity,
                'remaining' => $slot2->remaining,
            ],
        ]);
    }

    #[Test]
    public function index_emptySlots(): void
    {
        $response = $this->get(route('slots.availability.index'));
        $response->assertStatus(200);
        $response->assertJson([]);
    }


    # ----------------------------------


    #[Test]
    public function store_success(): void
    {
        $slot = Slot::factory()->create();

        $response = $this->post(
            uri: route('slots.store', $slot->id),
            headers: ['Idempotency-Key' => 'UUID']
        );

        $response->assertStatus(201);
        $response->assertJsonStructure(['status', 'hold_id']);
        $response->assertJson([
            'status' => HoldStatus::Held->value,
        ]);

        $decodedResponse = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsInt($decodedResponse['hold_id']);
    }

    #[Test]
    public function store_idempotency(): void
    {
        $idempotencyKey = 'UUID1235123';
        $slot = Slot::factory()->create();

        $response = $this->post(
            uri: route('slots.store', $slot->id),
            headers: ['Idempotency-Key' => $idempotencyKey]
        );
        $decodedResponse = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $holdId = $decodedResponse['hold_id'];

        $response->assertStatus(201);
        $response->assertJsonStructure(['status', 'hold_id']);
        $response->assertJson(['status' => HoldStatus::Held->value]);

        $response2 = $this->post(
            uri: route('slots.store', $slot->id),
            headers: ['Idempotency-Key' => $idempotencyKey]
        );
        $decodedResponse2 = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $holdId2 = $decodedResponse2['hold_id'];

        $response2->assertStatus(201);
        $response2->assertJsonStructure(['status', 'hold_id']);
        $response2->assertJson(['status' => HoldStatus::Held->value]);

        $this->assertEquals($holdId, $holdId2);
    }

    #[Test]
    public function store_missingIdempotencyHeader(): void
    {
        $response = $this->post(
            uri: route('slots.store', 999),
        );

        $response->assertStatus(400);
        $response->assertJsonStructure(['status', 'message']);
        $response->assertJson([
            'status' => ResponseStatus::Error->value,
            'message' => 'Idempotency-Key is missing'
        ]);
    }

    #[Test]
    public function store_emptyIdempotencyHeader(): void
    {
        $response = $this->post(
            uri: route('slots.store', 999),
            headers: ['Idempotency-Key' => ' ']
        );

        $response->assertStatus(400);
        $response->assertJsonStructure(['status', 'message']);
        $response->assertJson([
            'status' => ResponseStatus::Error->value,
            'message' => 'Idempotency-Key is missing'
        ]);
    }

    #[Test]
    public function store_slotNotFound(): void
    {
        $response = $this->post(
            uri: route('slots.store', 999),
            headers: ['Idempotency-Key' => 'UUID1235123']
        );

        $response->assertStatus(404);
        $response->assertJsonStructure(['status', 'message']);
        $response->assertJson([
            'status' => ResponseStatus::Error->value,
            'message' => SlotNotFound::MESSAGE
        ]);
    }

    #[Test]
    public function store_oversail(): void
    {
        $slot = Slot::factory()->withData(5,0)->create();

        $response = $this->post(
            uri: route('slots.store', $slot->id),
            headers: ['Idempotency-Key' => 'UUID1235123']
        );

        $response->assertStatus(409);
        $response->assertJsonStructure(['status', 'message']);
        $response->assertJson([
            'status' => ResponseStatus::Error->value,
            'message' => OversailException::MESSAGE
        ]);
    }
}