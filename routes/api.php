<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\InsightController;
use App\Http\Controllers\Api\PracticeLogController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me/password', [AuthController::class, 'changePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/insights', [InsightController::class, 'index']);
    Route::post('/insights', [InsightController::class, 'store']);
    Route::get('/insights/{insight}', [InsightController::class, 'show']);
    Route::put('/insights/{insight}', [InsightController::class, 'update']);
    Route::patch('/insights/{insight}/status', [InsightController::class, 'updateStatus']);
    Route::patch('/insights/{insight}/pin', [InsightController::class, 'togglePin']);
    Route::delete('/insights/{insight}', [InsightController::class, 'destroy']);

    Route::get('/insights/{insight}/logs', [PracticeLogController::class, 'index']);
    Route::post('/insights/{insight}/logs', [PracticeLogController::class, 'store']);
    Route::delete('/insights/{insight}/logs/{practiceLog}', [PracticeLogController::class, 'destroy']);

    Route::post('/ai/assist-note', [AiController::class, 'assistNote']);
    Route::post('/insights/{insight}/ai-tips', [AiController::class, 'practiceTips']);

    Route::middleware('admin')->prefix('admin')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::put('/users/{user}', [AdminUserController::class, 'update']);
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    });
});
