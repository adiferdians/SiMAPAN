<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Status anggota kini hanya aktif / nonaktif (pensiun, mutasi).
 * Cuti tidak lagi lewat saklar status, melainkan periode di tabel cuti_anggotas.
 *  - "cuti"                          -> aktif   (cuti dicatat lewat periode)
 *  - "inactive", "tidak aktif", dll  -> nonaktif (tetap tersembunyi dari form jadwal)
 *  - lainnya / kosong                -> aktif
 */
return new class extends Migration
{
    public function up(): void
    {
        $nonaktif = ['nonaktif', 'non aktif', 'non-aktif', 'inactive', 'tidak aktif', 'tidakaktif'];

        DB::table('anggotas')
            ->whereIn(DB::raw('LOWER(TRIM(status))'), $nonaktif)
            ->update(['status' => 'nonaktif']);

        DB::table('anggotas')
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'nonaktif'))
            ->update(['status' => 'aktif']);
    }

    public function down(): void
    {
        // Tidak dikembalikan: nilai lama campuran (cuti/inactive) tidak bisa direkonstruksi.
    }
};
