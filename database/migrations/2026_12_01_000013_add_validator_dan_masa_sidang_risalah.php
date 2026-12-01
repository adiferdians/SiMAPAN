<?php

use App\Models\Risalah;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Validator risalah: pegawai yang mengubah status menjadi "Risalah Validasi" (bisa diganti manual).
 *   Data lama diisi dari riwayat status terakhir menuju Risalah Validasi.
 * - Masa sidang risalah dihitung ulang dari tanggal rapat; di luar masa sidang = "Masa Reses ...".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            // Sebagian database lama dibuat sebelum kolom masa_sidang ada di migrasi awal
            if (! Schema::hasColumn('risalahs', 'masa_sidang')) {
                $table->string('masa_sidang')->nullable()->after('status');
            }
            if (! Schema::hasColumn('risalahs', 'validator_id')) {
                $table->foreignId('validator_id')->nullable()->after('tgl_selesai')->constrained('anggotas')->nullOnDelete();
            }
            if (! Schema::hasColumn('risalahs', 'validator')) {
                $table->string('validator')->nullable()->after('validator_id');
            }
        });

        $log = DB::table('risalah_status_logs')
            ->where('status_baru', Risalah::STATUS_VALIDASI)
            ->orderBy('id')
            ->get(['risalah_id', 'anggota_id', 'nama_pengubah'])
            ->keyBy('risalah_id'); // yang terakhir menang

        DB::table('risalahs')->where('status', Risalah::STATUS_VALIDASI)->whereNull('validator')
            ->orderBy('id')->chunkById(500, function ($rows) use ($log) {
                foreach ($rows as $r) {
                    if ($l = $log[$r->id] ?? null) {
                        DB::table('risalahs')->where('id', $r->id)->update([
                            'validator_id' => $l->anggota_id,
                            'validator'    => $l->nama_pengubah,
                        ]);
                    }
                }
            });

        Risalah::sinkronMasaSidang();
    }

    public function down(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            if (Schema::hasColumn('risalahs', 'validator_id')) {
                $table->dropConstrainedForeignId('validator_id');
            }
            if (Schema::hasColumn('risalahs', 'validator')) {
                $table->dropColumn('validator');
            }
        });
    }
};
