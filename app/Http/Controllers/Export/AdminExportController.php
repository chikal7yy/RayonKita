<?php

namespace App\Http\Controllers\Export;

use App\Models\InfakTransaksi;
use App\Models\Keterlambatan;
use App\Models\Rayon;
use App\Models\User;
use App\Support\Hari;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminExportController extends ExportController
{
    /** Admin export excel: unduh rekap & transaksi petty cash infak per rayon. */
    public function infak(Request $request)
    {
        $validated = $request->validate([
            'rayon_id' => ['nullable', 'integer', 'exists:tb_rayons,id'],
            'jenis_infak' => ['nullable', Rule::in(array_keys(InfakTransaksi::JENIS_INFAK))],
            'tipe_transaksi' => ['nullable', Rule::in(array_keys(InfakTransaksi::TIPE_TRANSAKSI))],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'urutan_infak' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $rayonId = $validated['rayon_id'] ?? null;
        $rayonIds = $rayonId ? [$rayonId] : null;
        $jenis = $validated['jenis_infak'] ?? null;
        $tipe = $validated['tipe_transaksi'] ?? null;
        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalAkhir = $validated['tanggal_akhir'] ?? null;
        $urutan = ($validated['urutan_infak'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $rowsRekap = $this->buildRekapInfakRayon($rayonIds, $tanggalMulai, $tanggalAkhir, $urutan);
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

        return $this->downloadXlsx($xlsx, 'petty_cash_infak_rayon.xlsx');
    }

    /** Admin export excel: unduh statistik & data keterlambatan per rayon. */
    public function keterlambatan(Request $request)
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'urutan_telat' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $tanggalMulai = $validated['tanggal_mulai'] ?? null;
        $tanggalAkhir = $validated['tanggal_akhir'] ?? null;
        $urutan = ($validated['urutan_telat'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $rekapRayon = Rayon::query()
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
                'tb_rayons.nama_rayon',
                DB::raw('COUNT(k.id) as total_terlambat'),
                DB::raw('COUNT(DISTINCT k.siswa_id) as siswa_terlambat')
            )
            ->groupBy('tb_rayons.id', 'tb_rayons.nama_rayon')
            ->orderBy('total_terlambat', $urutan)
            ->orderBy('tb_rayons.nama_rayon')
            ->get();

        $rowsRekap = $rekapRayon->map(function ($r, int $idx) {
            return [
                $idx + 1,
                $r->nama_rayon,
                (int) $r->siswa_terlambat,
                (int) $r->total_terlambat,
            ];
        })->all();

        $items = Keterlambatan::with(['rayon', 'siswa'])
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

        $xlsx = (new SimpleXlsx)
            ->addSheet('Rekap Keterlambatan Rayon', ['No', 'Rayon', 'Siswa Terlambat', 'Total Terlambat'], $rowsRekap)
            ->addSheet('Data Keterlambatan', ['No', 'Rayon', 'Nama Siswa', 'Tanggal', 'Hari', 'Jam'], $rowsDetail);

        return $this->downloadXlsx($xlsx, 'keterlambatan_rayon.xlsx');
    }

    /** Admin export excel: unduh daftar rayon beserta seluruh anggota siswanya. */
    public function rayon()
    {
        $rayons = Rayon::with([
            'ps',
            'bendahara.user',
            'siswas' => fn ($q) => $q->orderBy('name'),
        ])
            ->withCount('siswas')
            ->orderBy('nama_rayon')
            ->get();

        $rowsRayon = $rayons->map(function (Rayon $rayon, int $idx) {
            return [
                $idx + 1,
                $rayon->nama_rayon,
                $rayon->ps?->name ?? '-',
                $rayon->ps?->email ?? '-',
                $rayon->bendahara?->user?->name ?? '-',
                (int) $rayon->siswas_count,
            ];
        })->all();

        $rowsAnggota = [];
        $no = 1;
        foreach ($rayons as $rayon) {
            foreach ($rayon->siswas as $siswa) {
                $rowsAnggota[] = [
                    $no++,
                    $rayon->nama_rayon,
                    $rayon->ps?->name ?? '-',
                    $siswa->name,
                    $siswa->email,
                ];
            }
        }

        $xlsx = (new SimpleXlsx)
            ->addSheet('Daftar Rayon', ['No', 'Rayon', 'Pembimbing Siswa', 'Email PS', 'Bendahara', 'Jumlah Siswa'], $rowsRayon)
            ->addSheet('Anggota Rayon', ['No', 'Rayon', 'Pembimbing Siswa', 'Nama Siswa', 'Email Siswa'], $rowsAnggota);

        return $this->downloadXlsx($xlsx, 'data_rayon_dan_anggota.xlsx');
    }

    /** Admin export excel: unduh detail rayon terpilih beserta daftar anggota siswanya. */
    public function rayonDetail(int $id)
    {
        $rayon = Rayon::with([
            'ps',
            'bendahara.user',
            'siswas' => fn ($q) => $q->orderBy('name'),
        ])->findOrFail($id);

        $rowsInfo = [[
            $rayon->nama_rayon,
            $rayon->ps?->name ?? '-',
            $rayon->ps?->email ?? '-',
            $rayon->bendahara?->user?->name ?? '-',
            $rayon->siswas->count(),
        ]];

        $rowsAnggota = $rayon->siswas->values()->map(function (User $siswa, int $idx) {
            return [
                $idx + 1,
                $siswa->name,
                $siswa->email,
            ];
        })->all();

        $xlsx = (new SimpleXlsx)
            ->addSheet('Info Rayon', ['Rayon', 'Pembimbing Siswa', 'Email PS', 'Bendahara', 'Jumlah Siswa'], $rowsInfo)
            ->addSheet('Anggota Rayon', ['No', 'Nama Siswa', 'Email'], $rowsAnggota);

        $fileName = 'anggota_rayon_' . Str::slug($rayon->nama_rayon, '_') . '.xlsx';

        return $this->downloadXlsx($xlsx, $fileName);
    }
}
