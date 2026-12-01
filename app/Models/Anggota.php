<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Anggota extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'nama',
        'nip',
        'telepon',
        'status',
        'role',
        'jk',
        'pangkat_golongan',
        'jabatan',
        'email',
        'password',
        'foto_profil',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::forceDeleted(fn (Anggota $a) => $a->cuti()->delete());
    }

    public function cuti()
    {
        return $this->hasMany(CutiAnggota::class)->orderByDesc('mulai');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
