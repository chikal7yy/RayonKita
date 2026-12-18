<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSiswaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Export\AdminExportController;
use App\Http\Controllers\Export\PsExportController;
use App\Http\Controllers\InfakTransaksiController;
use App\Http\Controllers\KeterlambatanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PsBendaharaController;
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

    // Transaksi Infak & Petty Cash (Pantau)
    Route::get('infak', [InfakTransaksiController::class, 'adminIndex'])->name('infak.index');

    // Rayon read-only
    Route::get('rayon', [RayonController::class, 'index'])->name('rayon.index');
    Route::get('rayon/{id}', [RayonController::class, 'show'])->name('rayon.show');

    // Pengelola Data Murid
    Route::get('siswa', [AdminSiswaController::class, 'index'])->name('siswa.index');
    Route::post('siswa', [AdminSiswaController::class, 'store'])->name('siswa.store');
    Route::get('siswa/{id}', [AdminSiswaController::class, 'show'])->name('siswa.show');
    Route::put('siswa/{id}', [AdminSiswaController::class, 'update'])->name('siswa.update');
    Route::delete('siswa/{id}', [AdminSiswaController::class, 'destroy'])->name('siswa.destroy');

    // Export Excel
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

    Route::get('infak', [InfakTransaksiController::class, 'psIndex'])->name('infak.index');

    Route::get('bendahara', [PsBendaharaController::class, 'index'])->name('bendahara.index');
    Route::post('bendahara/assign', [PsBendaharaController::class, 'assign'])->name('bendahara.assign');
    Route::delete('bendahara/{muridId}', [PsBendaharaController::class, 'revoke'])->name('bendahara.revoke');

    Route::get('export/infak', [PsExportController::class, 'infak'])->name('export.infak');
    Route::get('export/keterlambatan', [PsExportController::class, 'keterlambatan'])->name('export.keterlambatan');

    Route::get('profil', [ProfileController::class, 'ps'])->name('profile');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Siswa (dan Bendahara jika ditunjuk PS)
Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');

    Route::get('infak', [InfakTransaksiController::class, 'siswaIndex'])->name('infak.index');
    Route::get('keterlambatan', [KeterlambatanController::class, 'siswaIndex'])->name('keterlambatan.index');

    Route::middleware('bendahara')->prefix('bendahara')->name('bendahara.')->group(function () {
        Route::get('infak', [InfakTransaksiController::class, 'bendaharaIndex'])->name('infak.index');
        Route::post('infak', [InfakTransaksiController::class, 'bendaharaStore'])->name('infak.store');
        Route::put('infak/{id}', [InfakTransaksiController::class, 'bendaharaUpdate'])->name('infak.update');
        Route::delete('infak/{id}', [InfakTransaksiController::class, 'bendaharaDestroy'])->name('infak.destroy');
    });

    Route::get('profil', [ProfileController::class, 'siswa'])->name('profile');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
