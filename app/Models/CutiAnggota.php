<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Periode pegawai tidak di kantor: cuti atau dinas luar (kolom jenis).
 * Keduanya diperlakukan sama: ditandai di form jadwal, dicek saat bentrok, tampil sebagai status.
 */
class CutiAnggota extends Model
{
    protected $table = 'cuti_anggotas';

    public const CUTI = 'cuti';
    public const DINAS_LUAR = 'dinas_luar';

    /** jenis => [label, kelas status, slug URL] */
    public const JENIS = [
        self::CUTI       => ['label' => 'Cuti', 'kelas' => 'cuti', 'slug' => 'cuti'],
        self::DINAS_LUAR => ['label' => 'Dinas Luar', 'kelas' => 'dl', 'slug' => 'dinas-luar'],
    ];

    protected $fillable = ['anggota_id', 'jenis', 'mulai', 'selesai', 'keterangan'];

    protected $attributes = ['jenis' => self::CUTI];

    public static function jenisDariSlug(string $slug): ?string
    {
        foreach (self::JENIS as $j => $d) {
            if ($d['slug'] === $slug) {
                return $j;
            }
        }

        return null;
    }

    public function getLabelAttribute(): string
    {
        return self::JENIS[$this->jenis]['label'] ?? 'Cuti';
    }

    public function scopeJenis($query, string $jenis)
    {
        return $query->where('jenis', $jenis);
    }

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
    ];

    public function anggota()
    {
        return $this->belongsTo(Anggota::class);
    }

    public function scopePadaTanggal($query, $tgl)
    {
        $tanggal = Carbon::parse($tgl)->toDateString();

        return $query->whereDate('mulai', '<=', $tanggal)->whereDate('selesai', '>=', $tanggal);
    }

    /** Nama anggota yang sedang cuti pada tanggal tertentu */
    public static function namaCutiPada($tgl): array
    {
        if (empty($tgl)) {
            return [];
        }

        return Anggota::whereIn('id', static::padaTanggal($tgl)->pluck('anggota_id'))
            ->pluck('nama')
            ->all();
    }
}
