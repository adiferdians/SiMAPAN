<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Samakan nama kolom DB dengan kode (AnggotaController & master.blade memakai foto_profil).
     * Aman dijalankan di DB lama (kolom 'foto') maupun DB baru (sudah 'foto_profil').
     * Pakai CHANGE agar kompatibel MySQL 5.7/8 dan MariaDB (XAMPP) tanpa doctrine/dbal.
     */
    public function up(): void
    {
        if (Schema::hasColumn('anggotas', 'foto') && !Schema::hasColumn('anggotas', 'foto_profil')) {
            $this->rename('foto', 'foto_profil');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('anggotas', 'foto_profil') && !Schema::hasColumn('anggotas', 'foto')) {
            $this->rename('foto_profil', 'foto');
        }
    }

    private function rename(string $from, string $to): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            // CHANGE kompatibel MySQL 5.7/8 dan MariaDB (XAMPP) tanpa doctrine/dbal
            DB::statement("ALTER TABLE anggotas CHANGE {$from} {$to} VARCHAR(255) NULL");

            return;
        }

        Schema::table('anggotas', fn (Blueprint $table) => $table->renameColumn($from, $to));
    }
};
