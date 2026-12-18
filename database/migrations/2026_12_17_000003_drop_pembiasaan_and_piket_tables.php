<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tb_jurnals');
        Schema::dropIfExists('tb_jadwal_pikets');
        Schema::dropIfExists('tb_pembiasaans');
        Schema::dropIfExists('tb_periodes');
    }

    public function down(): void
    {
        Schema::create('tb_periodes', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir');
            $table->boolean('is_confirmed')->default(false);
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('created_by')->constrained('tb_users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('tb_pembiasaans', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->enum('tipe', ['harian', 'mingguan']);
            $table->enum('kategori', ['keagamaan', 'kesehatan', 'kelingkungan', 'kewargaan', 'mingguan']);
            $table->boolean('has_detail')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_jurnals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('tb_users')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('tb_periodes')->cascadeOnDelete();
            $table->foreignId('pembiasaan_id')->constrained('tb_pembiasaans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->boolean('melaksanakan');
            $table->json('detail_isian')->nullable();
            $table->enum('jenis_infak', ['pagi_berbagi', 'infak_masjid'])->nullable();
            $table->decimal('nominal', 12, 2)->nullable();
            $table->enum('jenis_saksi', ['Guru', 'Teman', 'Orang Tua', 'Lainnya'])->nullable();
            $table->string('nama_saksi')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_jadwal_pikets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rayon_id')->constrained('tb_rayons')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('tb_users')->cascadeOnDelete();
            $table->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat']);
            $table->foreignId('created_by')->constrained('tb_users')->restrictOnDelete();
            $table->timestamps();
        });
    }
};
