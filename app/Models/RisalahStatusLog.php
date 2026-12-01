<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RisalahStatusLog extends Model
{
    protected $fillable = ['risalah_id', 'status_lama', 'status_baru', 'anggota_id', 'nama_pengubah'];

    public static function catat(Risalah $risalah, ?string $lama, string $baru): void
    {
        if ($lama === $baru) {
            return;
        }

        $user = auth()->user();

        static::create([
            'risalah_id'    => $risalah->id,
            'status_lama'   => $lama,
            'status_baru'   => $baru,
            'anggota_id'    => $user?->id,
            'nama_pengubah' => $user?->nama,
        ]);
    }
}
