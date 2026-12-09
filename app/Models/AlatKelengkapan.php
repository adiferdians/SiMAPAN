<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Alat kelengkapan DPD RI (Pimpinan, Komite, Panitia, Badan). Keanggotaan per tahun sidang di anggota_alkel. */
class AlatKelengkapan extends Model
{
    protected $table = 'alat_kelengkapans';

    protected $fillable = ['nama', 'singkatan', 'jenis', 'urut'];

    /** Urutan jabatan (untuk mengurutkan pimpinan di atas anggota) */
    public const JABATAN = ['Ketua', 'Wakil Ketua', 'Wakil Ketua I', 'Wakil Ketua II', 'Wakil Ketua III', 'Anggota'];

    public function anggota()
    {
        return $this->belongsToMany(AnggotaDpd::class, 'anggota_alkel')->withPivot(['tahun_sidang', 'jabatan', 'urut'])->withTimestamps();
    }

    public function getLabelAttribute(): string
    {
        return $this->singkatan ?: $this->nama;
    }

    /** "2026-2027", "2026 / 2027" → "2026/2027"; selain itu null */
    public static function normalTahun(?string $t): ?string
    {
        return preg_match('/^\s*(\d{4})\s*[-\/–]\s*(\d{4})\s*$/u', (string) $t, $m) ? "{$m[1]}/{$m[2]}" : null;
    }

    /** "wakil ketua ii" → "Wakil Ketua II"; kosong → Anggota; tidak dikenal → null */
    public static function normalJabatan(?string $j): ?string
    {
        $j = preg_replace('/\s+/u', ' ', trim((string) $j));
        if ($j === '' || $j === '-') {
            return 'Anggota';
        }
        foreach (self::JABATAN as $baku) {
            if (mb_strtolower($baku) === mb_strtolower($j)) {
                return $baku;
            }
        }

        return null;
    }

    public static function peringkatJabatan(?string $j): int
    {
        $i = array_search($j, self::JABATAN, true);

        return $i === false ? count(self::JABATAN) : $i;
    }

    /** Cari alkel dari nama atau singkatan (tanpa beda huruf besar/kecil), mis. "PPUU", "Komite I", "Panmus" */
    public static function cari(?string $s): ?self
    {
        $s = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $s)));
        if ($s === '') {
            return null;
        }

        return self::all()->first(fn ($a) => mb_strtolower($a->nama) === $s || ($a->singkatan && mb_strtolower($a->singkatan) === $s)
            || mb_strtolower($a->nama . ' (' . $a->singkatan . ')') === $s);
    }

    /** Alkel untuk nama unit kerja: "BULD", "Badan Urusan Legislasi Daerah (BULD)", "Komite I", "Panmus" */
    public static function untukNamaUnit(?string $unit): ?self
    {
        $unit = trim((string) $unit);
        if ($a = self::cari($unit)) {
            return $a;
        }
        if (preg_match('/\(([^)]+)\)\s*$/u', $unit, $m) && ($a = self::cari($m[1]))) {
            return $a;
        }

        return self::cari(preg_replace('/\s*\([^)]*\)\s*$/u', '', $unit));
    }

    /** Hubungkan unit kerja yang belum punya alkel berdasarkan namanya */
    public static function hubungkanUnitKerja(): int
    {
        $n = 0;
        foreach (DB::table('unit_kerjas')->whereNull('alat_kelengkapan_id')->get(['id', 'nama']) as $u) {
            if ($a = self::untukNamaUnit($u->nama)) {
                DB::table('unit_kerjas')->where('id', $u->id)->update(['alat_kelengkapan_id' => $a->id]);
                $n++;
            }
        }

        return $n;
    }

    /** Tahun sidang terbaru yang punya data keanggotaan */
    public static function tahunTerbaru(): ?string
    {
        return DB::table('anggota_alkel')->orderByDesc('tahun_sidang')->value('tahun_sidang');
    }

    public static function daftarTahun(): array
    {
        return DB::table('anggota_alkel')->distinct()->orderByDesc('tahun_sidang')->pluck('tahun_sidang')->all();
    }

    /**
     * Anggota alkel untuk tahun sidang tertentu (pimpinan dulu). Bila tahun itu belum ada datanya,
     * dipakai tahun terbaru yang tersedia untuk alkel ini.
     */
    public function susunan(?string $tahun): array
    {
        $tahun = self::normalTahun($tahun);
        $ada = DB::table('anggota_alkel')->where('alat_kelengkapan_id', $this->id)->distinct()->orderByDesc('tahun_sidang')->pluck('tahun_sidang');
        if ($ada->isEmpty()) {
            return ['tahun_sidang' => null, 'anggota' => []];
        }
        $pakai = $tahun && $ada->contains($tahun) ? $tahun : $ada->first();
        $anggota = $this->anggota()->wherePivot('tahun_sidang', $pakai)->get(['anggota_dpds.id', 'anggota_dpds.nama', 'anggota_dpds.no_anggota'])
            ->sortBy(fn ($a) => [self::peringkatJabatan($a->pivot->jabatan), $a->pivot->urut])->values()
            ->map(fn ($a) => ['id' => $a->id, 'nama' => $a->nama, 'no_anggota' => $a->no_anggota, 'jabatan' => $a->pivot->jabatan]);

        return ['tahun_sidang' => $pakai, 'anggota' => $anggota->all()];
    }
}
