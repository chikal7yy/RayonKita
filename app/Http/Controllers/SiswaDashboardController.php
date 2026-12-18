<?php

namespace App\Http\Controllers;

use App\Models\InfakTransaksi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiswaDashboardController extends Controller
{
    /** Siswa dashboard: info rayon, bendahara rayon, keterlambatan, dan ringkasan infak (read-only). */
    public function index(Request $request): View
    {
        $siswa = $request->user()->load(['rayon.ps', 'rayon.bendahara.user', 'murid']);
        $totalKeterlambatan = $siswa->keterlambatans()->count();
        $murid = $siswa->murid;

        $ringkasanInfak = $siswa->rayon_id
            ? InfakTransaksi::ringkasanSaldo([$siswa->rayon_id])
            : InfakTransaksi::ringkasanSaldo([]);

        $riwayatInfakTerbaru = $murid
            ? InfakTransaksi::with(['guru.user', 'creator'])
                ->where('murid_id', $murid->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        $totalInfakPribadi = $murid
            ? (float) InfakTransaksi::where('murid_id', $murid->id)
                ->where('tipe_transaksi', InfakTransaksi::TIPE_MASUK)
                ->sum('nominal')
            : 0.0;

        return view('siswa.dashboard', compact(
            'siswa',
            'totalKeterlambatan',
            'ringkasanInfak',
            'riwayatInfakTerbaru',
            'totalInfakPribadi'
        ));
    }
}
