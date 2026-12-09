<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dokumen daftar urut pembicara. Kepala rapat disimpan di dokumen ini (bisa disalin dari risalah);
 * tautan ke risalah opsional, sehingga rapat dadakan tanpa jadwal tetap bisa dicatat.
 */
class UrutanPembicara extends Model
{
    public const SIFAT = ['Terbuka', 'Tertutup'];

    protected $fillable = [
        'kunci', 'risalah_id', 'dibuat_oleh_id', 'nama_rapat', 'tahun_sidang', 'masa_persidangan', 'jenis_rapat', 'sifat_rapat',
        'tgl', 'tempat', 'waktu_mulai', 'waktu_selesai', 'acara', 'sekretaris_rapat', 'pimpinan', 'kehadiran', 'perekam', 'diubah_oleh',
    ];

    protected $casts = ['pimpinan' => 'array', 'kehadiran' => 'array', 'tgl' => 'date'];

    public function getRouteKeyName(): string
    {
        return 'kunci';
    }

    public function risalah(): BelongsTo
    {
        return $this->belongsTo(Risalah::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'dibuat_oleh_id');
    }

    public function baris(): HasMany
    {
        return $this->hasMany(UrutanPembicaraBaris::class)->orderBy('urut')->orderBy('id');
    }

    /** Boleh mengubah: pembuat dokumen, perekam rapat yang ditautkan, atau admin */
    public function bolehUbahOleh(?Anggota $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin() || ! $this->exists || (int) $this->dibuat_oleh_id === (int) $user->id) {
            return true;
        }

        return (bool) $this->risalah?->petugasPeran('perekam')->pluck('anggota_id')->filter()->map(fn ($i) => (int) $i)->contains((int) $user->id);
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
