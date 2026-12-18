<?php

namespace App\Http\Controllers;

use App\Models\InfakTransaksi;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /** Admin dashboard: ringkasan petty cash infak (Pagi Berbagi & Infak Masjid) & keterlambatan. */
    public function index(Request $request): View
    {
        $rayons = Rayon::orderBy('nama_rayon')->get();

        $rayonId = $request->integer('rayon_id') ?: null;
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalAkhir = $request->input('tanggal_akhir');
        $urutanInfak = $request->input('urutan_infak', 'desc') === 'asc' ? 'asc' : 'desc';
        $urutanTelat = $request->input('urutan_telat', 'desc') === 'asc' ? 'asc' : 'desc';

        $totalRayon = $rayons->count();
        $totalSiswa = User::where('role', User::ROLE_SISWA)->count();
        $totalPs = User::where('role', User::ROLE_PS)->count();

        $ringkasanInfak = InfakTransaksi::ringkasanSaldo($rayonId ? [$rayonId] : null);
        $peringkatInfak = $this->peringkatInfak($tanggalMulai, $tanggalAkhir, $urutanInfak);
        $statistikKeterlambatan = $this->statistikKeterlambatan($tanggalMulai, $tanggalAkhir, $urutanTelat);

        return view('admin.dashboard', compact(
            'totalRayon',
            'totalSiswa',
            'totalPs',
            'rayons',
            'rayonId',
            'tanggalMulai',
            'tanggalAkhir',
            'urutanInfak',
            'urutanTelat',
            'ringkasanInfak',
            'peringkatInfak',
            'statistikKeterlambatan'
        ));
    }

    /** Hitung rekap & peringkat petty cash infak per rayon. */
    public function peringkatInfak(?string $tanggalMulai, ?string $tanggalAkhir, string $urutan = 'desc')
    {
        return Rayon::query()
            ->leftJoin('tb_infak_transaksis as t', function ($join) use ($tanggalMulai, $tanggalAkhir) {
                $join->on('tb_rayons.id', '=', 't.rayon_id');

                if ($tanggalMulai) {
                    $join->whereDate('t.tanggal', '>=', $tanggalMulai);
                }
                if ($tanggalAkhir) {
                    $join->whereDate('t.tanggal', '<=', $tanggalAkhir);
                }
            })
            ->select(
                'tb_rayons.id',
                'tb_rayons.nama_rayon',
                DB::raw("COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'masuk' AND t.jenis_infak = 'pagi_berbagi' THEN t.nominal ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'keluar' AND t.jenis_infak = 'pagi_berbagi' THEN t.nominal ELSE 0 END), 0) as saldo_pagi_berbagi"),
                DB::raw("COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'masuk' AND t.jenis_infak = 'infak_masjid' THEN t.nominal ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'keluar' AND t.jenis_infak = 'infak_masjid' THEN t.nominal ELSE 0 END), 0) as saldo_infak_masjid"),
                DB::raw("COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'masuk' THEN t.nominal ELSE 0 END), 0) as total_masuk"),
                DB::raw("COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'keluar' THEN t.nominal ELSE 0 END), 0) as total_keluar"),
                DB::raw("COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'masuk' THEN t.nominal ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN t.tipe_transaksi = 'keluar' THEN t.nominal ELSE 0 END), 0) as total_saldo"),
                DB::raw('COUNT(t.id) as jumlah_transaksi')
            )
            ->groupBy('tb_rayons.id', 'tb_rayons.nama_rayon')
            ->orderBy('total_saldo', $urutan)
            ->orderBy('tb_rayons.nama_rayon')
            ->get();
    }

    /** Hitung jumlah keterlambatan dan siswa terlambat per rayon. */
    public function statistikKeterlambatan(?string $tanggalMulai, ?string $tanggalAkhir, string $urutan = 'desc')
    {
        return Rayon::query()
            ->leftJoin('tb_keterlambatans as k', function ($join) use ($tanggalMulai, $tanggalAkhir) {
                $join->on('tb_rayons.id', '=', 'k.rayon_id');

                if ($tanggalMulai) {
                    $join->whereDate('k.tanggal', '>=', $tanggalMulai);
                }
                if ($tanggalAkhir) {
                    $join->whereDate('k.tanggal', '<=', $tanggalAkhir);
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
