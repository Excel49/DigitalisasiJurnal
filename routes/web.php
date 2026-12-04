<?php

use App\Http\Controllers\AdminAuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruJournalController;
use App\Http\Controllers\SiswaJournalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/* ==================== PERAN SISWA ==================== */
Route::middleware(['auth', 'role:SISWA'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/dashboard', [SiswaJournalController::class, 'dashboard'])->name('dashboard');
        Route::post('/journals', [SiswaJournalController::class, 'store'])->name('journals.store');
        Route::put('/journals/{journal}', [SiswaJournalController::class, 'update'])->name('journals.update');
        Route::patch('/journals/{journal}/soft-delete', [SiswaJournalController::class, 'softDelete'])->name('journals.soft-delete');
        Route::get('/print', [SiswaJournalController::class, 'print'])->name('journals.print');
    });

/* ==================== PERAN GURU PEMBIMBING ==================== */
Route::middleware(['auth', 'role:GURU'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('/dashboard', [GuruJournalController::class, 'dashboard'])->name('dashboard');
        Route::patch('/journals/{journal}/approve', [GuruJournalController::class, 'approve'])->name('journals.approve');
        Route::patch('/journals/{journal}/revise', [GuruJournalController::class, 'revise'])->name('journals.revise');
    });

/* ==================== PERAN ADMINISTRATOR ==================== */
Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminAuditController::class, 'dashboard'])->name('dashboard');
    });
