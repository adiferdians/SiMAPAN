<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\HtmlAman;

class Risalah extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'risalahs';

    protected $fillable = [
        'unit_kerja',
        'unit_kerja_id',
        'tgl',
        'jam',
        'tempat',
        'ruang_rapat_id',
        'perekam_1',
        'perekam_1_id',
        'perekam_2',
        'perekam_2_id',
        'transkrip',
        'transkrip_id',
        'editor',
        'editor_id',
        'rapat',
        'agenda',
        'status',
        'masa_sidang',
        'tgl_selesai',
        'tgl_validasi',
        'validator_id',
        'validator',
        'durasi_menit',
    ];

    protected $casts = [
        'tgl_selesai'  => 'date:Y-m-d',
        'tgl_validasi' => 'date:Y-m-d',
        'durasi_menit' => 'integer',
    ];

    public const STATUS_BELUM = 'Belum Terlaksana';
    public const STATUS_VALIDASI = 'Risalah Validasi';
    public const STATUS_PROSES = ['Perekaman', 'Risalah Sementara', 'Transkripsi'];

    public const STATUS_SEMUA = ['Belum Terlaksana', 'Perekaman', 'Transkripsi', 'Risalah Sementara', 'Risalah Validasi'];

    /** Kolom berisi nama pegawai yang bertugas */
    public const KOLOM_PETUGAS = ['perekam_1', 'perekam_2', 'transkrip', 'editor'];

    /** Peran petugas (boleh lebih dari satu orang per peran) */
    public const PERAN = ['perekam', 'transkrip', 'editor', 'validator'];

    /** Peran yang bertugas di rapat (validator tidak termasuk) */
    public const PERAN_TUGAS = ['perekam', 'transkrip', 'editor'];

    /** Kolom lama (ringkasan tampilan) per peran */
    public const PETA_KOLOM_LAMA = [
        'perekam'   => ['perekam_1', 'perekam_2'],
        'transkrip' => ['transkrip'],
        'editor'    => ['editor'],
        'validator' => ['validator'],
    ];

    /** Kolom yang perubahannya dicatat di riwayat perubahan (petugas & file hasil dicatat terpisah) */
    public const KOLOM_RIWAYAT = ['rapat', 'agenda', 'tgl', 'jam', 'unit_kerja', 'tempat', 'tgl_selesai', 'durasi_menit'];

    /** Kata yang bukan nama orang di kolom petugas lama */
    private const BUKAN_NAMA = ['barengan', 'internal', 'mandiri', '-', 'tidak ada'];

    /** Selain Belum Terlaksana, risalah wajib punya minimal 1 perekam */
    public static function wajibPerekam(?string $status): bool
    {
        return ($status ?: self::STATUS_BELUM) !== self::STATUS_BELUM;
    }

    /** Urutan tahap status (untuk mengisi / mengosongkan tanggal penyelesaian) */
    public static function tahap(?string $status): int
    {
        $i = array_search($status, self::STATUS_SEMUA, true);

        return $i === false ? 0 : $i;
    }

    /**
     * Tanggal selesai & validasi terisi otomatis saat status naik ke Risalah Sementara / Validasi
     * (bila belum diisi), dan dikosongkan bila status mundur sebelum tahap itu.
     */
    public function aturTanggalPenyelesaian(): void
    {
        $t = self::tahap($this->status);
        $hari = now()->toDateString();

        if ($t >= self::tahap('Risalah Sementara')) {
            $this->tgl_selesai ??= $hari;
        } else {
            $this->tgl_selesai = null;
        }
        if ($t >= self::tahap(self::STATUS_VALIDASI)) {
            $this->tgl_validasi ??= $hari;
        } else {
            $this->tgl_validasi = null;
        }
    }

    /** Admin & pegawai yang ditugaskan di risalah ini boleh mengisi data penyelesaian */
    public function bolehIsiPenyelesaianOleh(?Anggota $user): bool
    {
        return $user !== null && ($user->isAdmin() || in_array((int) $user->id, array_map('intval', $this->idPetugas()), true));
    }

    /** "2 jam 15 menit" */
    public static function durasiTerbaca(?int $menit): string
    {
        if (! $menit) {
            return '-';
        }
        $j = intdiv($menit, 60);
        $m = $menit % 60;

        return trim(($j ? "{$j} jam " : '') . ($m ? "{$m} menit" : ''));
    }

    protected static function booted(): void
    {
        static::saving(function (Risalah $r) {
            if ($r->isDirty('status')) {
                $r->aturTanggalPenyelesaian();
            }
            // Masa sidang mengikuti tanggal rapat (di luar masa sidang = masa reses)
            if ($r->isDirty('tgl') || ! $r->exists) {
                $r->masa_sidang = MasaSidang::labelUntukTanggal($r->tgl) ?? $r->masa_sidang;
            }
        });

        // Validator: pengubah status ke Risalah Validasi otomatis ditambahkan; status mundur = validator dikosongkan
        static::saved(function (Risalah $r) {
            if (! $r->wasChanged('status') && ! $r->wasRecentlyCreated) {
                return;
            }
            if (self::tahap($r->status) >= self::tahap(self::STATUS_VALIDASI)) {
                if (($u = auth()->user()) && ! $r->petugas()->where('peran', 'validator')->where('anggota_id', $u->id)->exists()) {
                    $r->tambahPetugas('validator', $u->id, $u->nama);
                }
            } elseif ($r->petugas()->where('peran', 'validator')->exists()) {
                $r->aturPetugas('validator', []);
            }
        });

        // Riwayat perubahan isi (siapa mengubah apa & kapan). Status dicatat terpisah di RisalahStatusLog.
        static::updated(function (Risalah $r) {
            foreach (array_keys($r->getChanges()) as $kolom) {
                if (in_array($kolom, self::KOLOM_RIWAYAT, true)) {
                    RisalahPerubahan::catat($r, $kolom, $r->getOriginal($kolom), $r->getAttribute($kolom));
                }
            }
        });

        // Hapus permanen: ikut bersihkan file lampiran & riwayat status/perubahan
        static::forceDeleted(function (Risalah $risalah) {
            foreach ($risalah->lampirans()->get() as $l) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($l->path);
                $l->delete();
            }
            $risalah->statusLogs()->delete();
            $risalah->perubahans()->delete();
        });
    }

    /**
     * Agenda berisi HTML dari editor Quill. Dibersihkan saat disimpan dan saat dibaca
     * (data lama ikut aman) agar tidak bisa menyisipkan script atau event handler.
     */
    protected function agenda(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v === null ? $v : HtmlAman::bersihkan($v),
            set: fn ($v) => $v === null ? $v : HtmlAman::bersihkan($v),
        );
    }

    /** tgl disimpan sebagai DATE (Y-m-d). */
    protected function tgl(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v ? substr((string) $v, 0, 10) : $v,
            set: fn ($v) => $v ? Carbon::parse($v)->toDateString() : $v,
        );
    }

    /** jam disimpan sebagai TIME (H:i:s), ditampilkan H:i. */
    protected function jam(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v ? substr((string) $v, 0, 5) : $v,
            set: fn ($v) => self::normalJam($v) ?? $v,
        );
    }

    public static function normalJam($v): ?string
    {
        if (preg_match('/^\s*(\d{1,2})[:.](\d{2})(?:[:.](\d{2}))?\s*$/', (string) $v, $m) && (int) $m[1] < 24 && (int) $m[2] < 60) {
            return sprintf('%02d:%02d:%02d', $m[1], $m[2], $m[3] ?? 0);
        }

        return null;
    }

    public function perekam1()
    {
        return $this->belongsTo(Anggota::class, 'perekam_1_id');
    }

    public function perekam2()
    {
        return $this->belongsTo(Anggota::class, 'perekam_2_id');
    }

    public function transkriptor()
    {
        return $this->belongsTo(Anggota::class, 'transkrip_id');
    }

    public function editorAnggota()
    {
        return $this->belongsTo(Anggota::class, 'editor_id');
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function ruangRapat()
    {
        return $this->belongsTo(RuangRapat::class, 'ruang_rapat_id');
    }

    /** ID pegawai yang bertugas (perekam / transkrip / editor, unik) */
    public function idPetugas(): array
    {
        return $this->petugasEfektif()->whereIn('peran', self::PERAN_TUGAS)
            ->pluck('anggota_id')->filter()->map(fn ($i) => (int) $i)->unique()->values()->all();
    }

    // ===================== Petugas (multi orang per peran) =====================

    public function petugas()
    {
        return $this->hasMany(RisalahPetugas::class)->orderBy('peran')->orderBy('urutan')->orderBy('id');
    }

    /**
     * Daftar petugas: dari tabel risalah_petugas; bila kosong (data lama yang belum dipindahkan),
     * diturunkan dari kolom lama. Elemen: object {peran, anggota_id, nama}.
     */
    public function petugasEfektif(): \Illuminate\Support\Collection
    {
        $rows = $this->relationLoaded('petugas') ? $this->petugas : $this->petugas()->get();
        if ($rows->isNotEmpty()) {
            return $rows->map(fn ($p) => (object) ['peran' => $p->peran, 'anggota_id' => $p->anggota_id, 'nama' => $p->nama]);
        }

        $out = collect();
        foreach (self::PETA_KOLOM_LAMA as $peran => $kolom) {
            foreach ($kolom as $k) {
                $id = $this->{"{$k}_id"} ?? null;
                $nama = trim((string) ($this->{$k} ?? ''));
                if ($id || ($nama !== '' && $nama !== '-')) {
                    $out->push((object) ['peran' => $peran, 'anggota_id' => $id, 'nama' => $nama]);
                }
            }
        }

        return $out;
    }

    /** Petugas satu peran */
    /** Daftar urut pembicara rapat ini (bila sudah dicatat) */
    public function urutanPembicara(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(UrutanPembicara::class);
    }

    public function petugasPeran(string $peran): \Illuminate\Support\Collection
    {
        return $this->petugasEfektif()->where('peran', $peran)->values();
    }

    /**
     * Ganti seluruh petugas satu peran.
     *
     * @param array<int, array{id: ?int, nama: string}> $orang
     */
    public function aturPetugas(string $peran, array $orang): void
    {
        $lama = $this->namaPetugasPeran($peran);
        $this->pindahkanPetugasLama();
        $this->petugas()->where('peran', $peran)->delete();
        foreach (self::unikOrang($orang) as $i => $o) {
            $this->petugas()->create(['anggota_id' => $o['id'], 'nama' => $o['nama'], 'peran' => $peran, 'urutan' => $i]);
        }
        $this->unsetRelation('petugas');
        $this->ringkasPetugas();
        $this->catatPerubahanPetugas($peran, $lama);
    }

    public function tambahPetugas(string $peran, ?int $id, string $nama): void
    {
        $lama = $this->namaPetugasPeran($peran);
        $this->pindahkanPetugasLama();
        $urutan = (int) $this->petugas()->where('peran', $peran)->max('urutan') + 1;
        $this->petugas()->create(['anggota_id' => $id, 'nama' => $nama, 'peran' => $peran, 'urutan' => $urutan]);
        $this->unsetRelation('petugas');
        $this->ringkasPetugas();
        $this->catatPerubahanPetugas($peran, $lama);
    }

    /** Nama petugas satu peran (untuk riwayat perubahan) */
    private function namaPetugasPeran(string $peran): array
    {
        return $this->exists ? $this->petugasPeran($peran)->pluck('nama')->map(fn ($n) => trim((string) $n))->filter()->values()->all() : [];
    }

    /** Catat pergantian petugas, kecuali saat risalah baru dibuat (isi awal, bukan perubahan) */
    private function catatPerubahanPetugas(string $peran, array $lama): void
    {
        if ($this->wasRecentlyCreated) {
            return;
        }
        RisalahPerubahan::catat($this, $peran, $lama, $this->namaPetugasPeran($peran));
    }

    /**
     * Risalah lama yang belum punya baris di tabel petugas: salin dulu dari kolom lama,
     * supaya mengubah satu peran tidak menghilangkan peran lain.
     */
    public function pindahkanPetugasLama(): void
    {
        if (! $this->exists || $this->petugas()->exists()) {
            return;
        }
        $this->unsetRelation('petugas');
        $urut = [];
        foreach ($this->petugasEfektif() as $p) {
            $urut[$p->peran] = ($urut[$p->peran] ?? -1) + 1;
            $this->petugas()->create(['anggota_id' => $p->anggota_id, 'nama' => $p->nama, 'peran' => $p->peran, 'urutan' => $urut[$p->peran]]);
        }
        $this->unsetRelation('petugas');
    }

    /**
     * Kolom lama diisi ringkasan untuk tampilan/pencarian/export:
     * perekam_1 = perekam pertama, perekam_2 = perekam lainnya (dipisah koma); peran lain = semua nama dipisah koma.
     * *_id = orang pertama (atau kedua untuk perekam_2).
     */
    public function ringkasPetugas(): void
    {
        $p = $this->petugas()->get();
        if ($p->isEmpty() && ! $this->exists) {
            return;
        }
        $per = fn ($peran) => $p->where('peran', $peran)->values();
        $gabung = fn ($c) => $c->isEmpty() ? null : $c->pluck('nama')->implode(', ');
        $rek = $per('perekam');

        $kolom = [
            'perekam_1'    => $rek->first()->nama ?? '-',
            'perekam_1_id' => $rek->first()->anggota_id ?? null,
            'perekam_2'    => $gabung($rek->slice(1)),
            'perekam_2_id' => $rek->get(1)->anggota_id ?? null,
        ];
        foreach (['transkrip', 'editor', 'validator'] as $peran) {
            $c = $per($peran);
            $kolom[$peran] = $gabung($c);
            $kolom["{$peran}_id"] = $c->first()->anggota_id ?? null;
        }

        static::withTrashed()->whereKey($this->id)->toBase()->update($kolom);
        $this->forceFill($kolom)->syncOriginalAttributes(array_keys($kolom));
    }

    /** Hapus duplikat (orang yang sama dua kali dalam satu peran) */
    public static function unikOrang(array $orang): array
    {
        $lihat = [];
        $out = [];
        foreach ($orang as $o) {
            $nama = trim((string) ($o['nama'] ?? ''));
            if ($nama === '' && empty($o['id'])) {
                continue;
            }
            $kunci = ! empty($o['id']) ? 'id:' . $o['id'] : 'nm:' . mb_strtolower($nama);
            if (isset($lihat[$kunci])) {
                continue;
            }
            $lihat[$kunci] = true;
            $out[] = ['id' => ! empty($o['id']) ? (int) $o['id'] : null, 'nama' => $nama];
        }

        return $out;
    }

    /**
     * Teks kolom lama -> daftar orang. "Bani, Wiwid & Santi" dipecah; nama pertama memakai $id bila ada,
     * nama lain dicocokkan ke anggota. Kata seperti "Barengan" disimpan sebagai teks utuh.
     */
    public static function uraiTeks($id, $teks, $namaAnggota, ?\App\Services\ImporRisalahExcel $pencocok = null): array
    {
        $teks = trim(preg_replace('/\s+/', ' ', (string) $teks));
        if ($teks === '' || $teks === '-') {
            return $id && isset($namaAnggota[$id]) ? [['id' => (int) $id, 'nama' => $namaAnggota[$id]]] : [];
        }
        $bagian = array_values(array_filter(array_map('trim', preg_split('/\s*(?:,|&|\/|\bdan\b)\s*/iu', $teks))));
        if (count($bagian) <= 1 || in_array(mb_strtolower($bagian[0]), self::BUKAN_NAMA, true)) {
            $nama = $id && isset($namaAnggota[$id]) ? $namaAnggota[$id] : $teks;
            $cocok = ! $id && $pencocok && ! in_array(mb_strtolower($teks), self::BUKAN_NAMA, true) ? $pencocok->cocokkan($teks) : null;

            return [['id' => $id ? (int) $id : $cocok?->id, 'nama' => $cocok?->nama ?? $nama]];
        }

        $out = [];
        foreach ($bagian as $i => $b) {
            if ($i === 0 && $id) {
                $out[] = ['id' => (int) $id, 'nama' => $namaAnggota[$id] ?? $b];
                continue;
            }
            $a = $pencocok?->cocokkan($b);
            $out[] = ['id' => $a?->id, 'nama' => $a?->nama ?? $b];
        }

        return $out;
    }

    /** Samakan nama tampilan di risalah bila nama data master berubah. */
    public static function sinkronNama(string $kolomId, string $kolomNama, int $id, string $nama): void
    {
        static::withTrashed()->where($kolomId, $id)->update([$kolomNama => $nama]);
    }

    public function validatorAnggota()
    {
        return $this->belongsTo(Anggota::class, 'validator_id')->withTrashed();
    }

    /** Hitung ulang label masa sidang semua risalah (dipanggil setelah periode masa sidang diubah) */
    public static function sinkronMasaSidang(): int
    {
        $daftar = MasaSidang::daftarBertanggal();
        $diubah = 0;
        static::withTrashed()->select(['id', 'tgl', 'masa_sidang'])->orderBy('id')
            ->chunkById(500, function ($rows) use ($daftar, &$diubah) {
                foreach ($rows as $r) {
                    $label = MasaSidang::labelUntukTanggal($r->tgl, $daftar);
                    if ($label !== null && $label !== $r->masa_sidang) {
                        static::withTrashed()->whereKey($r->id)->toBase()->update(['masa_sidang' => $label]);
                        $diubah++;
                    }
                }
            });

        return $diubah;
    }

    public function statusLogs()
    {
        return $this->hasMany(RisalahStatusLog::class)->latest('id');
    }

    public function perubahans()
    {
        return $this->hasMany(RisalahPerubahan::class)->latest('id');
    }

    public function lampirans()
    {
        return $this->hasMany(RisalahLampiran::class)->latest('id');
    }

    /** Daftar nama petugas yang bertugas (unik, tanpa kosong) */
    public function namaPetugas(): array
    {
        return $this->petugasEfektif()->whereIn('peran', self::PERAN_TUGAS)
            ->pluck('nama')->map(fn ($n) => trim((string) $n))->filter()->unique()->values()->all();
    }
}
