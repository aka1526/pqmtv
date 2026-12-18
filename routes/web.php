<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\PopupController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SlideController;
use Illuminate\Support\Facades\Route;

// Screen shown on the Android TV box (no login needed)
Route::get('/display', [DisplayController::class, 'show'])->name('display');
Route::get('/api/display', [DisplayController::class, 'data'])->name('display.data');

// Admin
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('admin')->group(function () {
    Route::redirect('/', '/admin');
    Route::get('/admin', [SlideController::class, 'index'])->name('slides.index');
    Route::get('/admin/slides/create', [SlideController::class, 'create'])->name('slides.create');
    Route::post('/admin/slides', [SlideController::class, 'store'])->name('slides.store');
    Route::get('/admin/slides/{slide}/edit', [SlideController::class, 'edit'])->name('slides.edit');
    Route::put('/admin/slides/{slide}', [SlideController::class, 'update'])->name('slides.update');
    Route::delete('/admin/slides/{slide}', [SlideController::class, 'destroy'])->name('slides.destroy');
    Route::post('/admin/slides/{slide}/toggle', [SlideController::class, 'toggle'])->name('slides.toggle');
    Route::post('/admin/slides/{slide}/orientation', [SlideController::class, 'orientation'])->name('slides.orientation');
    Route::post('/admin/slides/{slide}/duplicate', [SlideController::class, 'duplicate'])->name('slides.duplicate');
    Route::get('/admin/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/admin/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/admin/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('/admin/devices/status', [DeviceController::class, 'status'])->name('devices.status');
    Route::post('/admin/devices/command-all', [DeviceController::class, 'commandAll'])->name('devices.commandAll');
    Route::put('/admin/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
    Route::post('/admin/devices/{device}/command', [DeviceController::class, 'command'])->name('devices.command');
    Route::delete('/admin/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

    Route::get('/admin/popups', [PopupController::class, 'index'])->name('popups.index');
    Route::post('/admin/popups', [PopupController::class, 'store'])->name('popups.store');
    Route::post('/admin/popups/stop-all', [PopupController::class, 'stopAll'])->name('popups.stopAll');
    Route::post('/admin/popups/{popup}/stop', [PopupController::class, 'stop'])->name('popups.stop');
    Route::post('/admin/popups/{popup}/resend', [PopupController::class, 'resend'])->name('popups.resend');
    Route::delete('/admin/popups/{popup}', [PopupController::class, 'destroy'])->name('popups.destroy');
});
