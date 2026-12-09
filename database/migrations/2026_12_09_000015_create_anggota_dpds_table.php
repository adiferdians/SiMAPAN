<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master Anggota DPD RI (senator) untuk daftar urut pembicara.
 * Berbeda dengan tabel anggotas (pegawai Bagian Risalah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_dpds', function (Blueprint $table) {
            $table->id();
            $table->string('nama'); // nama + gelar persis seperti ditulis di dokumen
            $table->string('provinsi')->nullable();
            $table->string('keterangan')->nullable(); // mis. alat kelengkapan
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_dpds');
    }
};
