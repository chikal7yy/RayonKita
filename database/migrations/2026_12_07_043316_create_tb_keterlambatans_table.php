<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_keterlambatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('tb_users')->cascadeOnDelete();
            $table->foreignId('ps_id')->constrained('tb_users')->restrictOnDelete();
            $table->foreignId('rayon_id')->constrained('tb_rayons')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'tanggal']);
            $table->index(['rayon_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_keterlambatans');
    }
};
