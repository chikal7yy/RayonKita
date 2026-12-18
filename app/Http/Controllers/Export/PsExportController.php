<?php

namespace App\Http\Controllers\Export;

use App\Models\InfakTransaksi;
use App\Models\Keterlambatan;
use App\Models\Rayon;
use App\Support\Hari;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PsExportController extends ExportController
{
    /** PS export excel: unduh laporan petty cash infak rayon binaan. */
    public function infak(Request $request)
    {
        $binaanRayonIds = $request->user()->binaanRayonIds();

        $validated = $request->validate([
            'rayon_id' => ['nullable', 'integer', Rule::in($binaanRayonIds)],
            'jenis_infak' => ['nullable', Rule::in(array_keys(InfakTransaksi::JENIS_INFAK))],
            'tipe_transaksi' => ['nullable', Rule::in(array_keys(InfakTransaksi::TIPE_TRANSAKSI))],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $selectedRayonId = $validated['rayon_id'] ?? null;
        $rayonIds = $selectedRayonId ? [$selectedRayonId] : $binaanRayonIds;
        $jenis = $validated['jenis_infak'] ?? null;
        $tipe = $validated['tipe_transaksi'] ?? null;
        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalAkhir = $validated['tanggal_akhir'] ?? null;

        $rowsRekap = $this->buildRekapInfakRayon($rayonIds, $tanggalMulai, $tanggalAkhir);
        $rowsTransaksi = $this->buildDetailTransaksiInfak($rayonIds, $jenis, $tipe, $tanggalMulai, $tanggalAkhir);

        $xlsx = (new SimpleXlsx)
            ->addSheet('Rekap Infak Rayon', [
                'Peringkat',
                'Rayon',
                'Jumlah Transaksi',
                'Saldo Pagi Berbagi (Rp)',
                'Saldo Infak Masjid (Rp)',
                'Total Masuk (Rp)',
                'Total Keluar (Rp)',
                'Total Saldo (Rp)',
            ], $rowsRekap)
            ->addSheet('Transaksi Petty Cash', [
                'No',
                'Kode Transaksi',
                'Tanggal',
                'Rayon',
                'Jenis Infak',
                'Tipe',
                'Murid',
                'Guru',
                'Keterangan',
                'Masuk (Rp)',
                'Keluar (Rp)',
                'Dicatat Oleh',
            ], $rowsTransaksi);

        $rayonForFile = $selectedRayonId ?: (count($binaanRayonIds) === 1 ? $binaanRayonIds[0] : null);
        $rayonModel = $rayonForFile ? Rayon::find($rayonForFile) : null;
        $fileName = 'petty_cash_infak' . ($rayonModel ? '_' . Str::slug($rayonModel->nama_rayon, '_') : '') . '.xlsx';

        return $this->downloadXlsx($xlsx, $fileName);
    }

    /** PS export excel: unduh laporan keterlambatan siswa rayon binaan. */
    public function keterlambatan(Request $request)
    {
        $binaanRayonIds = $request->user()->binaanRayonIds();

        $validatedData = $request->validate([
            'rayon_id' => ['nullable', 'integer', Rule::in($binaanRayonIds)],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $selectedRayonId = $validatedData['rayon_id'] ?? null;
        $tanggalMulai = $validatedData['tanggal_mulai'] ?? null;
        $tanggalAkhir = $validatedData['tanggal_akhir'] ?? null;
        $rayonIds = $selectedRayonId ? [$selectedRayonId] : $binaanRayonIds;

        $items = Keterlambatan::with(['rayon', 'siswa'])
            ->when(empty($rayonIds), fn ($q) => $q->whereRaw('1 = 0'), fn ($q) => $q->whereIn('rayon_id', $rayonIds))
            ->when($tanggalMulai, fn ($q) => $q->whereDate('tanggal', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('tanggal', '<=', $tanggalAkhir))
            ->orderByDesc('tanggal')
            ->orderByDesc('jam')
            ->get();

        $rowsDetail = $items->map(function (Keterlambatan $item, int $idx) {
            return [
                $idx + 1,
                $item->rayon?->nama_rayon ?? '-',
                $item->siswa?->name ?? '-',
                $item->tanggal->format('d/m/Y'),
                Hari::dari($item->tanggal),
                substr((string) $item->jam, 0, 5),
            ];
        })->all();

        $rowsRekap = $items->groupBy('siswa_id')
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'rayon' => $first->rayon?->nama_rayon ?? '-',
                    'nama' => $first->siswa?->name ?? '-',
                    'total' => $group->count(),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->map(fn ($r, int $idx) => [$idx + 1, $r['rayon'], $r['nama'], $r['total']])
            ->all();

        $xlsx = (new SimpleXlsx)
            ->addSheet('Data Keterlambatan', ['No', 'Rayon', 'Nama Siswa', 'Tanggal', 'Hari', 'Jam'], $rowsDetail)
            ->addSheet('Rekap Per Siswa', ['No', 'Rayon', 'Nama Siswa', 'Total Terlambat'], $rowsRekap);

        $rayonForFile = $selectedRayonId ?: (count($binaanRayonIds) === 1 ? $binaanRayonIds[0] : null);
        $rayonModel = $rayonForFile ? Rayon::find($rayonForFile) : null;
        $parts = ['keterlambatan'];
        if ($rayonModel) {
            $parts[] = Str::slug($rayonModel->nama_rayon, '_');
        }
        if ($tanggalMulai || $tanggalAkhir) {
            $parts[] = ($tanggalMulai ?: 'awal') . '_sd_' . ($tanggalAkhir ?: 'akhir');
        }

        return $this->downloadXlsx($xlsx, implode('_', $parts) . '.xlsx');
    }
}
