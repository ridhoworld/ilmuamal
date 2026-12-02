<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InsightController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/insights', [InsightController::class, 'index']);
    Route::post('/insights', [InsightController::class, 'store']);
    Route::get('/insights/{insight}', [InsightController::class, 'show']);
    Route::put('/insights/{insight}', [InsightController::class, 'update']);
    Route::patch('/insights/{insight}/status', [InsightController::class, 'updateStatus']);
    Route::delete('/insights/{insight}', [InsightController::class, 'destroy']);

    Route::middleware('admin')->prefix('admin')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::put('/users/{user}', [AdminUserController::class, 'update']);
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
    });
});
