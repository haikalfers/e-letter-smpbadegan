<?php

use App\Http\Controllers\IssueController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:admin'])->controller(IssueController::class)->prefix('admin/surat/{letter}')->group(function () {
    Route::get('pratinjau', 'preview')->name('letters.preview');
    Route::post('terbit', 'issue')->name('letters.issue');
    Route::post('terbit-ulang', 'reissue')->name('letters.reissue');
});
Route::get('surat/{letter}/pdf', [IssueController::class, 'download'])->middleware(['auth', 'password.changed'])->name('letters.download');
