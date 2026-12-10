<?php

namespace App\Http\Controllers\Export;

use App\Models\JadwalPiket;
use App\Models\Jurnal;
use App\Models\Keterlambatan;
use App\Models\Pembiasaan;
use App\Models\Rayon;
use App\Support\Hari;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PsExportController extends ExportController
{
    // ps export excel: unduh laporan pembiasaan mingguan + rekap infak dalam 1 sheet
    public function mingguan(Request $request)
    {
        $binaanRayonIds = $request->user()->binaanRayonIds();

        $validatedData = $request->validate([
            'jurnal_id' => ['nullable', 'integer', Rule::exists('tb_periodes', 'id')->where('is_confirmed', true)],
            'rayon_id' => ['nullable', 'integer', Rule::in($binaanRayonIds)],
            'pembiasaan_id' => ['nullable', 'integer', 'exists:tb_pembiasaans,id'],
        ]);

        $jurnalId = $validatedData['jurnal_id'] ?? null;
        $selectedRayonId = $validatedData['rayon_id'] ?? null;
        $pembiasaanId = $validatedData['pembiasaan_id'] ?? null;
        $rayonIds = $selectedRayonId ? [$selectedRayonId] : $binaanRayonIds;

        // Jika PS hanya membina 1 rayon dan tidak memilih filter rayon, pakai nama rayon tersebut untuk nama file
        $rayonForFile = $selectedRayonId ?: (count($binaanRayonIds) === 1 ? $binaanRayonIds[0] : null);

        $rowsPembiasaan = $this->buildStatistikPembiasaan($jurnalId, $rayonIds, $pembiasaanId, true);
        $rowsInfak = $this->buildRekapInfakRayon($jurnalId, $rayonIds, true);

        $combinedRows = $rowsPembiasaan;
        if (! $pembiasaanId || Pembiasaan::where('id', $pembiasaanId)->value('kode') === 'infak') {
            $combinedRows[] = ['', '', '', '', ''];
            $combinedRows[] = ['Rekap Infak Rayon', '', '', '', ''];
            $combinedRows[] = ['Peringkat', 'Rayon', 'Jumlah Laporan', 'Total Nominal (Rp)', ''];
            foreach ($rowsInfak as $infakRow) {
                $combinedRows[] = [$infakRow[0], $infakRow[1], $infakRow[2], $infakRow[3], ''];
            }
        }

        $xlsx = (new SimpleXlsx)->addSheet('Statistik Pembiasaan', [
            'Nama Pembiasaan',
            'Tipe',
            'Kategori',
            'Siswa Melaksanakan',
            'Total Pelaksanaan',
        ], $combinedRows);

        $jurnalModel = $jurnalId ? Jurnal::find($jurnalId) : null;
        $rayonModel = $rayonForFile ? Rayon::find($rayonForFile) : null;
        $pembiasaanModel = $pembiasaanId ? Pembiasaan::find($pembiasaanId) : null;

        return $this->downloadXlsx($xlsx, $this->buildFileName($pembiasaanModel, $rayonModel, $jurnalModel));
    }

    // ps export excel: unduh laporan jadwal piket rayon binaan
    public function jadwalPiket(Request $request)
    {
        $binaanRayonIds = $request->user()->binaanRayonIds();

        $validatedData = $request->validate([
            'rayon_id' => ['nullable', 'integer', Rule::in($binaanRayonIds)],
            'hari' => ['nullable', Rule::in(array_keys(JadwalPiket::HARI))],
        ]);

        $selectedRayonId = $validatedData['rayon_id'] ?? null;
        $hari = $validatedData['hari'] ?? null;
        $rayonIds = $selectedRayonId ? [$selectedRayonId] : $binaanRayonIds;

        $hariOrder = array_keys(JadwalPiket::HARI);
        $items = JadwalPiket::with(['rayon', 'siswa'])
            ->when(empty($rayonIds), fn ($q) => $q->whereRaw('1 = 0'), fn ($q) => $q->whereIn('rayon_id', $rayonIds))
            ->when($hari, fn ($q) => $q->where('hari', $hari))
            ->get()
            ->sortBy([
                fn ($a, $b) => strcmp($a->rayon?->nama_rayon ?? '', $b->rayon?->nama_rayon ?? ''),
                fn ($a, $b) => array_search($a->hari, $hariOrder, true) <=> array_search($b->hari, $hariOrder, true),
                fn ($a, $b) => strcmp($a->siswa?->name ?? '', $b->siswa?->name ?? ''),
            ])
            ->values();

        $rows = $items->map(function (JadwalPiket $item, int $idx) {
            return [
                $idx + 1,
                $item->rayon?->nama_rayon ?? '-',
                JadwalPiket::HARI[$item->hari] ?? ucfirst($item->hari),
                $item->siswa?->name ?? '-',
                $item->siswa?->email ?? '-',
            ];
        })->all();

        $rekapHari = collect($hari ? [$hari] : $hariOrder)->map(function (string $kodeHari) use ($items) {
            $subset = $items->where('hari', $kodeHari);

            return [
                JadwalPiket::HARI[$kodeHari] ?? ucfirst($kodeHari),
                $subset->count(),
                $subset->map(fn (JadwalPiket $i) => $i->siswa?->name)->filter()->implode(', ') ?: '-',
            ];
        })->all();

        $xlsx = (new SimpleXlsx)
            ->addSheet('Jadwal Piket', ['No', 'Rayon', 'Hari', 'Nama Siswa', 'Email'], $rows)
            ->addSheet('Rekap Per Hari', ['Hari', 'Jumlah Petugas', 'Daftar Siswa'], $rekapHari);

        $rayonForFile = $selectedRayonId ?: (count($binaanRayonIds) === 1 ? $binaanRayonIds[0] : null);
        $rayonModel = $rayonForFile ? Rayon::find($rayonForFile) : null;
        $parts = ['jadwal_piket'];
        if ($rayonModel) {
            $parts[] = Str::slug($rayonModel->nama_rayon, '_');
        }
        if ($hari) {
            $parts[] = $hari;
        }

        return $this->downloadXlsx($xlsx, implode('_', $parts) . '.xlsx');
    }

    // ps export excel: unduh laporan keterlambatan siswa rayon binaan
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
