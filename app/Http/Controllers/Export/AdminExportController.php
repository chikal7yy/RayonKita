<?php

namespace App\Http\Controllers\Export;

use App\Models\Jurnal;
use App\Models\Keterlambatan;
use App\Models\Pembiasaan;
use App\Models\Rayon;
use App\Models\User;
use App\Support\Hari;
use App\Support\SimpleXlsx;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminExportController extends ExportController
{
    // admin export excel: generate dan unduh file laporan pembiasaan .xlsx
    public function download(Request $request)
    {
        $validatedData = $request->validate([
            'jurnal_id' => ['nullable', 'integer', 'exists:tb_periodes,id'],
            'rayon_id' => ['nullable', 'integer', 'exists:tb_rayons,id'],
            'pembiasaan_id' => ['nullable', 'integer', 'exists:tb_pembiasaans,id'],
        ]);

        $jurnalId = $validatedData['jurnal_id'] ?? null;
        $rayonId = $validatedData['rayon_id'] ?? null;
        $pembiasaanId = $validatedData['pembiasaan_id'] ?? null;
        $rayonIds = $rayonId ? [$rayonId] : null;

        return $this->exportXlsx($jurnalId, $rayonIds, $rayonId, $pembiasaanId);
    }

    // admin export excel: unduh peringkat infak per rayon
    public function infak(Request $request)
    {
        $validatedData = $request->validate([
            'jurnal_id' => ['nullable', 'integer', 'exists:tb_periodes,id'],
            'urutan_infak' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $jurnalId = $validatedData['jurnal_id'] ?? null;
        $urutan = ($validatedData['urutan_infak'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $rows = $this->buildRekapInfakRayon($jurnalId, null, false, $urutan);

        $xlsx = (new SimpleXlsx)->addSheet('Peringkat Infak Rayon', [
            'Peringkat',
            'Rayon',
            'Jumlah Laporan',
            'Total Nominal (Rp)',
        ], $rows);

        $jurnalModel = $jurnalId ? Jurnal::find($jurnalId) : null;
        $fileName = 'peringkat_infak_rayon' . ($jurnalModel ? '_' . Str::slug($jurnalModel->nama, '_') : '') . '.xlsx';

        return $this->downloadXlsx($xlsx, $fileName);
    }

    // admin export excel: unduh statistik & data keterlambatan per rayon
    public function keterlambatan(Request $request)
    {
        $validatedData = $request->validate([
            'jurnal_id' => ['nullable', 'integer', 'exists:tb_periodes,id'],
            'urutan_telat' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $jurnalId = $validatedData['jurnal_id'] ?? null;
        $urutan = ($validatedData['urutan_telat'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $jurnalModel = $jurnalId ? Jurnal::find($jurnalId) : null;

        $rekapRayon = Rayon::query()
            ->leftJoin('tb_keterlambatans as k', function ($join) use ($jurnalModel) {
                $join->on('tb_rayons.id', '=', 'k.rayon_id');

                if ($jurnalModel) {
                    $join->whereBetween('k.tanggal', [
                        $jurnalModel->tanggal_mulai->toDateString(),
                        $jurnalModel->tanggal_akhir->toDateString(),
                    ]);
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
            ->when($jurnalModel, function ($q) use ($jurnalModel) {
                return $q->whereBetween('tanggal', [
                    $jurnalModel->tanggal_mulai->toDateString(),
                    $jurnalModel->tanggal_akhir->toDateString(),
                ]);
            })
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

        $fileName = 'keterlambatan_rayon' . ($jurnalModel ? '_' . Str::slug($jurnalModel->nama, '_') : '') . '.xlsx';

        return $this->downloadXlsx($xlsx, $fileName);
    }

    // admin export excel: unduh daftar rayon beserta seluruh anggota siswanya
    public function rayon()
    {
        $rayons = Rayon::with([
            'ps',
            'siswas' => function ($q) {
                return $q->orderBy('name');
            },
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
            ->addSheet('Daftar Rayon', ['No', 'Rayon', 'Pembimbing Siswa', 'Email PS', 'Jumlah Siswa'], $rowsRayon)
            ->addSheet('Anggota Rayon', ['No', 'Rayon', 'Pembimbing Siswa', 'Nama Siswa', 'Email Siswa'], $rowsAnggota);

        return $this->downloadXlsx($xlsx, 'data_rayon_dan_anggota.xlsx');
    }

    // admin export excel: unduh detail rayon terpilih beserta daftar anggota siswanya
    public function rayonDetail(int $id)
    {
        $rayon = Rayon::with([
            'ps',
            'siswas' => function ($q) {
                return $q->orderBy('name');
            },
        ])->findOrFail($id);

        $rowsInfo = [[
            $rayon->nama_rayon,
            $rayon->ps?->name ?? '-',
            $rayon->ps?->email ?? '-',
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
            ->addSheet('Info Rayon', ['Rayon', 'Pembimbing Siswa', 'Email PS', 'Jumlah Siswa'], $rowsInfo)
            ->addSheet('Anggota Rayon', ['No', 'Nama Siswa', 'Email'], $rowsAnggota);

        $fileName = 'anggota_rayon_' . Str::slug($rayon->nama_rayon, '_') . '.xlsx';

        return $this->downloadXlsx($xlsx, $fileName);
    }

    // susun dan unduh file .xlsx lengkap untuk admin
    private function exportXlsx(?int $jurnalId, ?array $rayonIds, ?int $rayonIdForFile, ?int $pembiasaanId)
    {
        $rowsPembiasaan = $this->buildStatistikPembiasaan($jurnalId, $rayonIds, $pembiasaanId);
        $rowsInfak = $this->buildRekapInfakRayon($jurnalId, $rayonIds);

        $jurnalModel = $jurnalId ? Jurnal::find($jurnalId) : null;
        $rayonModel = $rayonIdForFile ? Rayon::find($rayonIdForFile) : null;
        $pembiasaanModel = $pembiasaanId ? Pembiasaan::find($pembiasaanId) : null;

        // Sheet 1: Rincian laporan per siswa diurutkan berdasarkan Rayon, Nama Siswa, Tanggal
        $detailRowsRaw = DB::table('tb_jurnals as j')
            ->join('tb_users as u', 'u.id', '=', 'j.user_id')
            ->join('tb_rayons as r', 'r.id', '=', 'u.rayon_id')
            ->leftJoin('tb_users as ps', 'ps.id', '=', 'r.ps_id')
            ->join('tb_periodes as p', 'p.id', '=', 'j.periode_id')
            ->join('tb_pembiasaans as pb', 'pb.id', '=', 'j.pembiasaan_id')
            ->when($jurnalId, function ($q) use ($jurnalId) {
                return $q->where('j.periode_id', $jurnalId);
            })
            ->when($rayonIds !== null, function ($q) use ($rayonIds) {
                return empty($rayonIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('u.rayon_id', $rayonIds);
            })
            ->when($pembiasaanId, function ($q) use ($pembiasaanId) {
                return $q->where('j.pembiasaan_id', $pembiasaanId);
            })
            ->select(
                'r.nama_rayon',
                'ps.name as nama_ps',
                'u.name as nama_siswa',
                'p.nama as nama_jurnal',
                'j.tanggal',
                'pb.nama as nama_pembiasaan',
                'pb.kode as kode_pembiasaan',
                'pb.tipe as tipe_pembiasaan',
                'j.melaksanakan',
                'j.detail_isian',
                'j.jenis_infak',
                'j.nominal',
                'j.jenis_saksi',
                'j.nama_saksi'
            )
            ->orderBy('r.nama_rayon')
            ->orderBy('u.name')
            ->orderBy('p.tanggal_mulai')
            ->orderBy('j.tanggal')
            ->orderBy('pb.urutan')
            ->get();

        $rowsRincian = $detailRowsRaw->map(function ($row, int $idx) use ($pembiasaanModel) {
            $tanggal = Carbon::parse($row->tanggal);
            $detail = json_decode((string) $row->detail_isian, true);
            $berjamaah = is_array($detail) && isset($detail['berjamaah']) ? $detail['berjamaah'] : '-';

            $saksi = '-';
            if ($row->jenis_saksi) {
                $saksi = $row->jenis_saksi . ($row->nama_saksi ? " ({$row->nama_saksi})" : '');
            }

            $status = $row->melaksanakan ? 'Melaksanakan' : 'Tidak Melaksanakan';
            $base = [
                $idx + 1,
                $row->nama_rayon,
                $row->nama_ps ?? '-',
                $row->nama_siswa,
                $row->nama_jurnal,
                $tanggal->format('d/m/Y'),
                Hari::dari($tanggal),
            ];

            if ($pembiasaanModel) {
                if ($pembiasaanModel->kode === 'infak') {
                    return array_merge($base, [
                        $status,
                        (float) ($row->nominal ?? 0),
                        $saksi,
                    ]);
                }

                if ($pembiasaanModel->has_detail) {
                    return array_merge($base, [
                        $status,
                        $berjamaah,
                    ]);
                }

                return array_merge($base, [
                    $status,
                    $saksi,
                ]);
            }

            $keteranganParts = [];
            if ($row->kode_pembiasaan === 'infak') {
                $keteranganParts[] = 'Rp ' . number_format((float) ($row->nominal ?? 0), 0, ',', '.');
            }
            if ($berjamaah !== '-') {
                $keteranganParts[] = "Berjamaah: {$berjamaah}";
            }
            if ($saksi !== '-') {
                $keteranganParts[] = "Saksi: {$saksi}";
            }

            return array_merge($base, [
                $row->nama_pembiasaan,
                ucfirst($row->tipe_pembiasaan),
                $status,
                empty($keteranganParts) ? '-' : implode(' · ', $keteranganParts),
            ]);
        })->all();

        // Sheet 2: Siswa yang Tidak Melaksanakan atau Belum Mengisi (diurutkan per Rayon)
        $rowsBelumTidak = $this->buildBelumTidakRows(
            $jurnalModel,
            $rayonIds,
            $pembiasaanModel
        );

        $headerRincian = [
            'No',
            'Rayon',
            'Pembimbing Siswa',
            'Nama Siswa',
            'Periode Jurnal',
            'Tanggal',
            'Hari',
        ];

        if ($pembiasaanModel) {
            if ($pembiasaanModel->kode === 'infak') {
                $headerRincian = array_merge($headerRincian, ['Status', 'Nominal Infak (Rp)', 'Saksi']);
            } elseif ($pembiasaanModel->has_detail) {
                $headerRincian = array_merge($headerRincian, ['Status', 'Berjamaah']);
            } else {
                $headerRincian = array_merge($headerRincian, ['Status', 'Saksi']);
            }
        } else {
            $headerRincian = array_merge($headerRincian, ['Pembiasaan', 'Tipe', 'Status', 'Keterangan']);
        }

        $xlsx = (new SimpleXlsx)
            ->addSheet('Rincian Laporan Siswa', $headerRincian, $rowsRincian)
            ->addSheet('Tidak & Belum Melaksanakan', [
                'No',
                'Rayon',
                'Pembimbing Siswa',
                'Nama Siswa',
                'Periode Jurnal',
                'Tanggal',
                'Hari',
                'Pembiasaan',
                'Tipe',
                'Keterangan',
            ], $rowsBelumTidak)
            ->addSheet('Statistik Pembiasaan', [
                'Nama Pembiasaan',
                'Tipe',
                'Kategori',
                'Siswa Melaksanakan',
                'Total Pelaksanaan',
            ], $rowsPembiasaan);

        if (! $pembiasaanModel || $pembiasaanModel->kode === 'infak') {
            $xlsx->addSheet('Rekap Infak Rayon', [
                'Peringkat',
                'Rayon',
                'Jumlah Laporan',
                'Total Nominal (Rp)',
            ], $rowsInfak);
        }

        $fileName = $this->buildFileName($pembiasaanModel, $rayonModel, $jurnalModel);

        return $this->downloadXlsx($xlsx, $fileName);
    }

    // susun data siswa yang tidak atau belum melaksanakan
    private function buildBelumTidakRows(?Jurnal $jurnalModel, ?array $rayonIds, ?Pembiasaan $pembiasaanModel): array
    {
        $periodes = $jurnalModel
            ? collect([$jurnalModel])
            : Jurnal::orderBy('tanggal_mulai')->get();

        if ($periodes->isEmpty()) {
            return [];
        }

        $pembiasaans = $pembiasaanModel
            ? collect([$pembiasaanModel])
            : Pembiasaan::orderBy('urutan')->get();

        $siswas = User::query()
            ->join('tb_rayons as r', 'r.id', '=', 'tb_users.rayon_id')
            ->leftJoin('tb_users as ps', 'ps.id', '=', 'r.ps_id')
            ->where('tb_users.role', User::ROLE_SISWA)
            ->when($rayonIds !== null, function ($q) use ($rayonIds) {
                return empty($rayonIds)
                    ? $q->whereRaw('1 = 0')
                    : $q->whereIn('tb_users.rayon_id', $rayonIds);
            })
            ->select('tb_users.id', 'tb_users.name', 'r.nama_rayon', 'ps.name as nama_ps')
            ->orderBy('r.nama_rayon')
            ->orderBy('tb_users.name')
            ->get();

        if ($siswas->isEmpty() || $pembiasaans->isEmpty()) {
            return [];
        }

        $periodeIds = $periodes->pluck('id')->all();
        $pembiasaanIds = $pembiasaans->pluck('id')->all();
        $siswaIds = $siswas->pluck('id')->all();

        $isians = DB::table('tb_jurnals')
            ->whereIn('periode_id', $periodeIds)
            ->whereIn('pembiasaan_id', $pembiasaanIds)
            ->whereIn('user_id', $siswaIds)
            ->select('user_id', 'periode_id', 'pembiasaan_id', 'tanggal', 'melaksanakan')
            ->get();

        $isianMap = [];
        $mingguanMap = [];
        foreach ($isians as $item) {
            $isianMap["{$item->user_id}_{$item->periode_id}_{$item->pembiasaan_id}_{$item->tanggal}"] = (bool) $item->melaksanakan;
            $mingguanMap["{$item->user_id}_{$item->periode_id}_{$item->pembiasaan_id}"] = $item;
        }

        $includeDailyMissingDates = $jurnalModel !== null || $rayonIds !== null || $pembiasaanModel !== null;
        $rows = [];
        $no = 1;

        foreach ($siswas as $siswa) {
            foreach ($periodes as $periode) {
                $dates = [];
                foreach (CarbonPeriod::create($periode->tanggal_mulai, $periode->tanggal_akhir) as $d) {
                    $dates[] = $d->copy();
                }

                foreach ($pembiasaans as $pb) {
                    if ($pb->tipe === Pembiasaan::TIPE_MINGGUAN) {
                        $entry = $mingguanMap["{$siswa->id}_{$periode->id}_{$pb->id}"] ?? null;
                        if (! $entry) {
                            $rows[] = [
                                $no++,
                                $siswa->nama_rayon,
                                $siswa->nama_ps ?? '-',
                                $siswa->name,
                                $periode->nama,
                                '-',
                                '-',
                                $pb->nama,
                                'Mingguan',
                                'Belum Mengisi',
                            ];
                        } elseif (! $entry->melaksanakan) {
                            $tgl = Carbon::parse($entry->tanggal);
                            $rows[] = [
                                $no++,
                                $siswa->nama_rayon,
                                $siswa->nama_ps ?? '-',
                                $siswa->name,
                                $periode->nama,
                                $tgl->format('d/m/Y'),
                                Hari::dari($tgl),
                                $pb->nama,
                                'Mingguan',
                                'Tidak Melaksanakan',
                            ];
                        }
                        continue;
                    }

                    // Pembiasaan Harian
                    $belumCount = 0;
                    foreach ($dates as $tgl) {
                        $key = "{$siswa->id}_{$periode->id}_{$pb->id}_{$tgl->toDateString()}";
                        if (! array_key_exists($key, $isianMap)) {
                            if ($includeDailyMissingDates) {
                                $rows[] = [
                                    $no++,
                                    $siswa->nama_rayon,
                                    $siswa->nama_ps ?? '-',
                                    $siswa->name,
                                    $periode->nama,
                                    $tgl->format('d/m/Y'),
                                    Hari::dari($tgl),
                                    $pb->nama,
                                    'Harian',
                                    'Belum Mengisi',
                                ];
                            } else {
                                $belumCount++;
                            }
                        } elseif (! $isianMap[$key]) {
                            $rows[] = [
                                $no++,
                                $siswa->nama_rayon,
                                $siswa->nama_ps ?? '-',
                                $siswa->name,
                                $periode->nama,
                                $tgl->format('d/m/Y'),
                                Hari::dari($tgl),
                                $pb->nama,
                                'Harian',
                                'Tidak Melaksanakan',
                            ];
                        }
                    }

                    if (! $includeDailyMissingDates && $belumCount > 0) {
                        $rows[] = [
                            $no++,
                            $siswa->nama_rayon,
                            $siswa->nama_ps ?? '-',
                            $siswa->name,
                            $periode->nama,
                            '-',
                            '-',
                            $pb->nama,
                            'Harian',
                            "Belum Mengisi ({$belumCount} dari " . count($dates) . ' hari)',
                        ];
                    }
                }
            }
        }

        return $rows;
    }
}
