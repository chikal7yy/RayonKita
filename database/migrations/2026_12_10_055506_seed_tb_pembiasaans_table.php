<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @return array<int, array<string, mixed>>
     */
    private function items(): array
    {
        return [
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
    }

    public function up(): void
    {
        $now = now();
        $rows = array_map(fn (array $item) => [
            ...$item,
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->items());

        DB::table('tb_pembiasaans')->upsert(
            $rows,
            ['kode'],
            ['nama', 'tipe', 'kategori', 'has_detail', 'urutan', 'updated_at']
        );
    }

    public function down(): void
    {
        DB::table('tb_pembiasaans')
            ->whereIn('kode', array_column($this->items(), 'kode'))
            ->delete();
    }
};
