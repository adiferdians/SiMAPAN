<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar urut pembicara per risalah (rapat): kepala rapat + baris pembicara berurutan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('urutan_pembicaras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risalah_id')->unique()->constrained('risalahs')->cascadeOnDelete();
            $table->string('sifat_rapat', 20)->default('Terbuka');
            $table->time('waktu_mulai')->nullable();
            $table->time('waktu_selesai')->nullable();
            $table->string('sekretaris_rapat')->nullable();
            $table->json('pimpinan')->nullable();  // [{id, nama}] urut
            $table->json('kehadiran')->nullable(); // [{id, nama}] urut
            $table->string('diubah_oleh')->nullable();
            $table->timestamps();
        });

        Schema::create('urutan_pembicara_baris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('urutan_pembicara_id')->constrained('urutan_pembicaras')->cascadeOnDelete();
            $table->unsignedInteger('urut');
            $table->string('nama', 500);
            $table->foreignId('anggota_dpd_id')->nullable()->constrained('anggota_dpds')->nullOnDelete();
            $table->string('keterangan')->nullable(); // mis. OFF MIC
            $table->time('jam')->nullable();          // dicatat otomatis saat baris ditambah
            $table->string('kunci', 40)->nullable();  // id dari browser: kirim ulang tidak membuat baris ganda
            $table->timestamps();
            $table->index(['urutan_pembicara_id', 'urut']);
            $table->unique(['urutan_pembicara_id', 'kunci']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('urutan_pembicara_baris');
        Schema::dropIfExists('urutan_pembicaras');
    }
};
