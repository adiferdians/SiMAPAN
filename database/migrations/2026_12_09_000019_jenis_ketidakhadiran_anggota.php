<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel cuti_anggotas dipakai bersama untuk cuti dan dinas luar (kolom jenis).
 * Data lama otomatis berjenis "cuti".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuti_anggotas', function (Blueprint $table) {
            $table->string('jenis', 20)->default('cuti')->after('anggota_id');
            $table->index(['anggota_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::table('cuti_anggotas', function (Blueprint $table) {
            $table->dropIndex(['anggota_id', 'jenis']);
            $table->dropColumn('jenis');
        });
    }
};
