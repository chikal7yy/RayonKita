<?php

namespace App\Http\Controllers;

use App\Models\JadwalPiket;
use App\Models\Jurnal;
use App\Models\JurnalIsian;
use App\Models\Pembiasaan;
use Illuminate\Http\Request;

class SiswaDashboardController extends Controller
{
    // siswa dashboard: info rayon, notifikasi keterlambatan, progres jurnal, dan jadwal piket
    public function index(Request $request)
    {
        $siswa = $request->user()->load('rayon.ps');
        $totalKeterlambatan = $siswa->keterlambatans()->count();

        $jurnals = Jurnal::confirmed()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->reverse()
            ->values();

        $jumlahHarian = Pembiasaan::where('tipe', Pembiasaan::TIPE_HARIAN)->count();
        $jumlahMingguan = Pembiasaan::where('tipe', Pembiasaan::TIPE_MINGGUAN)->count();

        $jurnalCards = $jurnals->map(function (Jurnal $jurnal) use ($siswa, $jumlahHarian, $jumlahMingguan) {
            $jumlahHari = $jurnal->tanggal_mulai->diffInDays($jurnal->tanggal_akhir) + 1;
            $totalTarget = ($jumlahHarian * $jumlahHari) + $jumlahMingguan;
            $terisi = JurnalIsian::where('user_id', $siswa->id)
                ->where('periode_id', $jurnal->id)
                ->count();

            $persen = $totalTarget > 0 ? min(100, (int) round(($terisi / $totalTarget) * 100)) : 0;

            return [
                'jurnal' => $jurnal,
                'terisi' => $terisi,
                'total' => $totalTarget,
                'persen' => $persen,
                'lengkap' => $totalTarget > 0 && $terisi >= $totalTarget,
            ];
        });

        $jadwalPiket = collect();
        if ($siswa->rayon_id) {
            $jadwalPiket = JadwalPiket::with('siswa')
                ->where('rayon_id', $siswa->rayon_id)
                ->get()
                ->groupBy('hari');
        }

        $daftarHari = JadwalPiket::HARI;

        return view('siswa.dashboard', compact(
            'siswa',
            'jurnalCards',
            'totalKeterlambatan',
            'jadwalPiket',
            'daftarHari'
        ));
    }
}
