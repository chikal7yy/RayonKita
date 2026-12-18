<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_murids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('tb_users')->cascadeOnDelete();
            $table->foreignId('rayon_id')->constrained('tb_rayons')->cascadeOnDelete();
            $table->string('nis', 30)->nullable();
            $table->boolean('is_bendahara')->default(false);
            $table->timestamps();

            $table->index(['rayon_id', 'is_bendahara']);
        });

        Schema::create('tb_gurus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('tb_users')->cascadeOnDelete();
            $table->string('nip', 30)->nullable();
            $table->timestamps();
        });

        $now = now();

        $siswaRows = DB::table('tb_users')
            ->where('role', 'siswa')
            ->whereNotNull('rayon_id')
            ->get(['id', 'rayon_id']);

        if ($siswaRows->isNotEmpty()) {
            DB::table('tb_murids')->insert(
                $siswaRows->map(fn ($row) => [
                    'user_id' => $row->id,
                    'rayon_id' => $row->rayon_id,
                    'nis' => null,
                    'is_bendahara' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            );
        }

        $guruRows = DB::table('tb_users')
            ->where('role', 'ps')
            ->get(['id']);

        if ($guruRows->isNotEmpty()) {
            DB::table('tb_gurus')->insert(
                $guruRows->map(fn ($row) => [
                    'user_id' => $row->id,
                    'nip' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_gurus');
        Schema::dropIfExists('tb_murids');
    }
};
