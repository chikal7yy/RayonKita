<?php

namespace Database\Seeders;

use App\Models\Pembiasaan;
use Illuminate\Database\Seeder;

class PembiasaanSeeder extends Seeder
{
    public function run(): void
    {
        $dihapus = [
            'salat_subuh',
            'zikir_pagi',
            'salat_zuhur',
            'salat_asar',
            'zikir_sore',
            'salat_magrib',
            'salat_isya',
            'tidur_sebelum_22',
            'bangun_sebelum_05',
            'makan_gizi_seimbang',
            'minum_air_putih',
            'peregangan',
            'grooming_diri',
            'membawa_tumbler',
            'merapikan_area_belajar',
            'memilah_sampah',
            'kelompok_belajar',
            'berbincang_keluarga',
            'infak_pagi_berbagi',
            'infak_masjid',
        ];

        Pembiasaan::whereIn('kode', $dihapus)->delete();

        $items = [
            // Harian
            ['kode' => 'salat_malam', 'nama' => 'Salat Malam', 'tipe' => 'harian', 'kategori' => 'keagamaan', 'has_detail' => true, 'urutan' => 1],
            ['kode' => 'sholat_dhuha', 'nama' => 'Sholat Dhuha', 'tipe' => 'harian', 'kategori' => 'keagamaan', 'has_detail' => false, 'urutan' => 2],
            ['kode' => 'mengaji_alquran', 'nama' => 'Mengaji atau tilawah Alquran', 'tipe' => 'harian', 'kategori' => 'keagamaan', 'has_detail' => false, 'urutan' => 3],

            // Mingguan
            ['kode' => 'kumpul_rayon', 'nama' => 'Kumpul Rayon', 'tipe' => 'mingguan', 'kategori' => 'mingguan', 'has_detail' => false, 'urutan' => 4],
            ['kode' => 'piket_rayon', 'nama' => 'Piket Rayon', 'tipe' => 'mingguan', 'kategori' => 'mingguan', 'has_detail' => false, 'urutan' => 5],
            ['kode' => 'infak', 'nama' => 'Berinfaq dari Uang Saku', 'tipe' => 'mingguan', 'kategori' => 'mingguan', 'has_detail' => false, 'urutan' => 6],
            ['kode' => 'shalat_jumat', 'nama' => "Shalat Jum'at", 'tipe' => 'mingguan', 'kategori' => 'mingguan', 'has_detail' => false, 'urutan' => 7],
            ['kode' => 'tadabur_alquran', 'nama' => 'Tadabur Al-Quran', 'tipe' => 'mingguan', 'kategori' => 'mingguan', 'has_detail' => false, 'urutan' => 8],
        ];

        foreach ($items as $item) {
            Pembiasaan::updateOrCreate(
                ['kode' => $item['kode']],
                $item
            );
        }
    }
}
