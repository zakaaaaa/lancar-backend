<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\DosenController;
use App\Http\Controllers\API\MahasiswaController;
use App\Http\Controllers\API\AbsensiController;

// Handle OPTIONS preflight untuk CORS
Route::options('{any}', function () {
    return response('', 200);
})->where('any', '.*');

// Public routes (tidak perlu login)
Route::post('auth/login', [AuthController::class, 'login']);

// Protected routes (perlu login)
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // Admin routes
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        // Dashboard
        Route::get('dashboard', [AdminController::class, 'dashboard']);
        
        // CRUD Dosen
        Route::get('dosens', [AdminController::class, 'getDosens']);
        Route::post('dosens', [AdminController::class, 'storeDosen']);
        Route::put('dosens/{id}', [AdminController::class, 'updateDosen']);
        Route::delete('dosens/{id}', [AdminController::class, 'destroyDosen']);
        
        // CRUD Mahasiswa
        Route::get('mahasiswas', [AdminController::class, 'getMahasiswas']);
        Route::post('mahasiswas', [AdminController::class, 'storeMahasiswa']);
        Route::post('mahasiswas/import', [AdminController::class, 'importMahasiswa']);
        Route::put('mahasiswas/{id}', [AdminController::class, 'updateMahasiswa']);
        Route::delete('mahasiswas/{id}', [AdminController::class, 'destroyMahasiswa']);
        
        // Manajemen Periode Seminar
        Route::get('periode-seminar', [AdminController::class, 'getPeriodeSeminar']);
        Route::post('periode-seminar', [AdminController::class, 'storePeriodeSeminar']);
        Route::put('periode-seminar/{id}', [AdminController::class, 'updatePeriodeSeminar']);
        Route::delete('periode-seminar/{id}', [AdminController::class, 'destroyPeriodeSeminar']);
        
        // Penjadwalan Seminar
        Route::get('pendaftaran/siap-dijadwal', [AdminController::class, 'getPendaftaranSiapDijadwal']);
        Route::get('jadwal-seminar', [AdminController::class, 'getJadwalSeminar']);
        Route::post('jadwal-seminar', [AdminController::class, 'storeJadwalSeminar']);
        Route::put('jadwal-seminar/{id}', [AdminController::class, 'updateJadwalSeminar']);
        Route::post('jadwal-seminar/{id}/publish', [AdminController::class, 'publishJadwal']);
        
        // Rekapitulasi Nilai
        Route::get('rekapitulasi-nilai', [AdminController::class, 'getRekapitulasiNilai']);
        Route::get('rekapitulasi-nilai/export', [AdminController::class, 'exportRekapitulasiNilai']);
    });

    // Dosen routes
    Route::prefix('dosen')->middleware('role:dosen')->group(function () {
        // Dashboard
        Route::get('dashboard', [DosenController::class, 'dashboard']);
        
        // Manajemen Persetujuan
        Route::get('pendaftaran/menunggu-acc', [DosenController::class, 'getPendaftaranMenungguAcc']);
        Route::get('pendaftaran/{id}', [DosenController::class, 'getPendaftaranDetail']);
        Route::post('pendaftaran/{id}/approve', [DosenController::class, 'approvePendaftaran']);
        Route::post('pendaftaran/{id}/reject', [DosenController::class, 'rejectPendaftaran']);
        Route::get('pendaftaran/{id}/download/{fileType}', [DosenController::class, 'downloadFile']);
        
        // Jadwal Seminar
        Route::get('jadwal-seminar', [DosenController::class, 'getJadwalSeminar']);
        
        // Input Nilai
        Route::post('jadwal-seminar/{id}/nilai', [DosenController::class, 'inputNilai']);
    });

    // Mahasiswa routes
    Route::prefix('mahasiswa')->middleware('role:mahasiswa')->group(function () {
        // Dashboard
        Route::get('dashboard', [MahasiswaController::class, 'dashboard']);
        
        // Pendaftaran Seminar
        Route::get('pendaftaran', [MahasiswaController::class, 'getPendaftaran']);
        Route::post('pendaftaran', [MahasiswaController::class, 'storePendaftaran']);
        Route::put('pendaftaran/{id}', [MahasiswaController::class, 'updatePendaftaran']);
        Route::get('dosens', [MahasiswaController::class, 'getDosens']);
        
        // Upload File
        Route::post('pendaftaran/{id}/upload-laporan', [MahasiswaController::class, 'uploadLaporan']);
        Route::post('pendaftaran/{id}/upload-transkrip', [MahasiswaController::class, 'uploadTranskrip']);
        Route::post('pendaftaran/{id}/upload-khs', [MahasiswaController::class, 'uploadKhs']);
        
        // Jadwal Seminar
        Route::get('jadwal-seminar', [MahasiswaController::class, 'getJadwalSeminar']);
        
        // Nilai
        Route::get('nilai', [MahasiswaController::class, 'getNilai']);
    });

    // Absensi routes
    Route::prefix('absensi')->group(function () {
        Route::post('checkin', [AbsensiController::class, 'absen']);
        Route::get('history', [AbsensiController::class, 'getAbsensiHistory']);
        Route::get('jadwal/{jadwalId}', [AbsensiController::class, 'getAbsensiByJadwal']);
    });
});