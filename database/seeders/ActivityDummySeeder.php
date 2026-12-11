<?php

namespace Database\Seeders;

use App\Models\JadwalPiket;
use App\Models\Jurnal;
use App\Models\JurnalIsian;
use App\Models\Pembiasaan;
use App\Models\Rayon;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ActivityDummySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        if (! $admin || Rayon::count() === 0) {
            $this->call([
                AdminSeeder::class,
                RayonSeeder::class,
            ]);
            $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        }

        $now = now();

        // 1. Periode Jurnal (2 terkonfirmasi + 1 draft)
        $periodesData = [
            [
                'nama' => 'Minggu 1',
                'tanggal_mulai' => '2026-11-30',
                'tanggal_akhir' => '2026-12-06',
                'is_confirmed' => true,
                'confirmed_at' => $now->copy()->subDays(11),
            ],
            [
                'nama' => 'Minggu 2',
                'tanggal_mulai' => '2026-12-07',
                'tanggal_akhir' => '2026-12-13',
                'is_confirmed' => true,
                'confirmed_at' => $now->copy()->subDays(4),
            ],
            [
                'nama' => 'Minggu 3',
                'tanggal_mulai' => '2026-12-14',
                'tanggal_akhir' => '2026-12-20',
                'is_confirmed' => false,
                'confirmed_at' => null,
            ],
        ];

        $confirmedPeriodes = collect();
        foreach ($periodesData as $item) {
            $periode = Jurnal::firstOrCreate(
                ['nama' => $item['nama']],
                [
                    'tanggal_mulai' => $item['tanggal_mulai'],
                    'tanggal_akhir' => $item['tanggal_akhir'],
                    'is_confirmed' => $item['is_confirmed'],
                    'confirmed_at' => $item['confirmed_at'],
                    'created_by' => $admin->id,
                ]
            );

            if ($periode->is_confirmed) {
                $confirmedPeriodes->push($periode);
            }
        }

        $rayons = Rayon::with('siswas')->get();
        $pembiasaans = Pembiasaan::orderBy('urutan')->get();
        $harians = $pembiasaans->where('tipe', 'harian')->values();
        $mingguans = $pembiasaans->where('tipe', 'mingguan')->values();

        $namaSaksiList = [
            'Pak Budi', 'Bu Sari', 'Pak Hendra', 'Bu Rina',
            'Ahmad', 'Rizky', 'Putri', 'Nadia', 'Fajar', 'Dina',
        ];

        $jadwalRows = [];
        $keterlambatanRows = [];
        $jurnalRows = [];

        // 2. Jadwal Piket & Keterlambatan per Rayon
        $hariPiket = array_keys(JadwalPiket::HARI);

        foreach ($rayons as $rayon) {
            $siswas = $rayon->siswas->shuffle()->values();
            if ($siswas->isEmpty()) {
                continue;
            }

            // Jadwal piket: bagi siswa ke Senin-Jumat (2 siswa per hari)
            foreach ($hariPiket as $dayIdx => $hari) {
                for ($slot = 0; $slot < 2; $slot++) {
                    $siswa = $siswas[($dayIdx * 2 + $slot) % $siswas->count()];
                    $jadwalRows[] = [
                        'rayon_id' => $rayon->id,
                        'siswa_id' => $siswa->id,
                        'hari' => $hari,
                        'created_by' => $rayon->ps_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // Keterlambatan: acak ~35% siswa di setiap rayon, masing-masing 1-3 kali terlambat
            $lateCount = max(1, (int) round($siswas->count() * 0.35));
            $lateStudents = $siswas->random(min($lateCount, $siswas->count()));

            foreach ($lateStudents as $siswa) {
                $jumlahTelat = random_int(1, 3);
                for ($i = 0; $i < $jumlahTelat; $i++) {
                    $periode = $confirmedPeriodes->random();
                    $weekdays = collect(CarbonPeriod::create($periode->tanggal_mulai, $periode->tanggal_akhir))
                        ->filter(fn (Carbon $d) => $d->isWeekday())
                        ->values();

                    $tanggal = $weekdays->random()->toDateString();
                    $menit = random_int(5, 55);
                    $jam = sprintf('07:%02d:00', $menit);

                    $keterlambatanRows[] = [
                        'siswa_id' => $siswa->id,
                        'ps_id' => $rayon->ps_id,
                        'rayon_id' => $rayon->id,
                        'tanggal' => $tanggal,
                        'jam' => $jam,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if ($jadwalRows !== []) {
            foreach (array_chunk($jadwalRows, 500) as $chunk) {
                DB::table('tb_jadwal_pikets')->insertOrIgnore($chunk);
            }
        }

        if ($keterlambatanRows !== []) {
            foreach (array_chunk($keterlambatanRows, 500) as $chunk) {
                DB::table('tb_keterlambatans')->insert($chunk);
            }
        }

        // 3. Isian Jurnal Karakter (diacak: ada yang melaksanakan, ada yang tidak melaksanakan)
        $allSiswas = User::where('role', User::ROLE_SISWA)->get(['id']);

        foreach ($confirmedPeriodes as $periode) {
            $days = collect(CarbonPeriod::create($periode->tanggal_mulai, $periode->tanggal_akhir))->values();
            $monToThu = $days->filter(fn (Carbon $d) => $d->dayOfWeekIso >= 1 && $d->dayOfWeekIso <= 4)->values();
            $friday = $days->first(fn (Carbon $d) => $d->dayOfWeekIso === 5) ?? $days->last();

            foreach ($allSiswas as $siswa) {
                // Harian
                foreach ($days as $day) {
                    foreach ($harians as $pembiasaan) {
                        // ~15% belum mengisi di hari tsb agar bervariasi
                        if (random_int(1, 100) <= 15) {
                            continue;
                        }

                        // Peluang melaksanakan diacak per pembiasaan (tidak semua true)
                        $chance = match ($pembiasaan->kode) {
                            'salat_malam' => 55,
                            'sholat_dhuha' => 70,
                            default => 65,
                        };
                        $melaksanakan = random_int(1, 100) <= $chance;

                        $detailIsian = null;
                        $jenisSaksi = null;
                        $namaSaksi = null;

                        if ($melaksanakan) {
                            if ($pembiasaan->has_detail) {
                                $detailIsian = json_encode([
                                    'berjamaah' => Arr::random(['Ya', 'Ya, Masbuk', 'Tidak']),
                                ]);
                            } else {
                                $jenisSaksi = Arr::random(JurnalIsian::JENIS_SAKSI);
                                $namaSaksi = $jenisSaksi === 'Orang Tua' ? null : Arr::random($namaSaksiList);
                            }
                        }

                        $jurnalRows[] = [
                            'user_id' => $siswa->id,
                            'periode_id' => $periode->id,
                            'pembiasaan_id' => $pembiasaan->id,
                            'tanggal' => $day->toDateString(),
                            'melaksanakan' => $melaksanakan,
                            'detail_isian' => $detailIsian,
                            'jenis_infak' => null,
                            'nominal' => null,
                            'jenis_saksi' => $jenisSaksi,
                            'nama_saksi' => $namaSaksi,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                // Mingguan
                foreach ($mingguans as $pembiasaan) {
                    if ($pembiasaan->kode === 'infak') {
                        // Pagi Berbagi (Senin-Kamis)
                        if (random_int(1, 100) <= 80 && $monToThu->isNotEmpty()) {
                            $melaksanakan = random_int(1, 100) <= 78;
                            $jenisSaksi = $melaksanakan ? Arr::random(JurnalIsian::JENIS_SAKSI) : null;
                            $namaSaksi = ($melaksanakan && $jenisSaksi !== 'Orang Tua') ? Arr::random($namaSaksiList) : null;

                            $jurnalRows[] = [
                                'user_id' => $siswa->id,
                                'periode_id' => $periode->id,
                                'pembiasaan_id' => $pembiasaan->id,
                                'tanggal' => $monToThu->random()->toDateString(),
                                'melaksanakan' => $melaksanakan,
                                'detail_isian' => null,
                                'jenis_infak' => JurnalIsian::INFAK_PAGI_BERBAGI,
                                'nominal' => $melaksanakan ? Arr::random([2000, 3000, 5000, 7000, 10000]) : null,
                                'jenis_saksi' => $jenisSaksi,
                                'nama_saksi' => $namaSaksi,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        // Infak Masjid (Jumat)
                        if (random_int(1, 100) <= 75) {
                            $melaksanakan = random_int(1, 100) <= 75;
                            $jenisSaksi = $melaksanakan ? Arr::random(JurnalIsian::JENIS_SAKSI) : null;
                            $namaSaksi = ($melaksanakan && $jenisSaksi !== 'Orang Tua') ? Arr::random($namaSaksiList) : null;

                            $jurnalRows[] = [
                                'user_id' => $siswa->id,
                                'periode_id' => $periode->id,
                                'pembiasaan_id' => $pembiasaan->id,
                                'tanggal' => $friday->toDateString(),
                                'melaksanakan' => $melaksanakan,
                                'detail_isian' => null,
                                'jenis_infak' => JurnalIsian::INFAK_MASJID,
                                'nominal' => $melaksanakan ? Arr::random([2000, 5000, 10000, 15000, 20000]) : null,
                                'jenis_saksi' => $jenisSaksi,
                                'nama_saksi' => $namaSaksi,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        continue;
                    }

                    // Mingguan non-infak (~85% mengisi, ~70% melaksanakan, ~30% tidak melaksanakan)
                    if (random_int(1, 100) <= 15) {
                        continue;
                    }

                    $melaksanakan = random_int(1, 100) <= 70;
                    $tanggal = $pembiasaan->kode === 'shalat_jumat'
                        ? $friday->toDateString()
                        : $days->random()->toDateString();

                    $jenisSaksi = $melaksanakan ? Arr::random(JurnalIsian::JENIS_SAKSI) : null;
                    $namaSaksi = ($melaksanakan && $jenisSaksi !== 'Orang Tua') ? Arr::random($namaSaksiList) : null;

                    $jurnalRows[] = [
                        'user_id' => $siswa->id,
                        'periode_id' => $periode->id,
                        'pembiasaan_id' => $pembiasaan->id,
                        'tanggal' => $tanggal,
                        'melaksanakan' => $melaksanakan,
                        'detail_isian' => null,
                        'jenis_infak' => null,
                        'nominal' => null,
                        'jenis_saksi' => $jenisSaksi,
                        'nama_saksi' => $namaSaksi,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (count($jurnalRows) >= 500) {
                    DB::table('tb_jurnals')->insertOrIgnore($jurnalRows);
                    $jurnalRows = [];
                }
            }
        }

        if ($jurnalRows !== []) {
            foreach (array_chunk($jurnalRows, 500) as $chunk) {
                DB::table('tb_jurnals')->insertOrIgnore($chunk);
            }
        }
    }
}
