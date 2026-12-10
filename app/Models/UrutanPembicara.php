<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dokumen daftar urut pembicara. Kepala rapat disimpan di dokumen ini (bisa disalin dari risalah);
 * tautan ke risalah opsional, sehingga rapat dadakan tanpa jadwal tetap bisa dicatat.
 */
class UrutanPembicara extends Model
{
    use SoftDeletes;

    public const SIFAT = ['Terbuka', 'Tertutup'];

    /** Peran peserta non-anggota DPD pada kehadiran (bisa juga diketik bebas) */
    public const PERAN = ['Narasumber', 'Anggota DPR RI', 'Anggota DPRD', 'Pemerintah', 'Undangan'];

    protected $fillable = [
        'kunci', 'risalah_id', 'dibuat_oleh_id', 'nama_rapat', 'tahun_sidang', 'masa_persidangan', 'jenis_rapat', 'sifat_rapat',
        'tgl', 'tempat', 'waktu_mulai', 'waktu_selesai', 'acara', 'sekretaris_rapat', 'pimpinan', 'kehadiran', 'perekam', 'perekam_list', 'diubah_oleh',
        'dihapus_oleh', 'risalah_id_sebelum',
    ];

    protected $casts = ['pimpinan' => 'array', 'kehadiran' => 'array', 'perekam_list' => 'array', 'tgl' => 'date'];

    protected static function booted(): void
    {
        // dipulihkan dari Data Terhapus: sambungkan lagi ke risalahnya bila belum dipakai dokumen lain
        static::restoring(function (self $u) {
            if ($u->risalah_id_sebelum && ! static::where('risalah_id', $u->risalah_id_sebelum)->exists()) {
                $u->risalah_id = $u->risalah_id_sebelum;
            }
            $u->risalah_id_sebelum = null;
            $u->dihapus_oleh = null;
        });
    }

    /** Hapus ke Data Terhapus: lepaskan tautan risalah agar rapat itu bisa dibuatkan dokumen baru */
    public function hapusOleh(string $nama): void
    {
        $this->forceFill(['dihapus_oleh' => $nama, 'risalah_id_sebelum' => $this->risalah_id, 'risalah_id' => null])->save();
        $this->delete();
    }

    /** Nama perekam (tanda tangan) */
    public function namaPerekam(): array
    {
        $daftar = collect($this->perekam_list ?? [])->pluck('nama')->filter()->values()->all();

        return $daftar ?: ($this->perekam ? [$this->perekam] : []);
    }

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

    /** Boleh mengubah: pembuat dokumen, perekam dokumen / rapat yang ditautkan, atau admin */
    public function bolehUbahOleh(?Anggota $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin() || ! $this->exists || (int) $this->dibuat_oleh_id === (int) $user->id) {
            return true;
        }

        $perekam = collect($this->perekam_list ?? [])->pluck('id')->filter()->map(fn ($i) => (int) $i);
        if ($perekam->contains((int) $user->id)) {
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
