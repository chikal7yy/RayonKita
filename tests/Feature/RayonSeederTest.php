<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RayonSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_forty_rayons_with_one_mentor_and_thirty_two_students_each(): void
    {
        $this->seed(DatabaseSeeder::class);

        $kelompokRayon = [
            'Ciawi' => 6,
            'Cibedug' => 4,
            'Cicurug' => 10,
            'Cisarua' => 7,
            'Sukasari' => 2,
            'Tajur' => 6,
            'Wikrama' => 5,
        ];
        $namaRayonDiharapkan = [];

        foreach ($kelompokRayon as $namaKelompok => $jumlahRayon) {
            for ($nomorRayon = 1; $nomorRayon <= $jumlahRayon; $nomorRayon++) {
                $namaRayonDiharapkan[] = "{$namaKelompok} {$nomorRayon}";
            }
        }

        $this->assertSame(40, DB::table('tb_rayons')->count());
        $this->assertSame(1321, DB::table('tb_users')->count());
        $this->assertSame(40, DB::table('tb_users')->where('role', 'ps')->count());
        $this->assertSame(1280, DB::table('tb_users')->where('role', 'siswa')->count());
        $this->assertEqualsCanonicalizing(
            $namaRayonDiharapkan,
            DB::table('tb_rayons')->pluck('nama_rayon')->all()
        );
        $this->assertSame(
            40,
            DB::table('tb_rayons')
                ->join('tb_users', 'tb_users.id', '=', 'tb_rayons.ps_id')
                ->where('tb_users.role', 'ps')
                ->whereColumn('tb_users.rayon_id', 'tb_rayons.id')
                ->count()
        );
        $this->assertSame(
            [32],
            DB::table('tb_users')
                ->select('rayon_id', DB::raw('COUNT(*) AS jumlah'))
                ->where('role', 'siswa')
                ->groupBy('rayon_id')
                ->pluck('jumlah')
                ->unique()
                ->values()
                ->all()
        );
        $this->assertSame(
            0,
            DB::table('tb_users')
                ->where('role', 'siswa')
                ->where('email', 'not like', '%@gmail.com')
                ->count()
        );
    }
}
