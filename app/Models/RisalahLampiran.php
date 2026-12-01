<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RisalahLampiran extends Model
{
    protected $fillable = ['risalah_id', 'nama_asli', 'path', 'ekstensi', 'ukuran', 'anggota_id', 'nama_pengunggah'];

    public function risalah()
    {
        return $this->belongsTo(Risalah::class);
    }

    public function ukuranTerbaca(): string
    {
        $b = (int) $this->ukuran;

        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int) round($b / 1024)) . ' KB';
    }
}
