<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_pembiasaans', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->enum('tipe', ['harian', 'mingguan']);
            $table->enum('kategori', ['keagamaan', 'kesehatan', 'kelingkungan', 'kewargaan', 'mingguan']);
            $table->boolean('has_detail')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['tipe', 'kategori', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_pembiasaans');
    }
};
