<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\RunController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/route', [AdminController::class, 'routeForm'])->name('route');
    Route::post('/route', [AdminController::class, 'routeImport'])->name('route.import');
    Route::post('/route/split', [AdminController::class, 'routeSplit'])->name('route.split');
    Route::post('/route/names', [AdminController::class, 'lineNamesSave'])->name('route.names');

    Route::get('/vehicles', [AdminController::class, 'vehicles'])->name('vehicles');
    Route::post('/vehicles', [AdminController::class, 'vehicleStore'])->name('vehicles.store');
    Route::put('/vehicles/{vehicle}', [AdminController::class, 'vehicleUpdate'])->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [AdminController::class, 'vehicleDestroy'])->name('vehicles.destroy');

    Route::get('/drivers', [AdminController::class, 'drivers'])->name('drivers');
    Route::post('/drivers', [AdminController::class, 'driverStore'])->name('drivers.store');
    Route::put('/drivers/{user}', [AdminController::class, 'driverUpdate'])->name('drivers.update');
    Route::post('/drivers/{user}/approve', [AdminController::class, 'driverApprove'])->name('drivers.approve');   //15122026 ai
    Route::delete('/drivers/{user}', [AdminController::class, 'driverDestroy'])->name('drivers.destroy');

    Route::get('/stops', [AdminController::class, 'stops'])->name('stops');
    Route::get('/stops.csv', [AdminController::class, 'stopsCsv'])->name('stops.csv');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings', [AdminController::class, 'settingsUpdate'])->name('settings.update');
    Route::post('/settings/lock', [AdminController::class, 'settingsLock'])->name('settings.lock');

    Route::get('/runs', [RunController::class, 'index'])->name('runs');
    Route::post('/runs', [RunController::class, 'start'])->name('runs.start');
    Route::post('/runs/{run}/end', [RunController::class, 'end'])->name('runs.end');
    Route::post('/runs/{run}/scenario', [RunController::class, 'scenario'])->name('runs.scenario');
    Route::post('/runs/{run}/note', [RunController::class, 'note'])->name('runs.note');
    Route::get('/calibration', [RunController::class, 'calibration'])->name('calibration');
    Route::get('/calibration/data', [RunController::class, 'calibrationData'])->name('calibration.data');

    Route::get('/sus', [AdminController::class, 'sus'])->name('sus');
    Route::post('/sus/{response}/exclude', [AdminController::class, 'susExclude'])->name('sus.exclude');
    Route::get('/live', [AdminController::class, 'live'])->name('live');   // dashboard live map data

    //12102026 start pat Admin Tools
    Route::get('/tools', [\App\Http\Controllers\Admin\ToolsController::class, 'index'])->name('tools');
    Route::post('/tools/clear', [\App\Http\Controllers\Admin\ToolsController::class, 'clear'])->name('tools.clear');
    Route::post('/tools/admins', [\App\Http\Controllers\Admin\ToolsController::class, 'adminStore'])->name('tools.admins.store');
    Route::delete('/tools/admins/{user}', [\App\Http\Controllers\Admin\ToolsController::class, 'adminDestroy'])->name('tools.admins.destroy');
    //12102026 end pat
});
