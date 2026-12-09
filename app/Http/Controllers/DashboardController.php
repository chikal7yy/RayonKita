<?php

namespace App\Http\Controllers;

use App\Models\JadwalPiket;
use App\Models\Jurnal;
use App\Models\JurnalIsian;
use App\Models\Keterlambatan;
use App\Models\Pembiasaan;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // admin dashboard: statistik pembiasaan, grafik keterlambatan, dan peringkat infak
    public function admin(Request $request)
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

        $keterlambatanQuery = Keterlambatan::query()
            ->when($selectedJurnal, function ($q) use ($selectedJurnal) {
                return $q->whereBetween('tanggal', [
                    $selectedJurnal->tanggal_mulai->toDateString(),
                    $selectedJurnal->tanggal_akhir->toDateString(),
                ]);
            })
            ->when($rayonId, function ($q) use ($rayonId) {
                return $q->where('rayon_id', $rayonId);
            });

        $totalKeterlambatan = (clone $keterlambatanQuery)->count();
        $totalSiswaTerlambat = (clone $keterlambatanQuery)->distinct('siswa_id')->count('siswa_id');
        $keterlambatanHariIni = Keterlambatan::whereDate('tanggal', now()->toDateString())
            ->when($rayonId, function ($q) use ($rayonId) {
                return $q->where('rayon_id', $rayonId);
            })
            ->count();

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
            'statistikKeterlambatan',
            'totalKeterlambatan',
            'totalSiswaTerlambat',
            'keterlambatanHariIni'
        ));
    }

    // ps dashboard: statistik pembiasaan dan ringkasan siswa rayon binaan
    public function ps(Request $request)
    {
        $ps = $request->user();
        $rayons = $ps->rayonBinaan()
            ->withCount('siswas')
            ->orderBy('nama_rayon')
            ->get();

        $rayonIds = $rayons->pluck('id')->all();
        $jurnals = Jurnal::confirmed()->orderByDesc('tanggal_mulai')->get();
        $jurnalId = $request->integer('jurnal_id') ?: ($jurnals->first()?->id);

        $totalSiswa = $rayons->sum('siswas_count');
        $totalTerlambat = empty($rayonIds)
            ? 0
            : Keterlambatan::whereIn('rayon_id', $rayonIds)->count();

        $totalInfak = empty($rayonIds)
            ? 0
            : (float) DB::table('tb_jurnals as j')
                ->join('tb_users as u', 'u.id', '=', 'j.user_id')
                ->whereIn('u.rayon_id', $rayonIds)
                ->whereNotNull('j.jenis_infak')
                ->where('j.melaksanakan', true)
                ->when($jurnalId, function ($q) use ($jurnalId) {
                    return $q->where('j.periode_id', $jurnalId);
                })
                ->sum('j.nominal');

        $pembiasaanStats = Pembiasaan::query()
            ->leftJoin('tb_jurnals as j', function ($join) use ($rayonIds, $jurnalId) {
                $join->on('tb_pembiasaans.id', '=', 'j.pembiasaan_id')
                    ->where('j.melaksanakan', '=', true);

                if ($jurnalId) {
                    $join->where('j.periode_id', '=', $jurnalId);
                }

                if (! empty($rayonIds)) {
                    $join->whereIn('j.user_id', function ($sub) use ($rayonIds) {
                        $sub->select('id')->from('tb_users')->whereIn('rayon_id', $rayonIds);
                    });
                } else {
                    $join->whereRaw('1 = 0');
                }
            })
            ->select(
                'tb_pembiasaans.id',
                'tb_pembiasaans.nama',
                'tb_pembiasaans.tipe',
                DB::raw('COUNT(j.id) as total_pelaksanaan'),
                DB::raw('COUNT(DISTINCT j.user_id) as total_siswa')
            )
            ->groupBy('tb_pembiasaans.id', 'tb_pembiasaans.nama', 'tb_pembiasaans.tipe', 'tb_pembiasaans.urutan')
            ->orderBy('tb_pembiasaans.urutan')
            ->get();

        $siswaStats = $ps->siswaBinaan()
            ->with('rayon')
            ->withCount([
                'jurnals as total_jurnal' => function ($q) use ($jurnalId) {
                    return $q->when($jurnalId, function ($jq) use ($jurnalId) {
                        return $jq->where('periode_id', $jurnalId);
                    });
                },
                'keterlambatans as total_terlambat',
            ])
            ->orderBy('name')
            ->get();

        return view('ps.dashboard', compact(
            'rayons',
            'jurnals',
            'jurnalId',
            'totalSiswa',
            'totalTerlambat',
            'totalInfak',
            'pembiasaanStats',
            'siswaStats'
        ));
    }

    // siswa dashboard: info rayon, notifikasi keterlambatan, progres jurnal, dan jadwal piket
    public function siswa(Request $request)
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

    // admin grafik/tabel: hitung peringkat total nominal infak per rayon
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

    // admin grafik/tabel: hitung jumlah keterlambatan dan siswa terlambat per rayon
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
