<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Models\Pembiasaan;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    // admin dashboard: statistik pembiasaan, keterlambatan, dan peringkat infak
    public function index(Request $request)
    {
        $jurnals = Jurnal::orderByDesc('tanggal_mulai')->get();
        $rayons = Rayon::orderBy('nama_rayon')->get();

        $jurnalId = $request->integer('jurnal_id') ?: null;
        $rayonId = $request->integer('rayon_id') ?: null;
        $urutanInfak = $request->input('urutan_infak', 'desc') === 'asc' ? 'asc' : 'desc';
        $urutanTelat = $request->input('urutan_telat', 'desc') === 'asc' ? 'asc' : 'desc';
        $selectedJurnal = $jurnalId ? $jurnals->firstWhere('id', $jurnalId) : null;

        $totalRayon = $rayons->count();
        $totalSiswa = User::where('role', User::ROLE_SISWA)->count();
        $totalPs = User::where('role', User::ROLE_PS)->count();
        $totalJurnalConfirmed = $jurnals->where('is_confirmed', true)->count();

        $pembiasaanStats = Pembiasaan::query()
            ->leftJoin('tb_jurnals as j', function ($join) use ($jurnalId, $rayonId) {
                $join->on('tb_pembiasaans.id', '=', 'j.pembiasaan_id')
                    ->where('j.melaksanakan', '=', true);

                if ($jurnalId) {
                    $join->where('j.periode_id', '=', $jurnalId);
                }

                if ($rayonId) {
                    $join->whereIn('j.user_id', function ($sub) use ($rayonId) {
                        $sub->select('id')
                            ->from('tb_users')
                            ->where('rayon_id', $rayonId);
                    });
                }
            })
            ->select(
                'tb_pembiasaans.id',
                'tb_pembiasaans.nama',
                'tb_pembiasaans.tipe',
                'tb_pembiasaans.kategori',
                DB::raw('COUNT(j.id) as total_pelaksanaan'),
                DB::raw('COUNT(DISTINCT j.user_id) as total_siswa')
            )
            ->groupBy('tb_pembiasaans.id', 'tb_pembiasaans.nama', 'tb_pembiasaans.tipe', 'tb_pembiasaans.kategori', 'tb_pembiasaans.urutan')
            ->orderBy('tb_pembiasaans.urutan')
            ->get();

        $peringkatInfak = $this->peringkatInfak($jurnalId, $urutanInfak);
        $statistikKeterlambatan = $this->statistikKeterlambatan($selectedJurnal, $urutanTelat);

        return view('admin.dashboard', compact(
            'totalRayon',
            'totalSiswa',
            'totalPs',
            'totalJurnalConfirmed',
            'jurnals',
            'rayons',
            'jurnalId',
            'rayonId',
            'urutanInfak',
            'urutanTelat',
            'pembiasaanStats',
            'peringkatInfak',
            'statistikKeterlambatan'
        ));
    }

    // admin tabel: hitung peringkat total nominal infak per rayon
    public function peringkatInfak(?int $jurnalId, string $urutan = 'desc')
    {
        return Rayon::query()
            ->leftJoin('tb_users as u', 'tb_rayons.id', '=', 'u.rayon_id')
            ->leftJoin('tb_jurnals as j', function ($join) use ($jurnalId) {
                $join->on('u.id', '=', 'j.user_id')
                    ->whereNotNull('j.jenis_infak')
                    ->where('j.melaksanakan', '=', true);

                if ($jurnalId) {
                    $join->where('j.periode_id', '=', $jurnalId);
                }
            })
            ->select(
                'tb_rayons.id',
                'tb_rayons.nama_rayon',
                DB::raw('COALESCE(SUM(j.nominal), 0) as total_nominal'),
                DB::raw('COUNT(j.id) as jumlah_laporan')
            )
            ->groupBy('tb_rayons.id', 'tb_rayons.nama_rayon')
            ->orderBy('total_nominal', $urutan)
            ->orderBy('tb_rayons.nama_rayon')
            ->get();
    }

    // admin tabel: hitung jumlah keterlambatan dan siswa terlambat per rayon
    public function statistikKeterlambatan(?Jurnal $jurnal, string $urutan = 'desc')
    {
        return Rayon::query()
            ->leftJoin('tb_keterlambatans as k', function ($join) use ($jurnal) {
                $join->on('tb_rayons.id', '=', 'k.rayon_id');

                if ($jurnal) {
                    $join->whereBetween('k.tanggal', [
                        $jurnal->tanggal_mulai->toDateString(),
                        $jurnal->tanggal_akhir->toDateString(),
                    ]);
                }
            })
            ->select(
                'tb_rayons.id',
                'tb_rayons.nama_rayon',
                DB::raw('COUNT(k.id) as total_terlambat'),
                DB::raw('COUNT(DISTINCT k.siswa_id) as siswa_terlambat')
            )
            ->groupBy('tb_rayons.id', 'tb_rayons.nama_rayon')
            ->orderBy('total_terlambat', $urutan)
            ->orderBy('tb_rayons.nama_rayon')
            ->get();
    }
}
