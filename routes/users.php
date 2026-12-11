<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:admin'])->prefix('admin')->group(function () {
    Route::post('users/{id}/restore', [UserController::class, 'restore'])->whereNumber('id')->name('users.restore');
    Route::resource('users', UserController::class)->except('show');
    Route::post('users/{user}/reset', [UserController::class, 'reset'])->name('users.reset');
    Route::post('users/{user}/active', [UserController::class, 'toggle'])->name('users.toggle');
});
