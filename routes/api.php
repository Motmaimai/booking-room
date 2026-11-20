<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Bản đồ khám phá địa điểm trên trang chủ (dữ liệu công khai, chỉ đọc)
Route::prefix('discovery/map')->middleware('throttle:map')->name('api.discovery.map.')->group(function () {
    Route::get('places', [\App\Http\Controllers\Api\DiscoveryMapController::class, 'places'])->name('places');
    Route::get('places/{place}', [\App\Http\Controllers\Api\DiscoveryMapController::class, 'show'])->name('places.show');
    Route::get('provinces/{province}/bounds', [\App\Http\Controllers\Api\DiscoveryMapController::class, 'provinceBounds'])->name('provinces.bounds');
});
