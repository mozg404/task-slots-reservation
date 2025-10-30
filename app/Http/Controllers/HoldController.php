<?php

namespace App\Http\Controllers;

use App\Enum\HoldStatus;
use App\Enum\ResponseStatus;
use App\Exceptions\HoldNotFoundException;
use App\Exceptions\OversailException;
use App\Services\SlotService;
use Illuminate\Http\JsonResponse;

class HoldController extends Controller
{
    public function __construct(
        readonly private SlotService $service,
    ) {
    }

    public function confirm(int $holdId): JsonResponse
    {
        try {
            $holdId = $this->service->confirmHold($holdId);

            return response()->json([
                'status' => HoldStatus::Confirmed->value,
                'hold_id' => $holdId
            ], 200);
        } catch (HoldNotFoundException|OversailException $exception) {
            return response()->json([
                'status' => ResponseStatus::Error->value,
                'message' => $exception->getMessage()
            ], $exception->getCode());
        }
    }

    public function cancel(int $holdId): JsonResponse
    {
        try {
            $holdId = $this->service->confirmHold($holdId);

            return response()->json([
                'status' => HoldStatus::Cancelled->value,
                'hold_id' => $holdId
            ], 200);
        } catch (HoldNotFoundException $exception) {
            return response()->json([
                'status' => ResponseStatus::Error->value,
                'message' => $exception->getMessage()
            ], $exception->getCode());
        }
    }
}
