<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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

    /** Masa sidang yang masih punya risalah (tidak terhapus) berstatus selain "Risalah Validasi". */
    public function scopeMasihAdaRisalahBelumValidasi($query)
    {
        return $query->whereNotNull('start_date')->whereExists(function ($q) {
            $q->selectRaw('1')
                ->from('risalahs')
                ->whereNull('risalahs.deleted_at')
                ->whereColumn('risalahs.tgl', '>=', 'masa_sidang.start_date')
                ->where(fn ($w) => $w->whereNull('masa_sidang.end_date')->orWhereColumn('risalahs.tgl', '<=', 'masa_sidang.end_date'))
                ->where(fn ($w) => $w->whereNull('risalahs.status')->orWhere('risalahs.status', '!=', Risalah::STATUS_VALIDASI));
        });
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
