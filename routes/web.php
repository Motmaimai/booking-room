<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SitemapController;

use Illuminate\Support\Facades\Route;
use Coderstm\PageBuilder\Facades\Page;
use App\Http\Controllers\LanguageController;

Route::get('lang/{locale}', [LanguageController::class, 'switchLang'])->name('change-language');

Route::get('/', [SiteController::class, 'home'])->name('home');

Route::get('/hotels', [SiteController::class, 'hotels'])->name('hotel.index');
Route::get('/places', [SiteController::class, 'places'])->name('place.index');
Route::view('/places/map', 'site.places-map')->name('place.map');
Route::get('/itineraries', [SiteController::class, 'itineraries'])->name('itinerary.index');
Route::get('/itinerary/{slug}', [SiteController::class, 'itineraryDetail'])->name('itinerary.detail');

Route::middleware(['auth', 'role:hotel_owner'])->group(function () {
    Route::get('/hotel/dashboard', [HotelController::class, 'dashboard'])->name('hotel.dashboard');
    Route::get('/hotel/info', [HotelController::class, 'info'])->name('hotel.info');
    Route::get('/hotel/booking-manager', [HotelController::class, 'bookingManager'])->name('hotel.booking.manager');
    Route::put('/hotel/update/{id}', [HotelController::class, 'update'])->name('hotel.update');
});

Route::get('/place/{slug}', [SiteController::class, 'placeDetail'])->name('place.detail');
Route::get('/hotel/{slug}', [HotelController::class, 'detail'])->name('hotel.detail');

Route::middleware('auth')->group(function () {
    Route::post('/update-onesignal-id', [UserController::class, 'updateOneSignalId']);
    Route::get('/user/notifications', [UserController::class, 'notifications'])->name('user.notifications');
});

Route::middleware(['auth','role:user'])->group(function () {
    Route::get('/favorites', [SiteController::class, 'favorites'])->name('user.favorites');

    Route::get('/hotel/booking/{id}', [HotelController::class, 'booking'])->name('hotel.booking');
    Route::get('/hotel/booking/success/{id}', [HotelController::class, 'bookingSuccess'])->name('hotel.booking.success');

    Route::get('/user/dashboard', [UserController::class, 'dashboard'])->name('user.dashboard');
    Route::get('/user/places/create', [UserController::class, 'placesCreate'])->name('user.places.create');
    Route::get('/user/itinerary/create', [UserController::class, 'itineraryCreate'])->name('user.itinerary.create');
    Route::get('/user/my-bookings', [UserController::class, 'myBookings'])->name('user.my-bookings');
    Route::get('/user/{id}', [UserController::class, 'profile'])->name('user.profile');
});

Route::get('/profile/{id}', function ($id) {
    return view('profile.show', compact('id'));
})->name('profile');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.destroy');
});

Route::get('/terms', [SiteController::class, 'terms'])->name('site.terms');
Route::get('/privacy', [SiteController::class, 'privacy'])->name('site.privacy');
Route::get('/cookies', [SiteController::class, 'cookies'])->name('site.cookies');

Route::get('/sitemap.xml', [SitemapController::class, 'index']);

require __DIR__.'/auth.php';

// Tra cứu địa chỉ cho trình chọn vị trí địa điểm trong admin (chỉ người có quyền vào panel admin)
Route::get('/admin-tools/map/geocode', \App\Http\Controllers\Admin\MapGeocodeController::class)
    ->middleware(['auth', 'throttle:30,1'])
    ->name('admin.map.geocode');
