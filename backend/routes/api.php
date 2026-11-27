<?php

use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\EnquiryController;
use App\Http\Controllers\Api\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('site', SiteController::class);
Route::get('cars', [CarController::class, 'index']);
Route::get('cars/{slug}', [CarController::class, 'show']);

Route::middleware('throttle:forms')->group(function () {
    Route::post('enquiries', [EnquiryController::class, 'store']);
    Route::post('valuations', [EnquiryController::class, 'valuation']);
});
