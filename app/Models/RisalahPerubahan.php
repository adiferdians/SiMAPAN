<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat perubahan isi risalah: siapa mengubah bagian apa, dari nilai apa ke apa, dan kapan.
 * Perubahan status dicatat terpisah di RisalahStatusLog.
 */
class RisalahPerubahan extends Model
{
    protected $table = 'risalah_perubahans';

    protected $fillable = ['risalah_id', 'kolom', 'nilai_lama', 'nilai_baru', 'anggota_id', 'nama_pengubah'];

    /** Kolom risalah yang dicatat beserta label tampilannya */
    public const LABEL = [
        'rapat'        => 'Nama rapat',
        'agenda'       => 'Agenda',
        'tgl'          => 'Tanggal',
        'jam'          => 'Jam',
        'unit_kerja'   => 'Unit kerja',
        'tempat'       => 'Tempat',
        'tgl_selesai'  => 'Tanggal selesai',
        'durasi_menit' => 'Durasi',
        'perekam'      => 'Perekam',
        'transkrip'    => 'Transkrip',
        'editor'       => 'Editor',
        'validator'    => 'Validator',
        'lampiran'     => 'File hasil',
    ];

    /** Panjang maksimal nilai yang disimpan (agenda bisa panjang) */
    private const MAKS = 500;

    public static function catat(Risalah $risalah, string $kolom, $lama, $baru): void
    {
        $lama = self::teks($kolom, $lama);
        $baru = self::teks($kolom, $baru);
        if ($lama === $baru) {
            return;
        }

        $user = auth()->user();

        static::create([
            'risalah_id'    => $risalah->id,
            'kolom'         => $kolom,
            'nilai_lama'    => $lama,
            'nilai_baru'    => $baru,
            'anggota_id'    => $user?->id,
            'nama_pengubah' => $user?->nama,
        ]);
    }

    /** Nilai -> teks polos untuk riwayat (HTML agenda dibuang tag-nya, dipotong bila panjang) */
    public static function teks(string $kolom, $nilai): ?string
    {
        if (is_array($nilai)) {
            $nilai = implode(', ', array_filter(array_map('trim', $nilai), fn ($n) => $n !== ''));
        }
        if ($nilai instanceof \DateTimeInterface) {
            $nilai = $nilai->format('Y-m-d');
        }
        if ($kolom === 'agenda' && $nilai !== null) {
            $nilai = html_entity_decode(strip_tags(preg_replace('/<\/(p|li|div|h\d)>|<br\s*\/?>/i', ' ', (string) $nilai)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $nilai = trim(preg_replace('/\s+/u', ' ', (string) $nilai));
        if ($kolom === 'jam') {
            $nilai = substr($nilai, 0, 5);
        }

        return $nilai === '' ? null : mb_strimwidth($nilai, 0, self::MAKS, '…');
    }

    public function label(): string
    {
        return self::LABEL[$this->kolom] ?? ucfirst(str_replace('_', ' ', $this->kolom));
    }

    /** Nilai untuk tampilan (tanggal & durasi dibuat terbaca) */
    public function tampil(?string $nilai): string
    {
        if ($nilai === null) {
            return '(kosong)';
        }
        if (in_array($this->kolom, ['tgl', 'tgl_selesai'], true) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return \Carbon\Carbon::parse($nilai)->locale('id')->isoFormat('D MMM YYYY');
        }
        if ($this->kolom === 'durasi_menit' && ctype_digit($nilai)) {
            return Risalah::durasiTerbaca((int) $nilai);
        }

        return $nilai;
    }
}
