<?php

namespace App\Http\Controllers;

use App\Enum\HoldStatus;
use App\Enum\ResponseStatus;
use App\Exceptions\OversailException;
use App\Exceptions\SlotNotFound;
use App\Services\SlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __construct(
        readonly private SlotService $service
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->service->getAvailableSlots());
    }

    public function store(int $slotId, Request $request): JsonResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key');

        if (!isset($idempotencyKey) || trim($idempotencyKey) === '') {
            return response()->json([
                'status' => ResponseStatus::Error->value,
                'message' => 'Idempotency-Key is missing'
            ], 400);
        }

        try {
            $holdId = $this->service->createHold($slotId, $idempotencyKey);

            return response()->json([
                'status' => HoldStatus::Held->value,
                'hold_id' => $holdId
            ], 201);
        } catch (SlotNotFound|OversailException $exception) {
            return response()->json([
                'status' => ResponseStatus::Error->value,
                'message' => $exception->getMessage()
            ], $exception->getCode());
        }
    }
}
