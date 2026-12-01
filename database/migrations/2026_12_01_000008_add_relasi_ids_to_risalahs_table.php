<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Risalah menyimpan ID pegawai / ruang / unit kerja (foreign key).
 * Kolom teks lama (perekam_1, tempat, unit_kerja, ...) tetap ada sebagai
 * nama tampilan dan otomatis diperbarui bila nama di data master diubah.
 */
return new class extends Migration
{
    private const PETUGAS = ['perekam_1', 'perekam_2', 'transkrip', 'editor'];

    public function up(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            foreach (self::PETUGAS as $k) {
                if (! Schema::hasColumn('risalahs', "{$k}_id")) {
                    $table->foreignId("{$k}_id")->nullable()->after($k)->constrained('anggotas')->nullOnDelete();
                }
            }
            if (! Schema::hasColumn('risalahs', 'unit_kerja_id')) {
                $table->foreignId('unit_kerja_id')->nullable()->after('unit_kerja')->constrained('unit_kerjas')->nullOnDelete();
            }
            if (! Schema::hasColumn('risalahs', 'ruang_rapat_id')) {
                $table->foreignId('ruang_rapat_id')->nullable()->after('tempat')->constrained('ruang_rapats')->nullOnDelete();
            }
        });


        // Isi ID dari nama yang sudah tersimpan (cocok tanpa beda huruf besar/kecil & spasi)
        $peta = fn (string $tabel) => DB::table($tabel)->get(['id', 'nama'])
            ->mapWithKeys(fn ($r) => [mb_strtolower(trim((string) $r->nama)) => $r->id])
            ->all();
        $anggota = $peta('anggotas');
        $unit = $peta('unit_kerjas');
        $ruang = $peta('ruang_rapats');
        $cari = fn (array $map, $nama) => $map[mb_strtolower(trim((string) $nama))] ?? null;

        DB::table('risalahs')->orderBy('id')->chunkById(500, function ($rows) use ($anggota, $unit, $ruang, $cari) {
            foreach ($rows as $r) {
                $ubah = [
                    'unit_kerja_id'  => $cari($unit, $r->unit_kerja),
                    'ruang_rapat_id' => $cari($ruang, $r->tempat),
                ];
                foreach (self::PETUGAS as $k) {
                    $ubah["{$k}_id"] = $cari($anggota, $r->{$k});
                }
                DB::table('risalahs')->where('id', $r->id)->update($ubah);
            }
        });

    }

    public function down(): void
    {
        Schema::table('risalahs', function (Blueprint $table) {
            foreach ([...array_map(fn ($k) => "{$k}_id", self::PETUGAS), 'unit_kerja_id', 'ruang_rapat_id'] as $kolom) {
                if (Schema::hasColumn('risalahs', $kolom)) {
                    $table->dropConstrainedForeignId($kolom);
                }
            }
        });
    }
};
