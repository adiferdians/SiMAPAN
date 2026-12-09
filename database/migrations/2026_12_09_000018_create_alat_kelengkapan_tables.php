<?php

use App\Models\AlatKelengkapan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alat kelengkapan (alkel) DPD RI + keanggotaannya per tahun sidang.
 * Satu anggota bisa duduk di beberapa alkel → tabel hubungan anggota_alkel
 * (anggota × alkel × tahun sidang, dengan jabatan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota_dpds', function (Blueprint $table) {
            $table->string('no_anggota', 10)->nullable()->unique()->after('id'); // mis. B-27
        });

        Schema::create('alat_kelengkapans', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();           // mis. Komite I, Panitia Perancang Undang-Undang
            $table->string('singkatan', 20)->nullable(); // mis. PPUU
            $table->string('jenis', 20)->default('badan'); // pimpinan | komite | panitia | badan
            $table->unsignedSmallInteger('urut')->default(0);
            $table->timestamps();
        });

        Schema::create('anggota_alkel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_dpd_id')->constrained('anggota_dpds')->cascadeOnDelete();
            $table->foreignId('alat_kelengkapan_id')->constrained('alat_kelengkapans')->cascadeOnDelete();
            $table->string('tahun_sidang', 9); // 2026/2027
            $table->string('jabatan', 30)->default('Anggota');
            $table->unsignedSmallInteger('urut')->default(0);
            $table->timestamps();
            $table->unique(['anggota_dpd_id', 'alat_kelengkapan_id', 'tahun_sidang'], 'anggota_alkel_unik');
            $table->index(['alat_kelengkapan_id', 'tahun_sidang']);
        });

        Schema::table('unit_kerjas', function (Blueprint $table) {
            $table->foreignId('alat_kelengkapan_id')->nullable()->after('deskripsi')->constrained('alat_kelengkapans')->nullOnDelete();
        });

        $kini = now();
        $daftar = [
            ['Pimpinan DPD RI', null, 'pimpinan'],
            ['Komite I', null, 'komite'], ['Komite II', null, 'komite'], ['Komite III', null, 'komite'], ['Komite IV', null, 'komite'],
            ['Panitia Musyawarah', 'Panmus', 'panitia'],
            ['Panitia Perancang Undang-Undang', 'PPUU', 'panitia'],
            ['Panitia Urusan Rumah Tangga', 'PURT', 'panitia'],
            ['Badan Kehormatan', 'BK', 'badan'],
            ['Badan Kerja Sama Parlemen', 'BKSP', 'badan'],
            ['Badan Urusan Legislasi Daerah', 'BULD', 'badan'],
            ['Badan Akuntabilitas Publik', 'BAP', 'badan'],
        ];
        DB::table('alat_kelengkapans')->insert(array_map(fn ($d, $i) => [
            'nama' => $d[0], 'singkatan' => $d[1], 'jenis' => $d[2], 'urut' => $i + 1, 'created_at' => $kini, 'updated_at' => $kini,
        ], $daftar, array_keys($daftar)));

        AlatKelengkapan::hubungkanUnitKerja();
    }

    public function down(): void
    {
        Schema::table('unit_kerjas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('alat_kelengkapan_id');
        });
        Schema::dropIfExists('anggota_alkel');
        Schema::dropIfExists('alat_kelengkapans');
        Schema::table('anggota_dpds', function (Blueprint $table) {
            $table->dropUnique(['no_anggota']);
            $table->dropColumn('no_anggota');
        });
    }
};
