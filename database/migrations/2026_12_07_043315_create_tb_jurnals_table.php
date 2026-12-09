<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_jurnals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('tb_users')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('tb_periodes')->cascadeOnDelete();
            $table->foreignId('pembiasaan_id')->constrained('tb_pembiasaans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->boolean('melaksanakan');
            $table->json('detail_isian')->nullable();

            // Khusus pembiasaan infak (bernilai NULL untuk pembiasaan non-infak)
            $table->enum('jenis_infak', ['pagi_berbagi', 'infak_masjid'])->nullable();
            $table->decimal('nominal', 12, 2)->nullable();

            $table->enum('jenis_saksi', ['Guru', 'Teman', 'Orang Tua', 'Lainnya'])->nullable();
            $table->string('nama_saksi')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'periode_id', 'pembiasaan_id', 'tanggal'], 'uq_jurnal_harian');
            $table->unique(['user_id', 'periode_id', 'jenis_infak'], 'uq_jurnal_infak');
            $table->index(['periode_id', 'pembiasaan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_jurnals');
    }
};
