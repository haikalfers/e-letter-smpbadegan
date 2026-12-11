<?php

use App\Http\Controllers\RegisterLetterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:admin'])->prefix('admin')->group(function () {
    Route::view('arsip', 'administration.archive')->name('archive');
    Route::get('rekap', [ReportController::class, 'report'])->name('reports');
    Route::get('rekap/csv', [ReportController::class, 'report'])->name('reports.csv');
    Route::get('log', [ReportController::class, 'activity'])->name('activity');
    Route::get('pengaturan', [SettingsController::class, 'edit'])->name('settings');
    Route::put('pengaturan', [SettingsController::class, 'update'])->name('settings.update');
    foreach (['incoming' => 'surat-masuk', 'outgoing' => 'surat-keluar'] as $prefix => $path) {
        Route::prefix($path)->name($prefix.'.')->controller(RegisterLetterController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('baru', 'create')->name('create');
            Route::post('/', 'save')->name('store');
            Route::get('{record}/edit', 'edit')->whereNumber('record')->name('edit');
            Route::put('{record}', 'save')->whereNumber('record')->name('update');
            Route::delete('{record}', 'destroy')->whereNumber('record')->name('destroy');
            Route::get('{record}/berkas', 'download')->whereNumber('record')->name('download');
        });
    }
});
