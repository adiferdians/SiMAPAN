<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class MasaSidang extends Model
{
    use HasFactory;

    protected $table = 'masa_sidang';

    protected $fillable = [
        'nama',
        'start_date',
        'end_date',
        'tahun_sidang',
    ];

    /** Label tampilan, mis. "MS I" + "2026/2027" -> "Masa Sidang I 2026/2027". */
    public function getLabelAttribute(): string
    {
        $nama = preg_replace('/^\s*MS\b\.?\s*/i', 'Masa Sidang ', trim((string) $this->nama));

        return trim($nama . ' ' . $this->tahun_sidang);
    }

    /** Label masa reses sesudah masa sidang ini, mis. "Masa Reses I 2026/2027". */
    public function getLabelResesAttribute(): string
    {
        $nama = preg_replace('/^\s*MS\b\.?\s*/i', 'Masa Reses ', trim((string) $this->nama));

        return trim($nama . ' ' . $this->tahun_sidang);
    }

    /** Semua masa sidang yang sudah punya tanggal mulai, urut kronologis */
    public static function daftarBertanggal(): Collection
    {
        return static::whereNotNull('start_date')->orderBy('start_date')->get();
    }

    /**
     * Rentang tanggal masa sidang termasuk masa reses sesudahnya:
     * [tanggal mulai, sehari sebelum masa sidang berikutnya | null = terbuka].
     */
    public function rentangDenganReses(?Collection $daftar = null): array
    {
        $daftar ??= static::daftarBertanggal();
        $berikut = $daftar->first(fn ($m) => $m->start_date > $this->start_date);

        return [
            Carbon::parse($this->start_date)->toDateString(),
            $berikut ? Carbon::parse($berikut->start_date)->subDay()->toDateString() : null,
        ];
    }

    /**
     * Masa sidang yang tab-nya aktif otomatis di halaman Jadwal:
     * masa sidang yang sedang berjalan hari ini (termasuk masa reses sesudahnya),
     * yaitu masa sidang terakhir yang tanggal mulainya sudah lewat.
     * Bila belum ada yang dimulai, ambil masa sidang bertanggal paling awal; bila belum ada tanggal sama sekali, MS pertama.
     */
    public static function idAktifDefault($hariIni = null): ?int
    {
        $hariIni = Carbon::parse($hariIni ?? now())->toDateString();
        $daftar = static::daftarBertanggal();

        $berjalan = $daftar->filter(fn ($m) => Carbon::parse($m->start_date)->toDateString() <= $hariIni)->last();
        $pilihan = $berjalan ?? $daftar->first();

        return $pilihan?->id ?? static::orderBy('id')->value('id');
    }

    /** Batasi query risalah ke rentang masa sidang ini (termasuk reses sesudahnya) */
    public function terapkanRentang($query, ?Collection $daftar = null)
    {
        [$mulai, $akhir] = $this->rentangDenganReses($daftar);

        return $akhir ? $query->whereBetween('tgl', [$mulai, $akhir]) : $query->whereDate('tgl', '>=', $mulai);
    }

    /** Masa sidang yang masih punya risalah (tidak terhapus) berstatus selain "Risalah Validasi" (termasuk masa resesnya). */
    public static function masihAdaRisalahBelumValidasi(): Collection
    {
        $daftar = static::daftarBertanggal();

        return $daftar->filter(fn (self $m) => $m->terapkanRentang(Risalah::query(), $daftar)
            ->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', Risalah::STATUS_VALIDASI))
            ->exists())->values();
    }

    /**
     * Label masa sidang untuk tanggal rapat: "Masa Sidang II 2026/2027",
     * atau "Masa Reses I 2026/2027" bila di luar masa sidang (reses sesudah masa sidang sebelumnya).
     */
    public static function labelUntukTanggal($tgl, ?Collection $daftar = null): ?string
    {
        if (empty($tgl)) {
            return null;
        }
        $t = Carbon::parse($tgl)->toDateString();
        $daftar ??= static::daftarBertanggal();
        if ($daftar->isEmpty()) {
            return null;
        }

        $dalam = $daftar->filter(fn ($m) => Carbon::parse($m->start_date)->toDateString() <= $t
            && (! $m->end_date || Carbon::parse($m->end_date)->toDateString() >= $t))->last();
        if ($dalam) {
            return $dalam->label;
        }

        $sebelum = $daftar->filter(fn ($m) => $m->end_date && Carbon::parse($m->end_date)->toDateString() < $t)->last();

        return $sebelum ? $sebelum->label_reses : 'Masa Reses';
    }

    /**
     * Nama masa sidang (MS I, MS II, ...) yang mencakup tanggal tertentu.
     * Masa sidang tanpa end_date dianggap masih berjalan. Fallback '-'.
     */
    public static function namaUntukTanggal($tgl): string
    {
        if (empty($tgl)) {
            return '-';
        }

        $tanggal = Carbon::parse($tgl)->toDateString();

        return static::query()
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', $tanggal)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $tanggal))
            ->orderByDesc('start_date')
            ->value('nama') ?? '-';
    }
}
