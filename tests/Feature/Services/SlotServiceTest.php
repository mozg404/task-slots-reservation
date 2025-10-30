<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enum\HoldStatus;
use App\Exceptions\OversailException;
use App\Exceptions\SlotNotFound;
use App\Models\Hold;
use App\Models\Slot;
use App\Services\SlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SlotServiceTest extends TestCase
{
    use RefreshDatabase;

    private SlotService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(SlotService::class);
    }

    #[Test]
    public function getAvailableSlots_withNonExpiredHold(): void
    {
        $slot = Slot::factory()->withData(5,5)->create();
        Hold::factory()->for($slot)->create();

        $return = $this->service->getAvailableSlots();

        $this->assertIsArray($return);
        $this->assertCount(1, $return);
        $this->assertEquals($return[0], [
            'slot_id' => $slot->id,
            'capacity' => 5,
            'remaining' => 4,
        ]);
    }

    #[Test]
    public function getAvailableSlots_withExpiredHold(): void
    {
        $slot = Slot::factory()->withData(5,5)->create();
        Hold::factory()->isExpired()->for($slot)->create();

        $return = $this->service->getAvailableSlots();

        $this->assertIsArray($return);
        $this->assertCount(1, $return);
        $this->assertEquals($return[0], [
            'slot_id' => $slot->id,
            'capacity' => 5,
            'remaining' => 5,
        ]);
    }

    #[Test]
    public function getAvailableSlots_withoutHolds(): void
    {
        $slot = Slot::factory()->withData(5,5)->create();

        $return = $this->service->getAvailableSlots();

        $this->assertIsArray($return);
        $this->assertCount(1, $return);
        $this->assertEquals($return[0], [
            'slot_id' => $slot->id,
            'capacity' => 5,
            'remaining' => 5,
        ]);
    }

    #[Test]
    public function getAvailableSlots_withConfirmedHolds(): void
    {
        $slot = Slot::factory()->withData(5, 5)->create();
        Hold::factory()->isConfirmed()->for($slot)->create();

        $return = $this->service->getAvailableSlots();

        $this->assertIsArray($return);
        $this->assertCount(1, $return);
        $this->assertEquals($return[0], [
            'slot_id' => $slot->id,
            'capacity' => 5,
            'remaining' => 5,
        ]);
    }

    #[Test]
    public function getAvailableSlots_withCancelledHolds(): void
    {
        $slot = Slot::factory()->withData(5, 5)->create();
        Hold::factory()->isCancelled()->for($slot)->create();

        $return = $this->service->getAvailableSlots();

        $this->assertIsArray($return);
        $this->assertCount(1, $return);
        $this->assertEquals($return[0], [
            'slot_id' => $slot->id,
            'capacity' => 5,
            'remaining' => 5,
        ]);
    }



    #[Test]
    public function createHold_correctCreatingHold(): void
    {
        $idempotencyKey = 'idempotency-key';
        $slot = Slot::factory()->withData(5, 5)->create();
        Hold::factory()->for($slot)->create();

        $result = $this->service->createHold($slot->id, $idempotencyKey);

        $this->assertIsInt($result);
        $this->assertDatabaseCount('holds', 2);
        $this->assertDatabaseHas('holds', [
            'id' => $result,
            'idempotency_key' => $idempotencyKey,
            'status' => HoldStatus::Held->value,
        ]);
    }

    #[Test]
    public function createHold_idempotency(): void
    {
        $idempotencyKey = 'idempotency-key';
        $slot = Slot::factory()->withData(5, 5)->create();
        $hold = Hold::factory()->withIdempotencyKey($idempotencyKey)->for($slot)->create();

        $result = $this->service->createHold($slot->id, $idempotencyKey);

        $this->assertIsInt($result);
        $this->assertEquals($result, $hold->id);
        $this->assertDatabaseCount('holds', 1);
    }

    #[Test]
    public function createHold_slotNotFount(): void
    {
        $this->expectException(SlotNotFound::class);
        $this->expectExceptionMessage(SlotNotFound::MESSAGE);
        $this->service->createHold(9999, 'uuid');
    }

    #[Test]
    public function createHold_oversail(): void
    {
        $slot = Slot::factory()->withData(5, 1)->create();
        Hold::factory()->for($slot)->create();

        $this->expectException(OversailException::class);
        $this->expectExceptionMessage(OversailException::MESSAGE);
        $this->service->createHold($slot->id, 'uuid');
    }
}