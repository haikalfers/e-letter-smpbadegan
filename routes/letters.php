<?php

use App\Http\Controllers\LetterRequestController;
use App\Http\Controllers\LetterTypeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:admin'])->prefix('admin')->group(function () {
    Route::match(['post', 'put'], 'template-preview/{type?}', [LetterTypeController::class, 'preview'])->name('types.preview');
    Route::resource('types', LetterTypeController::class)->except('show');
    Route::post('pengajuan/{letter}/status', [LetterRequestController::class, 'process'])->name('requests.process');
});
Route::middleware(['auth', 'password.changed', 'role:admin,guru,siswa'])->controller(LetterRequestController::class)->group(function () {
    Route::get('pengajuan', 'index')->name('requests.index');
    Route::get('pengajuan/baru', 'create')->name('requests.create');
    Route::post('pengajuan', 'save')->name('requests.store');
    Route::get('pengajuan/{letter}', 'show')->name('requests.show');
    Route::get('pengajuan/{letter}/revisi', 'edit')->name('requests.edit');
    Route::put('pengajuan/{letter}', 'save')->name('requests.update');
    Route::post('pengajuan/{letter}/batal', 'cancel')->name('requests.cancel');
    Route::get('lampiran/{attachment}', 'attachment')->name('attachments.show');
});
