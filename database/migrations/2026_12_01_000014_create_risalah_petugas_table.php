<?php

use App\Models\Anggota;
use App\Models\Risalah;
use App\Services\ImporRisalahExcel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Petugas risalah boleh lebih dari satu orang per peran.
 * Data lama (perekam_1/2, transkrip, editor, validator) dipindahkan; teks berisi beberapa nama
 * ("Bani, Wiwid, Santi") dipecah dan dicocokkan ke anggota. Kolom lama tetap ada sebagai ringkasan tampilan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('risalah_petugas')) {
            Schema::create('risalah_petugas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('risalah_id')->constrained('risalahs')->cascadeOnDelete();
                $table->foreignId('anggota_id')->nullable()->constrained('anggotas')->nullOnDelete();
                $table->string('nama');
                $table->string('peran', 20);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();
                $table->index(['risalah_id', 'peran']);
                $table->index(['anggota_id', 'peran']);
            });
        }

        if (DB::table('risalah_petugas')->exists()) {
            return; // sudah pernah dipindahkan
        }

        $pencocok = new ImporRisalahExcel();
        $anggota = Anggota::withTrashed()->pluck('nama', 'id');
        $sekarang = now();

        DB::table('risalahs')->orderBy('id')->chunkById(300, function ($rows) use ($pencocok, $anggota, $sekarang) {
            $isi = [];
            foreach ($rows as $r) {
                foreach (Risalah::PETA_KOLOM_LAMA as $peran => $kolom) {
                    $orang = [];
                    foreach ($kolom as $k) {
                        $orang = [...$orang, ...Risalah::uraiTeks($r->{"{$k}_id"} ?? null, $r->{$k} ?? null, $anggota, $pencocok)];
                    }
                    foreach (Risalah::unikOrang($orang) as $i => $o) {
                        $isi[] = ['risalah_id' => $r->id, 'anggota_id' => $o['id'], 'nama' => $o['nama'], 'peran' => $peran,
                            'urutan' => $i, 'created_at' => $sekarang, 'updated_at' => $sekarang];
                    }
                }
            }
            foreach (array_chunk($isi, 500) as $bagian) {
                DB::table('risalah_petugas')->insert($bagian);
            }
        });

        // ringkasan kolom lama mengikuti data baru (nama lengkap, pemisah koma)
        Risalah::withTrashed()->orderBy('id')->chunkById(300, fn ($rs) => $rs->each->ringkasPetugas());
    }

    public function down(): void
    {
        Schema::dropIfExists('risalah_petugas');
    }
};
