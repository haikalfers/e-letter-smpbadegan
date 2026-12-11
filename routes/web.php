<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});
Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('password', [AccountController::class, 'password'])->name('password.edit');
    Route::put('password', [AccountController::class, 'updatePassword'])->name('password.update');
    Route::get('profil', [AccountController::class, 'profile'])->name('profile.edit');
    Route::patch('profil', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::get('dashboard', [DashboardController::class, 'redirect'])->name('dashboard');
    Route::get('admin', DashboardController::class)->middleware('role:admin')->name('admin.dashboard');
    Route::get('beranda', DashboardController::class)->middleware('role:guru,siswa')->name('home');
});

require __DIR__.'/users.php';

require __DIR__.'/letters.php';

require __DIR__.'/issue.php';

require __DIR__.'/administration.php';
