<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ShopSettingController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::view('/', 'welcome')->name('home');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    Route::resource('staff', StaffController::class)->except('show')->parameters(['staff' => 'staff'])->middleware('permission:user.manage');

    Route::middleware('permission:role.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles', [RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [ShopSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [ShopSettingController::class, 'update'])->name('settings.update');
    });
});
