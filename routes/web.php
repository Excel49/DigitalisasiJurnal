<?php

use App\Http\Controllers\AdminAuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruJournalController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiswaJournalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/* ==================== PROFIL PENGGUNA (SEMUA PERAN TERAUTENTIKASI) ==================== */
Route::middleware('auth')->group(function (): void {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/media/profile-photo/{user}', [MediaController::class, 'profilePhoto'])->name('media.profile-photo');
});

/* ==================== MEDIA FOTO KEGIATAN (AUTH + RBAC ANTI-IDOR) ==================== */
Route::get('/media/activity-photo/{path}', [MediaController::class, 'activityPhoto'])
    ->where('path', '.*')
    ->middleware('auth')
    ->name('media.activity-photo');

/* ==================== PERAN SISWA ==================== */
Route::middleware(['auth', 'role:SISWA'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function (): void {
        Route::get('/dashboard', [SiswaJournalController::class, 'dashboard'])->name('dashboard');
        Route::get('/jurnal/input', [SiswaJournalController::class, 'create'])->name('journals.create');
        Route::get('/jurnal/riwayat', [SiswaJournalController::class, 'history'])->name('journals.history');
        Route::get('/jurnal/riwayat/{journal}', [SiswaJournalController::class, 'show'])->name('journals.show');
        Route::post('/journals', [SiswaJournalController::class, 'store'])->name('journals.store');
        Route::put('/journals/{journal}', [SiswaJournalController::class, 'update'])->name('journals.update');
        Route::patch('/journals/{journal}/soft-delete', [SiswaJournalController::class, 'softDelete'])->name('journals.soft-delete');
        Route::get('/print', [SiswaJournalController::class, 'print'])->name('journals.print');
    });

/* ==================== PERAN GURU PEMBIMBING ==================== */
Route::middleware(['auth', 'role:GURU'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function (): void {
        Route::get('/dashboard', [GuruJournalController::class, 'dashboard'])->name('dashboard');
        Route::get('/export/pdf', [GuruJournalController::class, 'exportOverallPdf'])->name('export.pdf');
        Route::get('/export/excel', [GuruJournalController::class, 'exportOverallExcel'])->name('export.excel');
        Route::get('/siswa/{student}', [GuruJournalController::class, 'showStudent'])->name('students.show');
        Route::get('/siswa/{student}/export/pdf', [GuruJournalController::class, 'exportStudentPdf'])->name('students.export.pdf');
        Route::get('/siswa/{student}/export/excel', [GuruJournalController::class, 'exportStudentExcel'])->name('students.export.excel');
        Route::patch('/journals/{journal}/approve', [GuruJournalController::class, 'approve'])->name('journals.approve');
        Route::patch('/journals/{journal}/revise', [GuruJournalController::class, 'revise'])->name('journals.revise');
    });

/* ==================== PERAN ADMINISTRATOR ==================== */
Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminAuditController::class, 'dashboard'])->name('dashboard');
    });
