<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LicenseController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StripeController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Authentication Routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});

Route::prefix('auth')->middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/verify', [AuthController::class, 'verify']);
});

// License Authentication Routes
Route::prefix('license')->group(function () {
    Route::post('/validate', [LicenseController::class, 'validateLicense']);
    Route::post('/activate', [LicenseController::class, 'activateLicense']);
    Route::post('/deactivate', [LicenseController::class, 'deactivateLicense']);
    Route::post('/check-features', [LicenseController::class, 'checkFeatures']);
    Route::get('/{license_key}', [LicenseController::class, 'getLicenseInfo']);
});

Route::prefix('license')->middleware(['auth:sanctum'])->group(function () {
    Route::post('/create', [LicenseController::class, 'createLicense']);
    Route::put('/{id}/status', [LicenseController::class, 'updateLicenseStatus']);
    Route::get('/', [LicenseController::class, 'index']);
});

// Stripe Payment Routes
Route::prefix('stripe')->group(function () {
    Route::post('/create-checkout', [StripeController::class, 'createCheckoutSession']);
    Route::get('/products', [StripeController::class, 'getProducts']);
    Route::post('/webhook', [StripeController::class, 'handleWebhook']);
});
