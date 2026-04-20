<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BusinessRegistrationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

Route::post('/business/register', [BusinessRegistrationController::class, 'store']);

Route::get('/search', SearchController::class);

Route::get('/reviews/{business_id}', [ReviewController::class, 'show'])
    ->whereNumber('business_id');

Route::middleware(['tenant'])->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['tenant', 'auth:sanctum'])->group(function (): void {
    Route::post('/reviews', [ReviewController::class, 'store']);
});
