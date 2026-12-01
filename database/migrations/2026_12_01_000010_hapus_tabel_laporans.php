<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Laporan Harian dihapus; tabelnya ikut dibuang bila masih ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('laporans');
    }

    public function down(): void
    {
        // Tidak dibuat ulang: fitur sudah dihapus.
    }
};
