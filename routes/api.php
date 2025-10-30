<?php

use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\HoldController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('slots/availability', [AvailabilityController::class, 'index'])->name('slots.availability.index');
Route::post('slots/{id}/hold', [AvailabilityController::class, 'store'])->name('slots.store');

Route::post('holds/{id}/confirm', [HoldController::class, 'confirm'])->name('holds.confirm');
Route::delete('holds/{id}', [HoldController::class, 'cancel'])->name('holds.cancel');

Route::get('/', static function (Request $request): JsonResponse {
    return response()->json([
        'status' => 'ok',
    ]);
});
