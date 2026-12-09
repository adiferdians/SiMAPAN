<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu giliran bicara (atau catatan seperti "SELESAI 10.19") pada daftar urut pembicara. */
class UrutanPembicaraBaris extends Model
{
    protected $table = 'urutan_pembicara_baris';

    protected $fillable = ['urutan_pembicara_id', 'urut', 'nama', 'anggota_dpd_id', 'keterangan', 'jam', 'kunci'];

    public function urutan(): BelongsTo
    {
        return $this->belongsTo(UrutanPembicara::class, 'urutan_pembicara_id');
    }

    /** Teks yang dicetak: nama + keterangan dalam kurung, mis. "PAUL ... (OFF MIC)" */
    public function getTeksCetakAttribute(): string
    {
        return trim($this->nama . ($this->keterangan ? ' (' . $this->keterangan . ')' : ''));
    }
}
