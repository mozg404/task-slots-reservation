<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enum\HoldStatus;
use App\Exceptions\HoldNotFoundException;
use App\Exceptions\OversailException;
use App\Exceptions\SlotNotFound;
use App\Models\Hold;
use App\Models\Slot;
use App\Services\SlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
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
    public function getAvailableSlots_emptyData(): void
    {
        $return = $this->service->getAvailableSlots();

        $this->assertIsArray($return);
        $this->assertCount(0, $return);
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
    public function getAvailableSlots_getCachedData(): void
    {
        Cache::shouldReceive('get')->once()->with(SlotService::CACHE_KEY)->andReturn([
            [
                'slot_id' => 999,
                'capacity' => 10,
                'remaining' => 8,
            ]
        ]);

        $return = $this->service->getAvailableSlots();

        $this->assertIsArray($return);
        $this->assertCount(1, $return);
        $this->assertEquals($return[0], [
            'slot_id' => 999,
            'capacity' => 10,
            'remaining' => 8,
        ]);
    }

    // ----------------------------------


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

    #[Test]
    public function createHold_invalidationCache(): void
    {
        $idempotencyKey = 'idempotency-key';
        $slot = Slot::factory()->withData(5, 5)->create();
        Hold::factory()->for($slot)->create();
        Cache::flush();

        $this->assertFalse(Cache::has(SlotService::CACHE_KEY));
        $this->service->getAvailableSlots();
        $this->assertTrue(Cache::has(SlotService::CACHE_KEY));
        $this->service->createHold($slot->id, $idempotencyKey);
        $this->assertFalse(Cache::has(SlotService::CACHE_KEY));
    }


    // ----------------------------------


    #[Test]
    public function confirmHold_correctConfirmHold(): void
    {
        $slot = Slot::factory()->withData(5, 5)->create();
        $hold2 = Hold::factory()->for($slot)->create();
        $hold = Hold::factory()->for($slot)->create();

        $confirmedHoldId = $this->service->confirmHold($hold->id);

        $this->assertIsInt($confirmedHoldId);
        $this->assertDatabaseCount('holds', 2);
        $this->assertDatabaseHas('holds', [
            'id' => $confirmedHoldId,
            'status' => HoldStatus::Confirmed->value,
        ]);
    }

    #[Test]
    public function confirmHold_holdNotFound(): void
    {
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->confirmHold(999);
    }

    #[Test]
    public function confirmHold_holdAlreadyConfirmed(): void
    {
        $hold = Hold::factory()->isConfirmed()->create();
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->confirmHold($hold->id);
    }

    #[Test]
    public function confirmHold_holdAlreadyCancelled(): void
    {
        $hold = Hold::factory()->isCancelled()->create();
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->confirmHold($hold->id);
    }

    #[Test]
    public function confirmHold_holdExpired(): void
    {
        $hold = Hold::factory()->isExpired()->create();
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->confirmHold($hold->id);
    }

    #[Test]
    public function confirmHold_oversail(): void
    {
        $slot = Slot::factory()->withData(5, 0)->create();
        $hold = Hold::factory()->for($slot)->create();
        $this->expectException(OversailException::class);
        $this->expectExceptionMessage(OversailException::MESSAGE);
        $this->service->confirmHold($hold->id);
    }

    #[Test]
    public function confirmHold_invalidationCache(): void
    {
        Cache::flush();
        $hold = Hold::factory()->create();

        $this->assertFalse(Cache::has(SlotService::CACHE_KEY));
        $this->service->getAvailableSlots();
        $this->assertTrue(Cache::has(SlotService::CACHE_KEY));
        $this->service->confirmHold($hold->id);
        $this->assertFalse(Cache::has(SlotService::CACHE_KEY));
    }


    // ----------------------------------


    #[Test]
    public function cancelHold_success(): void
    {
        $hold = Hold::factory()->create();

        $cancelledHoldId = $this->service->cancelHold($hold->id);

        $this->assertIsInt($cancelledHoldId);
        $this->assertDatabaseCount('holds', 1);
        $this->assertDatabaseHas('holds', [
            'id' => $cancelledHoldId,
            'status' => HoldStatus::Cancelled->value,
        ]);
    }

    #[Test]
    public function cancelHold_holdNotFound(): void
    {
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->cancelHold(999);
    }

    #[Test]
    public function cancelHold_alreadyCancelled(): void
    {
        $hold = Hold::factory()->isCancelled()->create();
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->cancelHold($hold->id);
    }

    #[Test]
    public function cancelHold_confirmedHold(): void
    {
        $hold = Hold::factory()->isConfirmed()->create();
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->cancelHold($hold->id);
    }

    #[Test]
    public function cancelHold_holdExpired(): void
    {
        $hold = Hold::factory()->isExpired()->create();
        $this->expectException(HoldNotFoundException::class);
        $this->expectExceptionMessage(HoldNotFoundException::MESSAGE);
        $this->service->cancelHold($hold->id);
    }

    #[Test]
    public function cancelHold_invalidationCache(): void
    {
        Cache::flush();
        $hold = Hold::factory()->create();

        $this->assertFalse(Cache::has(SlotService::CACHE_KEY));
        $this->service->getAvailableSlots();
        $this->assertTrue(Cache::has(SlotService::CACHE_KEY));
        $this->service->cancelHold($hold->id);
        $this->assertFalse(Cache::has(SlotService::CACHE_KEY));
    }
}