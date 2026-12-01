<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Petugas risalah per peran (perekam / transkrip / editor / validator), boleh lebih dari satu orang.
 * anggota_id null = nama teks saja (data lama / bukan pegawai terdaftar, mis. "Barengan").
 */
class RisalahPetugas extends Model
{
    protected $table = 'risalah_petugas';

    protected $fillable = ['risalah_id', 'anggota_id', 'nama', 'peran', 'urutan'];

    public function risalah()
    {
        return $this->belongsTo(Risalah::class)->withTrashed();
    }

    public function anggota()
    {
        return $this->belongsTo(Anggota::class)->withTrashed();
    }
}
