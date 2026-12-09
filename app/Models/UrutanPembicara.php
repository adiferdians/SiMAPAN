<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kepala daftar urut pembicara satu rapat (risalah). */
class UrutanPembicara extends Model
{
    public const SIFAT = ['Terbuka', 'Tertutup'];

    protected $fillable = ['risalah_id', 'sifat_rapat', 'waktu_mulai', 'waktu_selesai', 'sekretaris_rapat', 'pimpinan', 'kehadiran', 'diubah_oleh'];

    protected $casts = ['pimpinan' => 'array', 'kehadiran' => 'array'];

    public function risalah(): BelongsTo
    {
        return $this->belongsTo(Risalah::class);
    }

    public function baris(): HasMany
    {
        return $this->hasMany(UrutanPembicaraBaris::class)->orderBy('urut')->orderBy('id');
    }

    /** Urutkan ulang 1..n sesuai urutan sekarang */
    public function rapikanUrut(): void
    {
        $this->baris()->get(['id', 'urut'])->values()->each(function ($b, $i) {
            if ($b->urut !== $i + 1) {
                $b->newQuery()->whereKey($b->id)->update(['urut' => $i + 1]);
            }
        });
    }
}
