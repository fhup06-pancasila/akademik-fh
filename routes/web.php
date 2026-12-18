<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OpenIdConnectController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::get('/auth/redirect', [OpenIdConnectController::class, 'redirect'])->name('oidc.redirect');
    Route::get('/auth/callback', [OpenIdConnectController::class, 'callback'])->name('oidc.callback');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::view('/', 'dashboard')->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/akses-prodi', [\App\Http\Controllers\ProgramAccessController::class, 'index'])->name('master.access.index');
    Route::put('/akses-prodi/{userId}', [\App\Http\Controllers\ProgramAccessController::class, 'update'])
        ->whereNumber('userId')->name('master.access.update');

    Route::prefix('khs')->name('khs.')->controller(\App\Http\Controllers\KhsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/analisis', 'analysis')->name('analysis');
        Route::get('/log', 'log')->name('log');
        Route::get('/{student}', 'show')->whereNumber('student')->name('show');
        Route::post('/{student}', 'save')->whereNumber('student')->name('store');
        Route::put('/{student}/{grade}', 'save')->whereNumber(['student', 'grade'])->name('update');
        Route::patch('/{student}/{grade}', 'toggle')->whereNumber(['student', 'grade'])->name('toggle');
    });

    Route::prefix('master/{master}')->name('master.')->group(function () {
        Route::get('/', [\App\Http\Controllers\AcademicMasterController::class, 'index'])->name('index');
        Route::get('/tambah', [\App\Http\Controllers\AcademicMasterController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\AcademicMasterController::class, 'store'])->name('store');
        Route::get('/template', [\App\Http\Controllers\AcademicMasterController::class, 'template'])->name('template');
        Route::post('/impor', [\App\Http\Controllers\AcademicMasterController::class, 'import'])->name('import');
        Route::get('/{record}/edit', [\App\Http\Controllers\AcademicMasterController::class, 'edit'])
            ->where('record', '[A-Za-z0-9]+')->name('edit');
        Route::put('/{record}', [\App\Http\Controllers\AcademicMasterController::class, 'update'])
            ->where('record', '[A-Za-z0-9]+')->name('update');
    });
});
