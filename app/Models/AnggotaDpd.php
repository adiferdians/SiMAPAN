<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Anggota DPD RI (senator) — sumber pilihan pimpinan, kehadiran, dan pembicara. */
class AnggotaDpd extends Model
{
    protected $table = 'anggota_dpds';

    protected $fillable = ['no_anggota', 'nama', 'provinsi', 'keterangan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function alkel()
    {
        return $this->belongsToMany(AlatKelengkapan::class, 'anggota_alkel')->withPivot(['tahun_sidang', 'jabatan', 'urut'])->withTimestamps();
    }

    /** "b 27", "B27", "b-027" → "B-27"; selain format itu null */
    public static function normalNo(?string $no): ?string
    {
        return preg_match('/^\s*([A-Za-z])\s*[-.\s]?\s*0*(\d{1,4})\s*$/', (string) $no, $m) ? strtoupper($m[1]) . '-' . $m[2] : null;
    }

    /** Urut B-1, B-2, … B-152 (bukan B-1, B-10, B-100), lalu yang tanpa nomor menurut nama */
    public function scopeUrutNomor($q)
    {
        return $q->orderByRaw('no_anggota is null')->orderByRaw('length(no_anggota)')->orderBy('no_anggota')->orderBy('nama');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }
}
