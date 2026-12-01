<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Risalah extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'risalahs';

    protected $fillable = [
        'unit_kerja',
        'tgl',
        'jam',
        'tempat',
        'perekam_1',
        'perekam_2',
        'transkrip',
        'editor',
        'rapat',
        'agenda',
        'status',
        'masa_sidang',
    ];

    public const STATUS_BELUM = 'Belum Terlaksana';
    public const STATUS_VALIDASI = 'Risalah Validasi';
    public const STATUS_PROSES = ['Perekaman', 'Risalah Sementara', 'Transkripsi'];

    public const STATUS_SEMUA = ['Belum Terlaksana', 'Perekaman', 'Transkripsi', 'Risalah Sementara', 'Risalah Validasi'];

    /** Kolom berisi nama pegawai yang bertugas */
    public const KOLOM_PETUGAS = ['perekam_1', 'perekam_2', 'transkrip', 'editor'];

    protected static function booted(): void
    {
        // Hapus permanen: ikut bersihkan file lampiran & riwayat status
        static::forceDeleted(function (Risalah $risalah) {
            foreach ($risalah->lampirans()->get() as $l) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($l->path);
                $l->delete();
            }
            $risalah->statusLogs()->delete();
        });
    }

    public function statusLogs()
    {
        return $this->hasMany(RisalahStatusLog::class)->latest('id');
    }

    public function lampirans()
    {
        return $this->hasMany(RisalahLampiran::class)->latest('id');
    }

    /** Daftar nama petugas (unik, tanpa kosong) */
    public function namaPetugas(): array
    {
        return collect(self::KOLOM_PETUGAS)
            ->map(fn ($k) => trim((string) $this->{$k}))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
