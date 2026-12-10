<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Urutan pembicara:
 * - perekam bisa lebih dari satu (perekam_list [{id, nama}]); kolom perekam tetap berisi nama-nama tergabung
 * - hapus = masuk Data Terhapus (soft delete) + siapa yang menghapus
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('urutan_pembicaras', function (Blueprint $table) {
            $table->json('perekam_list')->nullable()->after('perekam');
            $table->string('dihapus_oleh')->nullable()->after('diubah_oleh');
            $table->unsignedBigInteger('risalah_id_sebelum')->nullable()->after('dihapus_oleh'); // tautan risalah saat dihapus
            $table->softDeletes();
        });

        $pegawai = DB::table('anggotas')->pluck('id', 'nama')->mapWithKeys(fn ($id, $n) => [mb_strtolower(trim($n)) => $id]);
        DB::table('urutan_pembicaras')->whereNotNull('perekam')->where('perekam', '!=', '')->orderBy('id')->each(function ($u) use ($pegawai) {
            $daftar = collect(preg_split('/\s*[,;]\s*/u', $u->perekam))->filter()->map(fn ($n) => ['id' => $pegawai[mb_strtolower($n)] ?? null, 'nama' => $n])->values();
            DB::table('urutan_pembicaras')->where('id', $u->id)->update(['perekam_list' => $daftar->toJson()]);
        });
    }

    public function down(): void
    {
        Schema::table('urutan_pembicaras', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['perekam_list', 'dihapus_oleh', 'risalah_id_sebelum']);
        });
    }
};
