<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RuangRapat extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ruang_rapats';

    protected $fillable = ['nama', 'gedung', 'lantai'];

    protected static function booted(): void
    {
        // ID dikosongkan, nama tampilan tetap (juga untuk SQLite yang tidak memakai FK di kolom tambahan)
        static::forceDeleted(fn (self $m) => Risalah::withTrashed()->where('ruang_rapat_id', $m->id)->update(['ruang_rapat_id' => null]));
        static::updated(function (self $m) {
            if ($m->wasChanged('nama')) {
                Risalah::sinkronNama('ruang_rapat_id', 'tempat', $m->id, $m->nama);
            }
        });
    }
}
