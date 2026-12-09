<?php

namespace Database\Seeders;

use App\Models\Jurnal;
use App\Models\JurnalIsian;
use App\Models\Keterlambatan;
use App\Models\Pembiasaan;
use App\Models\Rayon;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JurnalTestingSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        if (! $admin) {
            $this->command?->error('Akun Admin belum ada. Jalankan AdminSeeder/RayonSeeder terlebih dahulu.');
            return;
        }

        // Ambil jurnal yang sudah di-confirm; jika belum ada, buat 1 jurnal default
        $jurnals = Jurnal::confirmed()->orderByDesc('tanggal_mulai')->limit(2)->get();
        if ($jurnals->isEmpty()) {
            $jurnal = Jurnal::create([
                'nama' => 'Minggu 1',
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_akhir' => now()->endOfWeek()->toDateString(),
                'is_confirmed' => true,
                'confirmed_at' => now(),
                'created_by' => $admin->id,
            ]);
            $jurnals = collect([$jurnal]);
        }

        $siswaIds = User::where('role', User::ROLE_SISWA)->pluck('id')->all();
        $pembiasaans = Pembiasaan::orderBy('urutan')->get();

        if (empty($siswaIds) || $pembiasaans->isEmpty()) {
            $this->command?->error('Data siswa atau pembiasaan masih kosong.');
            return;
        }

        $harians = $pembiasaans->where('tipe', Pembiasaan::TIPE_HARIAN);
        $mingguans = $pembiasaans->where('tipe', Pembiasaan::TIPE_MINGGUAN);

        $daftarSaksi = JurnalIsian::JENIS_SAKSI;
        $namaSaksiList = ['Pak Budi', 'Bu Siti', 'Ahmad', 'Rina', 'Ibu Dewi', 'Pak Agus', 'Nadia', 'Fajar'];
        $opsiBerjamaah = ['Ya', 'Ya', 'Ya, Masbuk', 'Tidak'];
        $opsiNominal = [2000, 3000, 5000, 5000, 10000, 15000, 20000];

        $now = now()->toDateTimeString();
        $batch = [];
        $totalInserted = 0;

        foreach ($jurnals as $jurnal) {
            $dates = [];
            foreach (CarbonPeriod::create($jurnal->tanggal_mulai, $jurnal->tanggal_akhir) as $d) {
                $dates[] = $d->toDateString();
            }

            foreach ($siswaIds as $siswaId) {
                // 1. Pembiasaan Harian
                foreach ($harians as $item) {
                    foreach ($dates as $tgl) {
                        // ~80% hari terisi
                        if (random_int(1, 100) > 80) {
                            continue;
                        }

                        // Acak 50:50 melaksanakan atau tidak melaksanakan
                        $melaksanakan = (bool) random_int(0, 1);

                        $batch[] = [
                            'user_id' => $siswaId,
                            'periode_id' => $jurnal->id,
                            'pembiasaan_id' => $item->id,
                            'tanggal' => $tgl,
                            'melaksanakan' => $melaksanakan,
                            'detail_isian' => ($melaksanakan && $item->has_detail)
                                ? json_encode(['berjamaah' => $opsiBerjamaah[array_rand($opsiBerjamaah)]])
                                : null,
                            'jenis_infak' => null,
                            'nominal' => null,
                            'jenis_saksi' => ($melaksanakan && ! $item->has_detail) ? $daftarSaksi[array_rand($daftarSaksi)] : null,
                            'nama_saksi' => ($melaksanakan && ! $item->has_detail) ? $namaSaksiList[array_rand($namaSaksiList)] : null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        if (count($batch) >= 1000) {
                            $totalInserted += DB::table('tb_jurnals')->insertOrIgnore($batch);
                            $batch = [];
                        }
                    }
                }

                // 2. Pembiasaan Mingguan (termasuk Infak Pagi Berbagi & Infak Masjid)
                foreach ($mingguans as $item) {
                    $tgl = $dates[array_rand($dates)];
                    $melaksanakan = (bool) random_int(0, 1);

                    $jenisInfak = $item->kode === 'infak'
                        ? JurnalIsian::INFAK_PAGI_BERBAGI
                        : null;

                    $nominal = null;
                    if ($jenisInfak !== null) {
                        $nominal = $melaksanakan ? $opsiNominal[array_rand($opsiNominal)] : 0;
                    }

                    $batch[] = [
                        'user_id' => $siswaId,
                        'periode_id' => $jurnal->id,
                        'pembiasaan_id' => $item->id,
                        'tanggal' => $tgl,
                        'melaksanakan' => $melaksanakan,
                        'detail_isian' => null,
                        'jenis_infak' => $jenisInfak,
                        'nominal' => $nominal,
                        'jenis_saksi' => $melaksanakan ? $daftarSaksi[array_rand($daftarSaksi)] : null,
                        'nama_saksi' => $melaksanakan ? $namaSaksiList[array_rand($namaSaksiList)] : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($batch) >= 1000) {
                        $totalInserted += DB::table('tb_jurnals')->insertOrIgnore($batch);
                        $batch = [];
                    }
                }
            }
        }

        if (! empty($batch)) {
            $totalInserted += DB::table('tb_jurnals')->insertOrIgnore($batch);
        }

        // 3. Data dummy keterlambatan (jika belum ada)
        if (Keterlambatan::count() === 0 && $jurnals->isNotEmpty()) {
            $firstJurnal = $jurnals->first();
            $jurnalDates = [];
            foreach (CarbonPeriod::create($firstJurnal->tanggal_mulai, $firstJurnal->tanggal_akhir) as $d) {
                if ($d->lte(now())) {
                    $jurnalDates[] = $d->toDateString();
                }
            }
            if (empty($jurnalDates)) {
                $jurnalDates[] = now()->toDateString();
            }

            $rayons = Rayon::with('siswas')->whereNotNull('ps_id')->get();
            $telatBatch = [];
            foreach ($rayons as $rayon) {
                if ($rayon->siswas->isEmpty()) {
                    continue;
                }
                $jumlahTelat = random_int(0, 3);
                for ($i = 0; $i < $jumlahTelat; $i++) {
                    $siswa = $rayon->siswas->random();
                    $telatBatch[] = [
                        'siswa_id' => $siswa->id,
                        'ps_id' => $rayon->ps_id,
                        'rayon_id' => $rayon->id,
                        'tanggal' => $jurnalDates[array_rand($jurnalDates)],
                        'jam' => sprintf('07:%02d:00', random_int(5, 45)),
                        'read_at' => random_int(0, 1) ? $now : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if (! empty($telatBatch)) {
                DB::table('tb_keterlambatans')->insert($telatBatch);
            }
        }

        $this->command?->info("Berhasil menambahkan {$totalInserted} data jurnal dummy (acak melaksanakan/tidak) untuk " . count($siswaIds) . ' siswa.');
    }
}
