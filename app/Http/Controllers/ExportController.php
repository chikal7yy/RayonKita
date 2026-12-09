<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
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

class ExportController extends Controller
{
    public function index()
    {
        $jurnals = Jurnal::orderByDesc('tanggal_mulai')->get();
        $rayons = Rayon::orderBy('nama_rayon')->get();
        $pembiasaans = Pembiasaan::orderBy('urutan')->get();

        return view('admin.export.index', compact('jurnals', 'rayons', 'pembiasaans'));
    }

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

        // Sheet 1: Statistik semua pembiasaan
        $statQuery = Pembiasaan::query()
            ->leftJoin('tb_jurnals as j', function ($join) use ($jurnalId, $rayonId) {
                $join->on('tb_pembiasaans.id', '=', 'j.pembiasaan_id')
                    ->where('j.melaksanakan', '=', true);

                if ($jurnalId) {
                    $join->where('j.periode_id', '=', $jurnalId);
                }

                if ($rayonId) {
                    $join->whereIn('j.user_id', function ($sub) use ($rayonId) {
                        $sub->select('id')->from('tb_users')->where('rayon_id', $rayonId);
                    });
                }
            })
            ->when($pembiasaanId, fn ($q) => $q->where('tb_pembiasaans.id', $pembiasaanId))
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

        $rowsPembiasaan = $statQuery->map(fn ($row) => [
            $row->nama,
            ucfirst($row->tipe),
            ucfirst($row->kategori),
            (int) $row->total_siswa,
            (int) $row->total_pelaksanaan,
        ])->all();

        // Sheet 2: Rekap nominal infak per Rayon, diurutkan dari nominal terbanyak ke paling sedikit
        $infakPerRayon = Rayon::query()
            ->when($rayonId, fn ($q) => $q->where('tb_rayons.id', $rayonId))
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
                'tb_rayons.nama_rayon',
                DB::raw('COUNT(j.id) as jumlah_laporan'),
                DB::raw('COALESCE(SUM(j.nominal), 0) as total_nominal')
            )
            ->groupBy('tb_rayons.id', 'tb_rayons.nama_rayon')
            ->orderByDesc('total_nominal')
            ->orderBy('tb_rayons.nama_rayon')
            ->get();

        $rowsInfak = $infakPerRayon->map(fn ($r, $idx) => [
            $idx + 1,
            $r->nama_rayon,
            (int) $r->jumlah_laporan,
            (float) $r->total_nominal,
        ])->all();

        $jurnalModel = $jurnalId ? Jurnal::find($jurnalId) : null;
        $rayonModel = $rayonId ? Rayon::find($rayonId) : null;
        $pembiasaanModel = $pembiasaanId ? Pembiasaan::find($pembiasaanId) : null;

        // Sheet 1: Rincian laporan per siswa diurutkan berdasarkan Rayon, Nama Siswa, Tanggal
        $detailRowsRaw = DB::table('tb_jurnals as j')
            ->join('tb_users as u', 'u.id', '=', 'j.user_id')
            ->join('tb_rayons as r', 'r.id', '=', 'u.rayon_id')
            ->leftJoin('tb_users as ps', 'ps.id', '=', 'r.ps_id')
            ->join('tb_periodes as p', 'p.id', '=', 'j.periode_id')
            ->join('tb_pembiasaans as pb', 'pb.id', '=', 'j.pembiasaan_id')
            ->when($jurnalId, fn ($q) => $q->where('j.periode_id', $jurnalId))
            ->when($rayonId, fn ($q) => $q->where('u.rayon_id', $rayonId))
            ->when($pembiasaanId, fn ($q) => $q->where('j.pembiasaan_id', $pembiasaanId))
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
            $rayonId,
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

        $tmpPath = tempnam(sys_get_temp_dir(), 'rk_xlsx_');
        $xlsxPath = $tmpPath . '.xlsx';
        @unlink($tmpPath);
        $xlsx->save($xlsxPath);

        $fileName = $this->buildFileName($pembiasaanModel, $rayonModel, $jurnalModel);

        return response()->download($xlsxPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function buildBelumTidakRows(?Jurnal $jurnalModel, ?int $rayonId, ?Pembiasaan $pembiasaanModel): array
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
            ->when($rayonId, fn ($q) => $q->where('tb_users.rayon_id', $rayonId))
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

        $includeDailyMissingDates = $jurnalModel !== null || $rayonId !== null || $pembiasaanModel !== null;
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

    private function buildFileName(?Pembiasaan $pembiasaan, ?Rayon $rayon, ?Jurnal $jurnal): string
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
