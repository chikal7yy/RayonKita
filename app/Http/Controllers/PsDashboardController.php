<?php

namespace App\Http\Controllers;

use App\Models\InfakTransaksi;
use App\Models\Keterlambatan;
use App\Models\Murid;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PsDashboardController extends Controller
{
    /** PS dashboard: ringkasan petty cash infak, bendahara rayon, dan keterlambatan siswa binaan. */
    public function index(Request $request): View
    {
        $ps = $request->user();
        $rayons = $ps->rayonBinaan()
            ->with('bendahara.user')
            ->withCount('siswas')
            ->orderBy('nama_rayon')
            ->get();

        $rayonIds = $rayons->pluck('id')->all();

        $totalSiswa = $rayons->sum('siswas_count');
        $totalTerlambat = empty($rayonIds)
            ? 0
            : Keterlambatan::whereIn('rayon_id', $rayonIds)->count();

        $ringkasanInfak = InfakTransaksi::ringkasanSaldo($rayonIds);

        $recentTransaksis = empty($rayonIds)
            ? collect()
            : InfakTransaksi::with(['rayon', 'murid.user', 'guru.user'])
                ->whereIn('rayon_id', $rayonIds)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(10)
                ->get();

        $muridInfakSums = empty($rayonIds)
            ? collect()
            : InfakTransaksi::query()
                ->whereIn('rayon_id', $rayonIds)
                ->whereNotNull('murid_id')
                ->where('tipe_transaksi', InfakTransaksi::TIPE_MASUK)
                ->selectRaw('murid_id, COALESCE(SUM(nominal), 0) as total_infak')
                ->groupBy('murid_id')
                ->pluck('total_infak', 'murid_id');

        $siswaStats = $ps->siswaBinaan()
            ->with(['rayon', 'murid'])
            ->withCount('keterlambatans as total_terlambat')
            ->orderBy('name')
            ->get()
            ->map(function ($siswa) use ($muridInfakSums) {
                $muridId = $siswa->murid?->id;
                $siswa->total_infak = $muridId ? (float) ($muridInfakSums[$muridId] ?? 0) : 0.0;

                return $siswa;
            });

        return view('ps.dashboard', compact(
            'rayons',
            'totalSiswa',
            'totalTerlambat',
            'ringkasanInfak',
            'recentTransaksis',
            'siswaStats'
        ));
    }
}
