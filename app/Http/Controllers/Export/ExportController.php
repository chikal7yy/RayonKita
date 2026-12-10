<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;

use App\Models\Jurnal;
use App\Models\Pembiasaan;
use App\Models\Rayon;
use App\Support\SimpleXlsx;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class ExportController extends Controller
{
    // susun statistik pembiasaan untuk sheet Statistik Pembiasaan
    protected function buildStatistikPembiasaan(?int $jurnalId, ?array $rayonIds, ?int $pembiasaanId, bool $onlyConfirmed = false): array
    {
        $statQuery = Pembiasaan::query()
            ->leftJoin('tb_jurnals as j', function ($join) use ($jurnalId, $rayonIds, $onlyConfirmed) {
                $join->on('tb_pembiasaans.id', '=', 'j.pembiasaan_id')
                    ->where('j.melaksanakan', '=', true);

                if ($jurnalId) {
                    $join->where('j.periode_id', '=', $jurnalId);
                } elseif ($onlyConfirmed) {
                    $join->whereIn('j.periode_id', function ($sub) {
                        $sub->select('id')->from('tb_periodes')->where('is_confirmed', true);
                    });
                }

                if ($rayonIds !== null) {
                    if (empty($rayonIds)) {
                        $join->whereRaw('1 = 0');
                    } else {
                        $join->whereIn('j.user_id', function ($sub) use ($rayonIds) {
                            $sub->select('id')->from('tb_users')->whereIn('rayon_id', $rayonIds);
                        });
                    }
                }
            })
            ->when($pembiasaanId, function ($q) use ($pembiasaanId) {
                return $q->where('tb_pembiasaans.id', $pembiasaanId);
            })
            ->select(
                'tb_pembiasaans.nama',
                'tb_pembiasaans.tipe',
                'tb_pembiasaans.kategori',
                DB::raw('COUNT(j.id) as total_pelaksanaan'),
                DB::raw('COUNT(DISTINCT j.user_id) as total_siswa')
            )
            ->groupBy('tb_pembiasaans.id', 'tb_pembiasaans.nama', 'tb_pembiasaans.tipe', 'tb_pembiasaans.kategori', 'tb_pembiasaans.urutan')
            ->orderBy('tb_pembiasaans.urutan')
            ->get();

        return $statQuery->map(function ($row) {
            return [
                $row->nama,
                ucfirst($row->tipe),
                ucfirst($row->kategori),
                (int) $row->total_siswa,
                (int) $row->total_pelaksanaan,
            ];
        })->all();
    }

    // susun rekap nominal infak per Rayon
    protected function buildRekapInfakRayon(?int $jurnalId, ?array $rayonIds, bool $onlyConfirmed = false, string $urutan = 'desc'): array
    {
        $infakPerRayon = Rayon::query()
            ->when($rayonIds !== null, function ($q) use ($rayonIds) {
                return empty($rayonIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('tb_rayons.id', $rayonIds);
            })
            ->leftJoin('tb_users as u', 'tb_rayons.id', '=', 'u.rayon_id')
            ->leftJoin('tb_jurnals as j', function ($join) use ($jurnalId, $onlyConfirmed) {
                $join->on('u.id', '=', 'j.user_id')
                    ->whereNotNull('j.jenis_infak')
                    ->where('j.melaksanakan', '=', true);

                if ($jurnalId) {
                    $join->where('j.periode_id', '=', $jurnalId);
                } elseif ($onlyConfirmed) {
                    $join->whereIn('j.periode_id', function ($sub) {
                        $sub->select('id')->from('tb_periodes')->where('is_confirmed', true);
                    });
                }
            })
            ->select(
                'tb_rayons.nama_rayon',
                DB::raw('COUNT(j.id) as jumlah_laporan'),
                DB::raw('COALESCE(SUM(j.nominal), 0) as total_nominal')
            )
            ->groupBy('tb_rayons.id', 'tb_rayons.nama_rayon')
            ->orderBy('total_nominal', $urutan)
            ->orderBy('tb_rayons.nama_rayon')
            ->get();

        return $infakPerRayon->map(function ($r, $idx) {
            return [
                $idx + 1,
                $r->nama_rayon,
                (int) $r->jumlah_laporan,
                (float) $r->total_nominal,
            ];
        })->all();
    }

    // simpan objek SimpleXlsx ke file sementara lalu kirim sebagai respons unduhan
    protected function downloadXlsx(SimpleXlsx $xlsx, string $fileName)
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'rk_xlsx_');
        $xlsxPath = $tmpPath . '.xlsx';
        @unlink($tmpPath);
        $xlsx->save($xlsxPath);

        return response()->download($xlsxPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // bentuk nama file .xlsx sesuai filter
    protected function buildFileName(?Pembiasaan $pembiasaan, ?Rayon $rayon, ?Jurnal $jurnal): string
    {
        $parts = ['laporan'];

        if ($pembiasaan) {
            $parts[] = Str::slug($pembiasaan->nama, '_');
        }

        if ($rayon) {
            $parts[] = Str::slug($rayon->nama_rayon, '_');
        }

        if ($jurnal) {
            $parts[] = Str::slug($jurnal->nama, '_');
        }

        if (count($parts) === 1) {
            $parts[] = 'semua_pembiasaan_semua_rayon';
        }

        return implode('_', $parts) . '.xlsx';
    }
}
