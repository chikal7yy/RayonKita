<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_rayons', function (Blueprint $table) {
            $table->id();
            $table->string('nama_rayon')->unique();
            $table->foreignId('ps_id')->constrained('tb_users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('tb_users', function (Blueprint $table) {
            $table->foreign('rayon_id')->references('id')->on('tb_rayons')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tb_users', function (Blueprint $table) {
            $table->dropForeign(['rayon_id']);
        });

        Schema::dropIfExists('tb_rayons');
    }
};
