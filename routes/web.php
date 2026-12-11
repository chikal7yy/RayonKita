<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSiswaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Export\AdminExportController;
use App\Http\Controllers\Export\PsExportController;
use App\Http\Controllers\JadwalPiketController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\KeterlambatanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PsDashboardController;
use App\Http\Controllers\RayonController;
use App\Http\Controllers\SiswaDashboardController;
use Illuminate\Support\Facades\Route;

// Login
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('home');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.authenticate');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->role . '.dashboard');
    })->name('dashboard');

    Route::get('/profil', function () {
        return redirect()->route(auth()->user()->role . '.profile');
    })->name('profile');
});

// Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('jurnal', [JurnalController::class, 'adminIndex'])->name('jurnal.index');
    Route::post('jurnal', [JurnalController::class, 'adminStore'])->name('jurnal.store');
    Route::put('jurnal/{id}', [JurnalController::class, 'adminUpdate'])->name('jurnal.update');
    Route::patch('jurnal/{id}/confirm', [JurnalController::class, 'confirm'])->name('jurnal.confirm');
    Route::delete('jurnal/{id}', [JurnalController::class, 'destroy'])->name('jurnal.destroy');

    // Rayon read-only (tidak ada tambah/ubah/hapus/ganti PS)
    Route::get('rayon', [RayonController::class, 'index'])->name('rayon.index');
    Route::get('rayon/{id}', [RayonController::class, 'show'])->name('rayon.show');

    // Pengelola Data Murid
    Route::get('siswa', [AdminSiswaController::class, 'index'])->name('siswa.index');
    Route::post('siswa', [AdminSiswaController::class, 'store'])->name('siswa.store');
    Route::get('siswa/{id}', [AdminSiswaController::class, 'show'])->name('siswa.show');
    Route::put('siswa/{id}', [AdminSiswaController::class, 'update'])->name('siswa.update');
    Route::delete('siswa/{id}', [AdminSiswaController::class, 'destroy'])->name('siswa.destroy');

    Route::get('export/download', [AdminExportController::class, 'download'])->name('export.download');
    Route::get('export/infak', [AdminExportController::class, 'infak'])->name('export.infak');
    Route::get('export/keterlambatan', [AdminExportController::class, 'keterlambatan'])->name('export.keterlambatan');
    Route::get('export/rayon', [AdminExportController::class, 'rayon'])->name('export.rayon');
    Route::get('export/rayon/{id}', [AdminExportController::class, 'rayonDetail'])->name('export.rayon.show');

    Route::get('profil', [ProfileController::class, 'admin'])->name('profile');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Pembimbing Siswa (PS)
Route::middleware(['auth', 'role:ps'])->prefix('ps')->name('ps.')->group(function () {
    Route::get('dashboard', [PsDashboardController::class, 'index'])->name('dashboard');

    Route::get('keterlambatan', [KeterlambatanController::class, 'psIndex'])->name('keterlambatan.index');
    Route::post('keterlambatan', [KeterlambatanController::class, 'psStore'])->name('keterlambatan.store');

    Route::get('jadwal-piket', [JadwalPiketController::class, 'psIndex'])->name('jadwal.index');
    Route::post('jadwal-piket', [JadwalPiketController::class, 'store'])->name('jadwal.store');
    Route::delete('jadwal-piket/{id}', [JadwalPiketController::class, 'destroy'])->name('jadwal.destroy');

    Route::get('export/mingguan', [PsExportController::class, 'mingguan'])->name('export.mingguan');
    Route::get('export/jadwal-piket', [PsExportController::class, 'jadwalPiket'])->name('export.jadwal_piket');
    Route::get('export/keterlambatan', [PsExportController::class, 'keterlambatan'])->name('export.keterlambatan');

    Route::get('profil', [ProfileController::class, 'ps'])->name('profile');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Siswa
Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');

    Route::get('jurnal', [JurnalController::class, 'index'])->name('jurnal.index');
    Route::post('jurnal', [JurnalController::class, 'store'])->name('jurnal.store');

    Route::get('keterlambatan', [KeterlambatanController::class, 'siswaIndex'])->name('keterlambatan.index');

    Route::get('jadwal-piket', [JadwalPiketController::class, 'siswaIndex'])->name('jadwal.index');

    Route::get('profil', [ProfileController::class, 'siswa'])->name('profile');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
