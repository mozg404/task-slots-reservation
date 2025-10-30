<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', static function (Request $request): JsonResponse {
    return response()->json([
        'status' => 'ok',
    ]);
});
