<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Anggota DPD RI (senator) — sumber pilihan pimpinan, kehadiran, dan pembicara. */
class AnggotaDpd extends Model
{
    protected $table = 'anggota_dpds';

    protected $fillable = ['nama', 'provinsi', 'keterangan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }
}
