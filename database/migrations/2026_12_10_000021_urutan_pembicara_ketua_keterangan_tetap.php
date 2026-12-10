<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Urutan pembicara:
 * - ketua_rapat {id, nama}: dicetak "(Ketua Rapat)" di setiap baris orang itu
 * - keterangan_tetap [{id, nama, keterangan}]: keterangan yang berlaku untuk semua baris orang itu di dokumen ini
 *   (keterangan baris tetap ada dan digabung: "(Dapil Jateng OFF MIC)")
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('urutan_pembicaras', function (Blueprint $table) {
            $table->json('ketua_rapat')->nullable()->after('pimpinan');
            $table->json('keterangan_tetap')->nullable()->after('kehadiran');
        });
    }

    public function down(): void
    {
        Schema::table('urutan_pembicaras', function (Blueprint $table) {
            $table->dropColumn(['ketua_rapat', 'keterangan_tetap']);
        });
    }
};
