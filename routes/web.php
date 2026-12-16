<?php

use App\Http\Controllers\AsriController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ManageAsriController;
use App\Http\Controllers\ProgressReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AsriController::class, 'index'])->name('asri');
Route::get('/laporan', [AsriController::class, 'laporan'])->name('laporan');
Route::get('/laporan-mingguan/{report}/risalah', [ProgressReportController::class, 'minutes'])->name('reports.minutes');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('kelola')->name('kelola.')->group(function (): void {
        Route::get('/', [ManageAsriController::class, 'index'])->name('index');

        Route::post('/divisi', [ManageAsriController::class, 'storeDivision'])->name('divisions.store');
        Route::put('/divisi/{division}', [ManageAsriController::class, 'updateDivision'])->name('divisions.update');
        Route::delete('/divisi/{division}', [ManageAsriController::class, 'destroyDivision'])->name('divisions.destroy');

        Route::post('/modul', [ManageAsriController::class, 'storeModule'])->name('modules.store');
        Route::put('/modul/{module}', [ManageAsriController::class, 'updateModule'])->name('modules.update');
        Route::patch('/modul/{module}/status', [ManageAsriController::class, 'updateModuleStatus'])->name('modules.status');
        Route::delete('/modul/{module}', [ManageAsriController::class, 'destroyModule'])->name('modules.destroy');

        Route::get('/laporan-mingguan', [ProgressReportController::class, 'index'])->name('reports.index');
        Route::post('/laporan-mingguan', [ProgressReportController::class, 'store'])->name('reports.store');
        Route::put('/laporan-mingguan/{report}', [ProgressReportController::class, 'update'])->name('reports.update');
        Route::delete('/laporan-mingguan/{report}', [ProgressReportController::class, 'destroy'])->name('reports.destroy');
    });
});
