<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Api\DriverApiController;
use App\Http\Controllers\Api\PassengerApiController;
use App\Http\Controllers\Api\RouteApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PassengerController;
use App\Http\Controllers\SusController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// ---- authentication (drivers log in; passengers may log in or use guest mode) ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---- interfaces ----
Route::get('/passenger', [PassengerController::class, 'index'])->name('passenger');   // guest or logged in
Route::get('/driver', [DriverController::class, 'index'])->middleware('role:driver')->name('driver');

// ---- System Usability Scale questionnaire ----
Route::get('/sus', [SusController::class, 'form'])->name('sus');
Route::post('/sus', [SusController::class, 'store'])->name('sus.store');
Route::get('/sus/thanks', [SusController::class, 'thanks'])->name('sus.thanks');

// ---- JSON endpoints used by the PWA ----
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/route', [RouteApiController::class, 'show'])->name('route');

    // passenger (guest token or logged-in passenger)
    Route::get('/passenger/state', [PassengerApiController::class, 'state'])->name('passenger.state');
    Route::post('/waiting', [PassengerApiController::class, 'store'])->name('waiting.store');
    Route::delete('/waiting', [PassengerApiController::class, 'destroy'])->name('waiting.destroy');

    // driver
    Route::middleware('role:driver')->prefix('driver')->name('driver.')->group(function () {
        Route::get('/state', [DriverApiController::class, 'state'])->name('state');
        Route::post('/position', [DriverApiController::class, 'position'])->name('position');
        Route::post('/on-board', [DriverApiController::class, 'onBoard'])->name('onboard');
        Route::post('/stop/start', [DriverApiController::class, 'stopStart'])->name('stop.start');
        Route::post('/stop/end', [DriverApiController::class, 'stopEnd'])->name('stop.end');
        //12102026 start pat (auto stops)
        Route::post('/stop/auto', [DriverApiController::class, 'stopAuto'])->name('stop.auto');
        //12102026 end pat
    });
});

