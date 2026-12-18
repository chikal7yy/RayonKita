<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\InfakTransaksi;
use App\Models\Rayon;
use App\Support\SimpleXlsx;
use Illuminate\Support\Facades\DB;

abstract class ExportController extends Controller
{
    /** Susun rekap saldo petty cash infak per Rayon. */
    protected function buildRekapInfakRayon(
        ?array $rayonIds,
        ?string $tanggalMulai = null,
        ?string $tanggalAkhir = null,
        string $urutan = 'desc'
    ): array {
        $rows = Rayon::query()
            ->when($rayonIds !== null, function ($q) use ($rayonIds) {
                return empty($rayonIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('tb_rayons.id', $rayonIds);
            })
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

        return $rows->map(function ($r, int $idx) {
            return [
                $idx + 1,
                $r->nama_rayon,
                (int) $r->jumlah_transaksi,
                (float) $r->saldo_pagi_berbagi,
                (float) $r->saldo_infak_masjid,
                (float) $r->total_masuk,
                (float) $r->total_keluar,
                (float) $r->total_saldo,
            ];
        })->all();
    }

    /** Susun daftar transaksi petty cash infak. */
    protected function buildDetailTransaksiInfak(
        ?array $rayonIds,
        ?string $jenisInfak = null,
        ?string $tipeTransaksi = null,
        ?string $tanggalMulai = null,
        ?string $tanggalAkhir = null
    ): array {
        $items = InfakTransaksi::with(['rayon', 'murid.user', 'guru.user', 'creator'])
            ->when($rayonIds !== null, function ($q) use ($rayonIds) {
                return empty($rayonIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('rayon_id', $rayonIds);
            })
            ->when($jenisInfak, fn ($q) => $q->where('jenis_infak', $jenisInfak))
            ->when($tipeTransaksi, fn ($q) => $q->where('tipe_transaksi', $tipeTransaksi))
            ->when($tanggalMulai, fn ($q) => $q->whereDate('tanggal', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('tanggal', '<=', $tanggalAkhir))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return $items->map(function (InfakTransaksi $item, int $idx) {
            $masuk = $item->tipe_transaksi === InfakTransaksi::TIPE_MASUK ? (float) $item->nominal : 0.0;
            $keluar = $item->tipe_transaksi === InfakTransaksi::TIPE_KELUAR ? (float) $item->nominal : 0.0;

            return [
                $idx + 1,
                $item->kode_transaksi,
                $item->tanggal->format('d/m/Y'),
                $item->rayon?->nama_rayon ?? '-',
                $item->jenisLabel(),
                $item->tipeLabel(),
                $item->murid?->user?->name ?? '-',
                $item->guru?->user?->name ?? '-',
                $item->keterangan,
                $masuk,
                $keluar,
                $item->creator?->name ?? '-',
            ];
        })->all();
    }

    /** Simpan objek SimpleXlsx ke file sementara lalu kirim sebagai respons unduhan. */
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
}
