<?php

use App\Http\Controllers\AdminAuditController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruJournalController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiswaAttendanceController;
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

/* ==================== MEDIA FOTO & TANDA TANGAN (AUTH + RBAC ANTI-IDOR) ==================== */
Route::get('/media/activity-photo/{path}', [MediaController::class, 'activityPhoto'])
    ->where('path', '.*')
    ->middleware('auth')
    ->name('media.activity-photo');

Route::get('/media/signature/{path}', [MediaController::class, 'signature'])
    ->where('path', '.*')
    ->middleware('auth')
    ->name('media.signature');

Route::get('/media/attendance-selfie/{path}', [MediaController::class, 'attendanceSelfie'])
    ->where('path', '.*')
    ->middleware('auth')
    ->name('media.attendance-selfie');

/* ==================== PERAN SISWA ==================== */
Route::middleware(['auth', 'role:SISWA'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function (): void {
        Route::get('/dashboard', [SiswaJournalController::class, 'dashboard'])->name('dashboard');
        Route::get('/absensi', [SiswaAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/absensi/lokasi', [SiswaAttendanceController::class, 'saveLocation'])->name('attendance.location');
        Route::post('/absensi/masuk', [SiswaAttendanceController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('/absensi/keluar', [SiswaAttendanceController::class, 'checkOut'])->name('attendance.check-out');
        Route::get('/jurnal/input', [SiswaJournalController::class, 'create'])->name('journals.create');
        Route::get('/jurnal/riwayat', [SiswaJournalController::class, 'history'])->name('journals.history');
        Route::get('/jurnal/riwayat/{journal}', [SiswaJournalController::class, 'show'])->name('journals.show');
        Route::post('/journals/draft', [SiswaJournalController::class, 'saveDraft'])->name('journals.draft');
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
        Route::get('/siswa', [GuruJournalController::class, 'students'])->name('students.index');
        Route::get('/siswa/{student}', [GuruJournalController::class, 'showStudent'])->name('students.show');
        Route::get('/rekap', [GuruJournalController::class, 'rekap'])->name('rekap');
        Route::get('/export/pdf', [GuruJournalController::class, 'exportOverallPdf'])->name('export.pdf');
        Route::get('/export/excel', [GuruJournalController::class, 'exportOverallExcel'])->name('export.excel');
        Route::get('/siswa/{student}/export/pdf', [GuruJournalController::class, 'exportStudentPdf'])->name('students.export.pdf');
        Route::get('/siswa/{student}/export/excel', [GuruJournalController::class, 'exportStudentExcel'])->name('students.export.excel');
        Route::patch('/journals/{journal}/approve', [GuruJournalController::class, 'approve'])->name('journals.approve');
        Route::patch('/journals/{journal}/revise', [GuruJournalController::class, 'revise'])->name('journals.revise');
    });

/* ==================== PERAN ADMINISTRATOR / HUBIN ==================== */
Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminAuditController::class, 'dashboard'])->name('dashboard');

        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/tambah', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/template-csv', [AdminUserController::class, 'downloadTemplateCsv'])->name('users.template-csv');
        Route::post('/pengguna/import', [AdminUserController::class, 'importCsv'])->name('users.import');
        Route::get('/pengguna/{managedUser}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{managedUser}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/pengguna/{managedUser}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::patch('/pengguna/{managedUser}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');

        Route::get('/rekap', [AdminAuditController::class, 'rekap'])->name('rekap');
        Route::get('/export/pdf', [AdminAuditController::class, 'exportOverallPdf'])->name('export.pdf');
        Route::get('/export/excel', [AdminAuditController::class, 'exportOverallExcel'])->name('export.excel');
        Route::get('/siswa/{student}/export/pdf', [AdminAuditController::class, 'exportStudentPdf'])->name('students.export.pdf');
        Route::get('/siswa/{student}/export/excel', [AdminAuditController::class, 'exportStudentExcel'])->name('students.export.excel');
    });
