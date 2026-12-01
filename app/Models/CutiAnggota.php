<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CutiAnggota extends Model
{
    protected $table = 'cuti_anggotas';

    protected $fillable = ['anggota_id', 'mulai', 'selesai', 'keterangan'];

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
