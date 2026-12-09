<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_jadwal_pikets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rayon_id')->constrained('tb_rayons')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('tb_users')->cascadeOnDelete();
            $table->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu']);
            $table->foreignId('created_by')->constrained('tb_users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['rayon_id', 'siswa_id', 'hari'], 'uq_jadwal_piket');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_jadwal_pikets');
    }
};
