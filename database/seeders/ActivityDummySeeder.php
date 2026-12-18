<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\InfakTransaksi;
use App\Models\Murid;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityDummySeeder extends Seeder
{
    public function run(): void
    {
        if (! User::where('role', User::ROLE_ADMIN)->exists() || Rayon::count() === 0) {
            $this->call([
                AdminSeeder::class,
                RayonSeeder::class,
            ]);
        }

        $now = now();
        $rayons = Rayon::with(['ps.guru', 'murids.user'])->get();

        $keterlambatanRows = [];
        $transaksiRows = [];
        $seq = 1;

        foreach ($rayons as $rayon) {
            $murids = $rayon->murids->values();
            if ($murids->isEmpty()) {
                continue;
            }

            // Tetapkan murid pertama di rayon sebagai bendahara
            $bendahara = $murids->first();
            if (! $rayon->murids()->where('is_bendahara', true)->exists()) {
                $bendahara->update(['is_bendahara' => true]);
            }

            $guru = $rayon->ps?->guru;
            if (! $guru && $rayon->ps) {
                $guru = Guru::create(['user_id' => $rayon->ps->id]);
            }

            // Keterlambatan (1-3 siswa per rayon)
            $telatCount = rand(1, min(3, $murids->count()));
            foreach ($murids->shuffle()->take($telatCount) as $murid) {
                $keterlambatanRows[] = [
                    'siswa_id' => $murid->user_id,
                    'ps_id' => $rayon->ps_id,
                    'rayon_id' => $rayon->id,
                    'tanggal' => $now->copy()->subDays(rand(0, 14))->toDateString(),
                    'jam' => sprintf('%02d:%02d:00', 7, rand(5, 45)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Transaksi Petty Cash Infak: Pemasukan dari beberapa murid (Pagi Berbagi & Infak Masjid)
            $pbTotal = 0;
            $imTotal = 0;

            foreach ($murids->take(6) as $idx => $murid) {
                $tgl = $now->copy()->subDays(rand(1, 10))->toDateString();
                $nominalPb = [5000, 10000, 15000, 20000][array_rand([5000, 10000, 15000, 20000])];
                $pbTotal += $nominalPb;

                $transaksiRows[] = [
                    'kode_transaksi' => 'PC-' . date('Ymd', strtotime($tgl)) . '-' . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT),
                    'rayon_id' => $rayon->id,
                    'murid_id' => $murid->id,
                    'guru_id' => $guru?->id,
                    'jenis_infak' => InfakTransaksi::INFAK_PAGI_BERBAGI,
                    'tipe_transaksi' => InfakTransaksi::TIPE_MASUK,
                    'nominal' => $nominalPb,
                    'tanggal' => $tgl,
                    'keterangan' => 'Infak Pagi Berbagi - ' . ($murid->user?->name ?? 'Siswa'),
                    'created_by' => $bendahara->user_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($idx % 2 === 0) {
                    $nominalIm = [5000, 10000, 25000][array_rand([5000, 10000, 25000])];
                    $imTotal += $nominalIm;

                    $transaksiRows[] = [
                        'kode_transaksi' => 'PC-' . date('Ymd', strtotime($tgl)) . '-' . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT),
                        'rayon_id' => $rayon->id,
                        'murid_id' => $murid->id,
                        'guru_id' => $guru?->id,
                        'jenis_infak' => InfakTransaksi::INFAK_MASJID,
                        'tipe_transaksi' => InfakTransaksi::TIPE_MASUK,
                        'nominal' => $nominalIm,
                        'tanggal' => $tgl,
                        'keterangan' => 'Infak Masjid - ' . ($murid->user?->name ?? 'Siswa'),
                        'created_by' => $bendahara->user_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // Contoh transaksi Pengeluaran Petty Cash (Penyaluran / Operasional)
            if ($pbTotal >= 15000) {
                $tglKeluar = $now->copy()->subDays(1)->toDateString();
                $transaksiRows[] = [
                    'kode_transaksi' => 'PC-' . date('Ymd', strtotime($tglKeluar)) . '-' . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT),
                    'rayon_id' => $rayon->id,
                    'murid_id' => null,
                    'guru_id' => $guru?->id,
                    'jenis_infak' => InfakTransaksi::INFAK_PAGI_BERBAGI,
                    'tipe_transaksi' => InfakTransaksi::TIPE_KELUAR,
                    'nominal' => 15000,
                    'tanggal' => $tglKeluar,
                    'keterangan' => 'Penyaluran Pagi Berbagi rayon ' . $rayon->nama_rayon,
                    'created_by' => $bendahara->user_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($imTotal >= 10000) {
                $tglKeluar = $now->toDateString();
                $transaksiRows[] = [
                    'kode_transaksi' => 'PC-' . date('Ymd', strtotime($tglKeluar)) . '-' . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT),
                    'rayon_id' => $rayon->id,
                    'murid_id' => null,
                    'guru_id' => $guru?->id,
                    'jenis_infak' => InfakTransaksi::INFAK_MASJID,
                    'tipe_transaksi' => InfakTransaksi::TIPE_KELUAR,
                    'nominal' => 10000,
                    'tanggal' => $tglKeluar,
                    'keterangan' => 'Setor Infak Masjid ke DKM',
                    'created_by' => $bendahara->user_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (! empty($keterlambatanRows)) {
            DB::table('tb_keterlambatans')->insert($keterlambatanRows);
        }

        if (! empty($transaksiRows)) {
            foreach (array_chunk($transaksiRows, 200) as $chunk) {
                DB::table('tb_infak_transaksis')->insert($chunk);
            }
        }
    }
}
