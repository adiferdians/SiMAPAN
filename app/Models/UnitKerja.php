<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UnitKerja extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'unit_kerjas';

    protected $fillable = ['nama', 'deskripsi', 'alat_kelengkapan_id'];

    public function alatKelengkapan()
    {
        return $this->belongsTo(AlatKelengkapan::class);
    }

    protected static function booted(): void
    {
        // ID dikosongkan, nama tampilan tetap (juga untuk SQLite yang tidak memakai FK di kolom tambahan)
        static::forceDeleted(fn (self $m) => Risalah::withTrashed()->where('unit_kerja_id', $m->id)->update(['unit_kerja_id' => null]));
        static::updated(function (self $m) {
            if ($m->wasChanged('nama')) {
                Risalah::sinkronNama('unit_kerja_id', 'unit_kerja', $m->id, $m->nama);
            }
        });
    }
}
