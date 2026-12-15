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

// ---- language of the commuter and driver screens (English or Tagalog), kept in a cookie for a year ----
Route::get('/lang/{code}', function (string $code) {
    return back()->withCookie(cookie('ps_lang', $code, 60 * 24 * 365));
})->whereIn('code', \App\Http\Middleware\SetLocale::LOCALES)->name('lang');

// ---- authentication (drivers log in; passengers may log in or use guest mode) ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    //12102026 start pat Unified Auth
    Route::get('/register/driver', fn () => redirect()->route('register', ['role' => 'driver']));
    //12102026 end pat
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
//12102026 start pat Account
Route::middleware('auth')->group(function () {
    Route::get('/account', [\App\Http\Controllers\AccountController::class, 'show'])->name('account');
    Route::post('/account/password', [\App\Http\Controllers\AccountController::class, 'password'])->name('account.password');
    Route::post('/account/vehicle', [\App\Http\Controllers\AccountController::class, 'vehicle'])->name('account.vehicle');
});
//12102026 end pat

// ---- interfaces ----
Route::get('/passenger', [PassengerController::class, 'index'])->name('passenger');   // guest or logged in
Route::get('/driver', [DriverController::class, 'index'])->middleware('role:driver')->name('driver');

// ---- System Usability Scale questionnaire ----
Route::get('/sus', [SusController::class, 'form'])->name('sus');
Route::post('/sus', [SusController::class, 'store'])->middleware('throttle:5,1')->name('sus.store');
Route::get('/sus/thanks', [SusController::class, 'thanks'])->name('sus.thanks');

// ---- privacy notice (what the commuter screen records) ----
Route::view('/privacy', 'privacy')->name('privacy');

// ---- JSON endpoints used by the PWA ----
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/route', [RouteApiController::class, 'show'])->name('route');
    // fresh CSRF token after the session expired (common.js retries a 419 once with it)
    Route::get('/csrf', fn () => response()->json(['token' => csrf_token()]))->middleware('throttle:30,1')->name('csrf');

    // passenger (guest token or logged-in passenger); rate limited per IP
    Route::middleware('throttle:180,1')->group(function () {
        Route::get('/passenger/state', [PassengerApiController::class, 'state'])->name('passenger.state');
        Route::post('/waiting', [PassengerApiController::class, 'store'])->name('waiting.store');
        Route::post('/waiting/heartbeat', [PassengerApiController::class, 'heartbeat'])->name('waiting.heartbeat');
        Route::post('/waiting/picked-up', [PassengerApiController::class, 'pickedUp'])->name('waiting.pickedup');
        Route::post('/waiting/still-waiting', [PassengerApiController::class, 'stillWaiting'])->name('waiting.still');
        Route::delete('/waiting', [PassengerApiController::class, 'destroy'])->name('waiting.destroy');
    });

    // driver
    Route::middleware(['role:driver', 'throttle:300,1'])->prefix('driver')->name('driver.')->group(function () {
        Route::get('/state', [DriverApiController::class, 'state'])->name('state');
        Route::post('/position', [DriverApiController::class, 'position'])->name('position');
        Route::post('/on-board', [DriverApiController::class, 'onBoard'])->name('onboard');
        Route::post('/on-board/undo', [DriverApiController::class, 'onBoardUndo'])->name('onboard.undo');
        Route::post('/stop/start', [DriverApiController::class, 'stopStart'])->name('stop.start');
        Route::post('/stop/end', [DriverApiController::class, 'stopEnd'])->name('stop.end');
    });
});
