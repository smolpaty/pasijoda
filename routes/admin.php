<?php

use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/route', [AdminController::class, 'routeForm'])->name('route');
    Route::post('/route', [AdminController::class, 'routeImport'])->name('route.import');

    Route::get('/vehicles', [AdminController::class, 'vehicles'])->name('vehicles');
    Route::post('/vehicles', [AdminController::class, 'vehicleStore'])->name('vehicles.store');
    Route::put('/vehicles/{vehicle}', [AdminController::class, 'vehicleUpdate'])->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [AdminController::class, 'vehicleDestroy'])->name('vehicles.destroy');

    Route::get('/drivers', [AdminController::class, 'drivers'])->name('drivers');
    Route::post('/drivers', [AdminController::class, 'driverStore'])->name('drivers.store');
    Route::put('/drivers/{user}', [AdminController::class, 'driverUpdate'])->name('drivers.update');
    Route::delete('/drivers/{user}', [AdminController::class, 'driverDestroy'])->name('drivers.destroy');

    Route::get('/stops', [AdminController::class, 'stops'])->name('stops');
    Route::get('/stops.csv', [AdminController::class, 'stopsCsv'])->name('stops.csv');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings', [AdminController::class, 'settingsUpdate'])->name('settings.update');
    Route::post('/settings/lock', [AdminController::class, 'settingsLock'])->name('settings.lock');

    Route::get('/sus', [AdminController::class, 'sus'])->name('sus');
});
