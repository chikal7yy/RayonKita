<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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

            $table->index(['is_confirmed', 'tanggal_mulai', 'tanggal_akhir']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_periodes');
    }
};
