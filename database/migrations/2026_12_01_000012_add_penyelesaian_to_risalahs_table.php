<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tanggal risalah selesai disusun, tanggal validasi, dan durasi rapat (menit).
 * Data lama diisi dari riwayat status (tanggal pertama kali menjadi Risalah Sementara / Validasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            if (! Schema::hasColumn('risalahs', 'tgl_selesai')) {
                $table->date('tgl_selesai')->nullable()->after('status');
            }
            if (! Schema::hasColumn('risalahs', 'tgl_validasi')) {
                $table->date('tgl_validasi')->nullable()->after('tgl_selesai');
            }
            if (! Schema::hasColumn('risalahs', 'durasi_menit')) {
                $table->unsignedSmallInteger('durasi_menit')->nullable()->after('tgl_validasi');
            }
        });

        $pertama = fn (string $status) => DB::table('risalah_status_logs')
            ->where('status_baru', $status)
            ->groupBy('risalah_id')
            ->pluck(DB::raw('MIN(created_at)'), 'risalah_id');

        $sementara = $pertama('Risalah Sementara');
        $validasi = $pertama('Risalah Validasi');

        DB::table('risalahs')->orderBy('id')->chunkById(500, function ($rows) use ($sementara, $validasi) {
            foreach ($rows as $r) {
                $tv = in_array($r->status, ['Risalah Validasi'], true) && isset($validasi[$r->id]) ? substr($validasi[$r->id], 0, 10) : null;
                $ts = in_array($r->status, ['Risalah Sementara', 'Risalah Validasi'], true)
                    ? (isset($sementara[$r->id]) ? substr($sementara[$r->id], 0, 10) : $tv)
                    : null;
                if ($ts || $tv) {
                    DB::table('risalahs')->where('id', $r->id)->update(['tgl_selesai' => $ts, 'tgl_validasi' => $tv]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            foreach (['tgl_selesai', 'tgl_validasi', 'durasi_menit'] as $k) {
                if (Schema::hasColumn('risalahs', $k)) {
                    $table->dropColumn($k);
                }
            }
        });
    }
};
