<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Models\Keterlambatan;
use App\Models\Pembiasaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PsDashboardController extends Controller
{
    // ps dashboard: statistik pembiasaan dan ringkasan siswa rayon binaan
    public function index(Request $request)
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
}
