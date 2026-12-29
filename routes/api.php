<?php

use App\Http\Controllers\Api\ActividadController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\MobileActivityController;
use App\Http\Controllers\MobileHomeController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', \App\Http\Middleware\RegistrarUsuarioEnBitacora::class])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::delete('/logout', [AuthController::class, 'logout']);

    Route::get('/activities', [ActividadController::class, 'index']);
    Route::post('/activities', [ActividadController::class, 'store']);
    Route::put('/activities/{actividad}', [ActividadController::class, 'update']);
    Route::delete('/activities/{actividad}', [ActividadController::class, 'destroy']);

    Route::prefix('mobile')->group(function (): void {
        Route::get('/home', [MobileHomeController::class, 'index']);
        Route::get('/activities', [MobileActivityController::class, 'index']);
        Route::post('/activities/{actividad}/signup', [MobileActivityController::class, 'inscribir']);
        Route::delete('/activities/{actividad}/signup', [MobileActivityController::class, 'cancelarInscripcion']);
        Route::post('/activities/{actividad}/credential', [MobileActivityController::class, 'credencial']);
    });
});
