<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat perubahan isi risalah (info rapat, petugas, penyelesaian, file hasil):
 * siapa mengubah apa dan kapan. Perubahan status tetap di risalah_status_logs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risalah_perubahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('risalah_id')->index();
            $table->string('kolom', 50);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->unsignedBigInteger('anggota_id')->nullable();
            $table->string('nama_pengubah')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risalah_perubahans');
    }
};
