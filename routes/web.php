<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileActivityController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FilePermissionController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\PublicShareController;
use App\Http\Controllers\ShareLinkController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');

    Route::post('/files', [FileController::class, 'store'])->name('files.store');
    Route::get('/files/{file}', [FileController::class, 'show'])->name('files.show');
    Route::get('/files/{file}/download', [FileController::class, 'download'])->name('files.download');
    Route::patch('/files/{file}/move', [FileController::class, 'move'])->name('files.move');
    Route::delete('/files/{file}', [FileController::class, 'destroy'])->name('files.destroy');
    Route::put('/files/{file}/permissions', [FilePermissionController::class, 'update'])->name('files.permissions');
    Route::get('/files/{file}/activity', [FileActivityController::class, 'show'])->name('files.activity');

    Route::post('/files/{file}/links', [ShareLinkController::class, 'store'])->name('links.store');
    Route::delete('/files/{file}/links/{link}', [ShareLinkController::class, 'destroy'])->name('links.destroy');
});

// Public share links: the token in the URL is the capability, only its hash is stored.
Route::prefix('s/{token}')->group(function () {
    Route::get('/', [PublicShareController::class, 'show'])->name('share.show');
    Route::post('/unlock', [PublicShareController::class, 'unlock'])->name('share.unlock');
    Route::get('/download', [PublicShareController::class, 'download'])->name('share.download');
});
