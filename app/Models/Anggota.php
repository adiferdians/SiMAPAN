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

    /** aktif = masih bertugas; nonaktif = pensiun / mutasi (tidak muncul di form jadwal). Cuti dicatat per periode. */
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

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
        // ID dikosongkan, nama tampilan tetap (juga untuk SQLite yang tidak memakai FK di kolom tambahan)
        static::forceDeleted(function (Anggota $a) {
            foreach ([...Risalah::KOLOM_PETUGAS, 'validator'] as $k) {
                Risalah::withTrashed()->where("{$k}_id", $a->id)->toBase()->update(["{$k}_id" => null]);
            }
            RisalahPetugas::where('anggota_id', $a->id)->update(['anggota_id' => null]);
        });
        // Nama pegawai berubah: nama di daftar petugas & ringkasan risalah ikut diperbarui
        static::updated(function (self $m) {
            if (! $m->wasChanged('nama')) {
                return;
            }
            $ids = RisalahPetugas::where('anggota_id', $m->id)->distinct()->pluck('risalah_id');
            RisalahPetugas::where('anggota_id', $m->id)->update(['nama' => $m->nama]);
            Risalah::withTrashed()->whereIn('id', $ids)->get()->each->ringkasPetugas();
            // data lama yang belum memakai tabel petugas
            foreach ([...Risalah::KOLOM_PETUGAS, 'validator'] as $k) {
                Risalah::withTrashed()->whereNotIn('id', $ids)->where("{$k}_id", $m->id)->toBase()->update([$k => $m->nama]);
            }
        });
        static::forceDeleted(fn (Anggota $a) => $a->ketidakhadiran()->delete());
    }

    /** Semua periode tidak di kantor (cuti + dinas luar) */
    public function ketidakhadiran()
    {
        return $this->hasMany(CutiAnggota::class)->orderByDesc('mulai');
    }

    public function cuti()
    {
        return $this->ketidakhadiran()->where('jenis', CutiAnggota::CUTI);
    }

    public function dinasLuar()
    {
        return $this->ketidakhadiran()->where('jenis', CutiAnggota::DINAS_LUAR);
    }

    /** Password masih sama dengan NIP (password awal belum diganti) */
    public function passwordMasihNip(): bool
    {
        $nip = trim((string) $this->nip);

        return $nip !== '' && $this->password && \Illuminate\Support\Facades\Hash::check($nip, $this->password);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Periode cuti / dinas luar yang sedang berjalan hari ini (eager load: with('cutiBerjalan')) */
    public function cutiBerjalan()
    {
        $hari = now()->toDateString();

        return $this->hasOne(CutiAnggota::class)
            ->whereDate('mulai', '<=', $hari)->whereDate('selesai', '>=', $hari)
            ->orderByDesc('selesai');
    }

    public function isNonaktif(): bool
    {
        return $this->status === self::STATUS_NONAKTIF;
    }

    /** Admin mengatur cuti & dinas luar semua anggota; anggota hanya miliknya sendiri */
    public function bolehAturCutiOleh(?self $user): bool
    {
        return $user !== null && ($user->isAdmin() || (int) $user->id === (int) $this->id);
    }

    /** Penanda status untuk tampilan: [teks, kelas, keterangan] */
    public function penandaStatus(): array
    {
        if ($this->isNonaktif()) {
            return ['Nonaktif', 'off', 'Pensiun / mutasi'];
        }
        if ($c = $this->cutiBerjalan) {
            $j = CutiAnggota::JENIS[$c->jenis] ?? CutiAnggota::JENIS[CutiAnggota::CUTI];

            return [$j['label'], $j['kelas'], 's.d. ' . $c->selesai->locale('id')->isoFormat('D MMM YYYY')];
        }

        return ['Aktif', 'ok', null];
    }
}
