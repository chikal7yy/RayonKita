<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_infak_transaksis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi', 40)->unique();
            $table->foreignId('rayon_id')->constrained('tb_rayons')->cascadeOnDelete();
            $table->foreignId('murid_id')->nullable()->constrained('tb_murids')->nullOnDelete();
            $table->foreignId('guru_id')->nullable()->constrained('tb_gurus')->nullOnDelete();
            $table->enum('jenis_infak', ['pagi_berbagi', 'infak_masjid']);
            $table->enum('tipe_transaksi', ['masuk', 'keluar']);
            $table->decimal('nominal', 12, 2);
            $table->date('tanggal');
            $table->string('keterangan', 255);
            $table->foreignId('created_by')->constrained('tb_users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['rayon_id', 'jenis_infak', 'tanggal']);
            $table->index(['murid_id']);
            $table->index(['guru_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_infak_transaksis');
    }
};
