<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index untuk kolom yang sering difilter/diurutkan:
     * tgl (kalender, daftar risalah, data jadwal, export) dan status (dashboard, filter).
     */
    public function up(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            $table->index('tgl', 'risalahs_tgl_index');
            $table->index('status', 'risalahs_status_index');
        });

        Schema::table('anggotas', function (Blueprint $table) {
            $table->index('status', 'anggotas_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            $table->dropIndex('risalahs_tgl_index');
            $table->dropIndex('risalahs_status_index');
        });

        Schema::table('anggotas', function (Blueprint $table) {
            $table->dropIndex('anggotas_status_index');
        });
    }
};
