<?php

use App\Http\Controllers\Api\ActividadController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::delete('/logout', [AuthController::class, 'logout']);

    Route::get('/activities', [ActividadController::class, 'index']);
    Route::post('/activities', [ActividadController::class, 'store']);
    Route::put('/activities/{actividad}', [ActividadController::class, 'update']);
    Route::delete('/activities/{actividad}', [ActividadController::class, 'destroy']);
});
