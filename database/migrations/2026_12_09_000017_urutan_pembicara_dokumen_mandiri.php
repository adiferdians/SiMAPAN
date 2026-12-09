<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembaruan skema urutan pembicara (dokumen mandiri, risalah opsional) untuk database
 * yang sudah sempat menjalankan versi awal migrasi 000016 (masih data uji): tabel dibuat ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('urutan_pembicaras', 'kunci')) {
            return; // sudah skema baru
        }
        Schema::dropIfExists('urutan_pembicara_baris');
        Schema::dropIfExists('urutan_pembicaras');

        Schema::create('urutan_pembicaras', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 40)->unique(); // id dokumen dari browser (dokumen baru bisa disimpan walau sempat offline)
            $table->foreignId('risalah_id')->nullable()->unique()->constrained('risalahs')->nullOnDelete(); // opsional: rapat dadakan boleh tanpa risalah
            $table->foreignId('dibuat_oleh_id')->nullable()->constrained('anggotas')->nullOnDelete();
            // kepala rapat (disalin dari risalah saat "Ambil dari risalah", tetap bisa diubah)
            $table->string('nama_rapat')->nullable();
            $table->string('tahun_sidang', 20)->nullable();
            $table->string('masa_persidangan', 60)->nullable();
            $table->string('jenis_rapat')->nullable();
            $table->string('sifat_rapat', 20)->default('Terbuka');
            $table->date('tgl')->nullable();
            $table->string('tempat')->nullable();
            $table->time('waktu_mulai')->nullable();
            $table->time('waktu_selesai')->nullable();
            $table->text('acara')->nullable();
            $table->string('sekretaris_rapat')->nullable();
            $table->json('pimpinan')->nullable();  // [{id, nama}] urut
            $table->json('kehadiran')->nullable(); // [{id, nama}] urut
            $table->string('perekam')->nullable(); // nama di tanda tangan
            $table->string('diubah_oleh')->nullable();
            $table->timestamps();
            $table->index('tgl');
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
        // tidak dikembalikan ke skema awal
    }
};
