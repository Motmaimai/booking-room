<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

// Bản đồ khám phá địa điểm trên trang chủ (dữ liệu công khai, chỉ đọc)
Route::prefix('discovery/map')->middleware('throttle:map')->name('api.discovery.map.')->group(function () {
    Route::get('places', [\App\Http\Controllers\Api\DiscoveryMapController::class, 'places'])->name('places');
    Route::get('places/{place}', [\App\Http\Controllers\Api\DiscoveryMapController::class, 'show'])->name('places.show');
    Route::get('provinces/{province}/bounds', [\App\Http\Controllers\Api\DiscoveryMapController::class, 'provinceBounds'])->name('provinces.bounds');
});

// API cho app mobile (React Native, thư mục mobile/) — chỉ dành cho khách check-in. Xem docs/mobile-app.md
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('auth/register', [V1\AuthController::class, 'register'])->name('auth.register');
        Route::post('auth/login', [V1\AuthController::class, 'login'])->name('auth.login');
    });

    // Khách chưa đăng nhập xem được nội dung công khai
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('catalog', [V1\CatalogController::class, 'index'])->name('catalog');
        Route::get('places', [V1\PlaceController::class, 'index'])->name('places.index');
        Route::get('places/{place}', [V1\PlaceController::class, 'show'])->where('place', '(?!suggest$)[^/]+')->name('places.show');
        Route::get('places/{place}/comments', [V1\PlaceController::class, 'comments'])->name('places.comments');
        Route::get('places/{place}/visits', [V1\PlaceController::class, 'visits'])->name('places.visits');
        Route::get('travelers/{user}', [V1\TravelerController::class, 'show'])->name('travelers.show');
        Route::get('travelers/{user}/places', [V1\TravelerController::class, 'places'])->name('travelers.places');
        Route::get('leaderboard', [V1\TravelerController::class, 'leaderboard'])->name('leaderboard');
        Route::get('itineraries', [V1\ItineraryController::class, 'index'])->name('itineraries.index');
        Route::get('itineraries/{slug}', [V1\ItineraryController::class, 'show'])->name('itineraries.show');
    });

    Route::middleware(['auth:sanctum', 'mobile.customer', 'throttle:120,1'])->group(function () {
        Route::post('auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');

        Route::get('me', [V1\AccountController::class, 'show'])->name('me.show');
        Route::post('me', [V1\AccountController::class, 'update'])->name('me.update'); // POST vì có upload ảnh
        Route::delete('me', [V1\AccountController::class, 'destroy'])->middleware('throttle:5,1')->name('me.destroy');
        Route::get('me/saved', [V1\AccountController::class, 'saved'])->name('me.saved');
        Route::get('me/notifications', [V1\AccountController::class, 'notifications'])->name('me.notifications');
        Route::post('me/notifications/{notification}/read', [V1\AccountController::class, 'readNotification'])->name('me.notifications.read');

        Route::get('locate', [V1\CatalogController::class, 'locate'])->middleware('throttle:20,1')->name('locate');
        Route::get('places/suggest', [V1\PlaceController::class, 'suggest'])->name('places.suggest');
        Route::post('places', [V1\PlaceController::class, 'store'])->middleware('throttle:10,1')->name('places.store');
        Route::delete('places/{place}', [V1\PlaceController::class, 'destroy'])->name('places.destroy');
        Route::post('places/{place}/like', [V1\PlaceController::class, 'like'])->name('places.like');
        Route::post('places/{place}/save', [V1\PlaceController::class, 'save'])->name('places.save');
        Route::post('places/{place}/comments', [V1\PlaceController::class, 'comment'])->middleware('throttle:20,1')->name('places.comment');
        Route::post('places/{place}/visits', [V1\PlaceController::class, 'stamp'])->middleware('throttle:20,1')->name('places.stamp');

        Route::post('travelers/{user}/follow', [V1\TravelerController::class, 'follow'])->name('travelers.follow');
        Route::post('itineraries/{slug}/like', [V1\ItineraryController::class, 'like'])->name('itineraries.like');
        Route::post('itineraries/{slug}/save', [V1\ItineraryController::class, 'save'])->name('itineraries.save');
    });
});
