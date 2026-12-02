<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Risalah;
use App\Models\RisalahStatusLog;
use App\Models\RuangRapat;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Impor jadwal risalah dari rekap Excel "Data Petugas Perekaman".
 *
 * Kolom dikenali dari judul baris pertama: Unit kerja, Tanggal, Waktu, Tempat, Perekam 1/2,
 * Transkrip, Editor, Rapat, Agenda, Progress, Keterangan Hasil, Tanggal Selesai, Validasi, Durasi.
 * Baris tanpa tanggal (mis. blok rekap di bawah tabel) dilewati.
 */
class ImporRisalahExcel
{
    /** Kata yang bukan nama orang di kolom petugas */
    private const BUKAN_NAMA = ['barengan', 'internal', 'mandiri', '-', 'tidak ada'];

    private const KOLOM = [
        'unit'      => ['unit kerja', 'unit'],
        'tgl'       => ['tanggal'],
        'jam'       => ['waktu', 'jam'],
        'tempat'    => ['tempat', 'ruangan'],
        'perekam_1' => ['perekam 1'],
        'perekam_2' => ['perekam 2'],
        'transkrip' => ['transkrip'],
        'editor'    => ['editor'],
        'rapat'     => ['rapat'],
        'agenda'    => ['agenda'],
        'progress'  => ['progress'],
        'hasil'     => ['keterangan hasil'],
        'selesai'   => ['tanggal selesai'],
        'validasi'  => ['validasi'],
        'durasi'    => ['durasi'],
    ];

    /** @var Collection<int, Anggota> */
    private Collection $anggota;

    /** panggilan (lowercase) => id anggota, dari file pemetaan */
    private array $peta = [];

    private array $unitBaru = [];
    private array $ruangTeks = [];

    /** laporan pencocokan nama: panggilan => ['anggota' => nama|null, 'ambigu' => [...]] */
    public array $nama = [];

    /**
     * @param  array<string, int|string|null>  $peta  pemetaan dari layar impor: panggilan => id anggota (kosong = biarkan teks)
     */
    public function __construct(?string $fileMap = null, array $peta = [])
    {
        $this->anggota = Anggota::withTrashed()->get(['id', 'nama']);
        if ($fileMap) {
            $this->muatPeta($fileMap);
        }
        foreach ($peta as $panggilan => $id) {
            if ($id && ($a = $this->anggota->firstWhere('id', (int) $id))) {
                $this->peta[self::kunci($panggilan)] = $a->id;
            }
        }
    }

    /**
     * Baca & petakan seluruh baris. Tidak menulis apa pun ke database.
     *
     * @return array{baris: array<int, array>, lewat: array<int, string>}
     */
    public function baca(string $path): array
    {
        $sheet = self::muatTanpaPeringatanBasedir($path)->getSheet(0);
        self::isiSelGabung($sheet);
        $data = $sheet->toArray(null, true, false, false);
        $kolom = $this->petakanJudul($data[0] ?? []);

        $baris = [];
        $lewat = [];
        foreach (array_slice($data, 1) as $i => $r) {
            $nomorBaris = $i + 2;
            $tgl = self::tanggal($r[$kolom['tgl']] ?? null);
            if (! $tgl) {
                if (array_filter($r, fn ($v) => trim((string) $v) !== '')) {
                    $lewat[$nomorBaris] = 'tanpa tanggal (dilewati)';
                }
                continue;
            }
            $baris[$nomorBaris] = $this->petakanBaris($r, $kolom, $tgl);
        }

        return ['baris' => $baris, 'lewat' => $lewat];
    }

    /**
     * Simpan hasil baca ke database (satu transaksi). Baris yang sudah ada (tanggal + jam + unit + agenda sama) dilewati.
     *
     * @return array{dibuat: int, duplikat: int, unit_baru: array, ruang_teks: array}
     */
    public function simpan(array $baris, ?Anggota $oleh = null): array
    {
        $dibuat = 0;
        $duplikat = 0;

        DB::transaction(function () use ($baris, $oleh, &$dibuat, &$duplikat) {
            foreach ($baris as $b) {
                $unitId = $this->idUnit($b['unit_kerja']);
                [$ruangId, $tempat] = $b['tempat'] === '-' ? [null, '-'] : $this->idRuang($b['tempat']);

                if ($this->sudahAda($b)) {
                    $duplikat++;
                    continue;
                }

                $r = new Risalah();
                $r->fill([
                    'unit_kerja' => $b['unit_kerja'], 'unit_kerja_id' => $unitId,
                    'tgl' => $b['tgl'], 'jam' => $b['jam'],
                    'tempat' => $tempat, 'ruang_rapat_id' => $ruangId,
                    'rapat' => $b['rapat'], 'agenda' => $b['agenda'],
                    'status' => $b['status'], 'durasi_menit' => $b['durasi_menit'],
                    'perekam_1' => $b['perekam_1']['teks'] ?? '-',
                ]);
                $r->masa_sidang = '-'; // diisi otomatis dari tanggal rapat saat disimpan
                $r->save();

                // Petugas per peran (semua nama); nilai dari file menang atas pengisian otomatis
                $r->aturPetugas('perekam', [...($b['perekam_1']['orang'] ?? []), ...($b['perekam_2']['orang'] ?? [])]);
                foreach (['transkrip', 'editor', 'validator'] as $peran) {
                    $r->aturPetugas($peran, $b[$peran]['orang'] ?? []);
                }
                $r->toBase()->where('id', $r->id)->update([
                    'tgl_selesai'  => $b['tgl_selesai'],
                    'tgl_validasi' => null,
                ]);

                RisalahStatusLog::create([
                    'risalah_id' => $r->id, 'status_lama' => null, 'status_baru' => $b['status'],
                    'anggota_id' => $oleh?->id, 'nama_pengubah' => $oleh ? $oleh->nama . ' (impor Excel)' : 'Impor Excel',
                ]);
                $dibuat++;
            }
        });

        return ['dibuat' => $dibuat, 'duplikat' => $duplikat, 'unit_baru' => array_keys($this->unitBaru), 'ruang_teks' => array_keys($this->ruangTeks)];
    }

    /**
     * File .xlsx dari Google Sheets/WPS memakai path absolut di dalam zip (mis. /xl/worksheets/sheet1.xml).
     * PhpSpreadsheet mengecek path itu dengan file_exists(); di server dengan open_basedir (aaPanel)
     * muncul peringatan yang oleh Laravel diubah jadi exception. Peringatan itu tidak berbahaya
     * (file_exists tetap false, file dibaca dari zip), jadi hanya peringatan open_basedir yang diabaikan.
     */
    private static function muatTanpaPeringatanBasedir(string $path): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $sebelumnya = null;
        $sebelumnya = set_error_handler(function (int $no, string $pesan, string $file = '', int $baris = 0) use (&$sebelumnya) {
            if (str_contains($pesan, 'open_basedir restriction in effect')) {
                return true;
            }

            return $sebelumnya ? $sebelumnya($no, $pesan, $file, $baris) : false;
        });

        try {
            return IOFactory::load($path);
        } finally {
            restore_error_handler();
        }
    }

    /** Jadwal yang sama (tanggal + jam + unit + agenda) sudah ada, termasuk yang di tempat sampah */
    public function sudahAda(array $b): bool
    {
        return Risalah::withTrashed()->where('tgl', $b['tgl'])->where('jam', 'like', $b['jam'] . '%')
            ->where('unit_kerja', $b['unit_kerja'])->where('agenda', $b['agenda'])->exists();
    }

    /**
     * Sel gabung (merge) hanya menyimpan nilai di sel kiri-atas; isi ke semua selnya
     * supaya baris di bawahnya tidak terbaca kosong (mis. perekam yang sama untuk 2 sesi).
     */
    private static function isiSelGabung(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        foreach ($sheet->getMergeCells() as $rentang) {
            $sel = Coordinate::extractAllCellReferencesInRange($rentang);
            $nilai = $sheet->getCell($sel[0])->getValue();
            $sheet->unmergeCells($rentang);
            foreach (array_slice($sel, 1) as $ref) {
                $sheet->getCell($ref)->setValue($nilai);
            }
        }
    }

    /** Unit kerja yang akan dibuat & tempat di luar master ruang (untuk pratinjau) */
    public function masterBaru(array $baris): array
    {
        $unit = UnitKerja::pluck('nama')->map(fn ($n) => self::kunci($n))->all();
        $ruang = RuangRapat::pluck('nama')->map(fn ($n) => self::kunciRuang($n))->all();
        $u = collect($baris)->pluck('unit_kerja')->unique()->reject(fn ($n) => in_array(self::kunci($n), $unit, true))->values()->all();
        $t = collect($baris)->pluck('tempat')->unique()->reject(fn ($n) => $n === '-' || in_array(self::kunciRuang($n), $ruang, true))
            ->values()->all();

        return ['unit' => $u, 'ruang' => $t];
    }

    // ===================================================================

    private function petakanJudul(array $judul): array
    {
        $norm = array_map(fn ($j) => self::kunci($j), $judul);
        $hasil = [];
        foreach (self::KOLOM as $k => $nama) {
            foreach ($norm as $i => $j) {
                foreach ($nama as $n) {
                    // "rapat" hanya kolom yang judulnya persis "rapat"; lainnya cukup diawali
                    if (($k === 'rapat' && $j === $n) || ($k !== 'rapat' && str_starts_with($j, $n))) {
                        $hasil[$k] ??= $i;
                    }
                }
            }
        }
        foreach (['unit', 'tgl', 'jam', 'agenda'] as $wajib) {
            if (! isset($hasil[$wajib])) {
                throw new \RuntimeException("Kolom \"{$wajib}\" tidak ditemukan di baris judul.");
            }
        }

        return $hasil;
    }

    private function petakanBaris(array $r, array $k, string $tgl): array
    {
        $ambil = fn ($nama) => isset($k[$nama]) ? trim((string) ($r[$k[$nama]] ?? '')) : '';
        $catatan = [];

        $jam = self::jam($ambil('jam'));
        if (! $jam) {
            $catatan[] = 'jam tidak terbaca, diisi 00:00';
            $jam = '00:00';
        }

        $selesaiMentah = $k['selesai'] ?? null;
        $tglSelesai = $selesaiMentah !== null ? self::tanggal($r[$selesaiMentah] ?? null) : null;
        if (! $tglSelesai && ($s = $ambil('selesai')) !== '' && $s !== '-') {
            $catatan[] = "tanggal selesai \"{$s}\" diabaikan";
        }

        $validasi = $ambil('validasi');
        $status = self::status($ambil('progress'), $ambil('hasil'), $validasi, $tgl);
        if (! in_array($status, ['Risalah Sementara', 'Risalah Validasi'], true)) {
            $tglSelesai = null;
        }

        $tempat = preg_replace('/\s+/', ' ', $ambil('tempat')) ?: '-';
        $agenda = $ambil('agenda');

        return [
            'unit_kerja'   => preg_replace('/\s+/', ' ', $ambil('unit')) ?: '-',
            'tgl'          => $tgl,
            'jam'          => $jam,
            'tempat'       => $tempat,
            'perekam_1'    => $this->petugas($ambil('perekam_1')),
            'perekam_2'    => $this->petugas($ambil('perekam_2')),
            'transkrip'    => $this->petugas($ambil('transkrip')),
            'editor'       => $this->petugas($ambil('editor')),
            'validator'    => $status === 'Risalah Validasi' ? $this->petugas($validasi) : null,
            'rapat'        => $ambil('rapat') ?: (mb_strimwidth($agenda, 0, 60, '…') ?: '-'),
            'agenda'       => $agenda !== '' ? '<p>' . e($agenda) . '</p>' : '<p>-</p>',
            'status'       => $status,
            'tgl_selesai'  => $tglSelesai,
            'durasi_menit' => self::durasi($ambil('durasi')),
            'catatan'      => $catatan,
        ];
    }

    /**
     * Teks petugas -> ['teks' => tampilan, 'id' => id orang pertama|null, 'orang' => [[id, nama], ...]] atau null bila kosong.
     * Semua nama dalam teks ("Bani, Wiwid, Santi") menjadi petugas masing-masing.
     */
    private function petugas(string $teks): ?array
    {
        $teks = trim(preg_replace('/\s+/', ' ', $teks));
        if ($teks === '' || $teks === '-') {
            return null;
        }
        $orang = array_values(array_filter(array_map('trim', preg_split('/\s*(?:,|&|\/|\bdan\b)\s*/iu', $teks))));
        $pertama = $orang[0] ?? '';
        // "Barengan", "Internal", dll. bukan nama petugas -> dikosongkan
        if ($pertama === '' || in_array(mb_strtolower($pertama), self::BUKAN_NAMA, true)) {
            return null;
        }

        $daftar = [];
        foreach ($orang as $o) {
            $a = $this->cariAnggota($o);
            $daftar[] = ['id' => $a?->id, 'nama' => $a?->nama ?? $o];
        }
        $semuaCocok = collect($daftar)->every(fn ($d) => $d['id']);

        return [
            'teks'  => $semuaCocok ? collect($daftar)->pluck('nama')->implode(', ') : $teks,
            'id'    => $daftar[0]['id'],
            'orang' => $daftar,
        ];
    }

    /** Cocokkan satu nama / panggilan ke anggota (null bila tidak ketemu atau ambigu) */
    public function cocokkan(string $panggilan): ?Anggota
    {
        return $this->cariAnggota($panggilan);
    }

    private function cariAnggota(string $panggilan): ?Anggota
    {
        $p = self::kunci($panggilan);
        if (array_key_exists($p, $this->nama) && ! isset($this->peta[$p])) {
            $id = $this->nama[$p]['id'];

            return $id ? $this->anggota->firstWhere('id', $id) : null;
        }

        if (isset($this->peta[$p])) {
            $a = $this->anggota->firstWhere('id', $this->peta[$p]);
            $this->nama[$p] = ['panggilan' => $panggilan, 'id' => $a?->id, 'anggota' => $a?->nama, 'ambigu' => [], 'sumber' => 'peta'];

            return $a;
        }

        $kata = fn ($n) => preg_split('/[\s.,]+/u', self::kunci($n), -1, PREG_SPLIT_NO_EMPTY);
        $langkah = [
            fn ($a) => self::kunci($a->nama) === $p,                                  // nama persis
            fn ($a) => ($kata($a->nama)[0] ?? '') === $p,                              // kata pertama
            fn ($a) => in_array($p, $kata($a->nama), true),                            // salah satu kata
            fn ($a) => collect($kata($a->nama))->contains(fn ($w) => mb_strlen($p) >= 3 && str_starts_with($w, $p)), // awalan (Erin -> Erine)
        ];
        foreach ($langkah as $cocok) {
            $hasil = $this->anggota->filter($cocok)->values();
            if ($hasil->count() === 1) {
                $this->nama[$p] = ['panggilan' => $panggilan, 'id' => $hasil[0]->id, 'anggota' => $hasil[0]->nama, 'ambigu' => [], 'sumber' => 'otomatis'];

                return $hasil[0];
            }
            if ($hasil->count() > 1) {
                $this->nama[$p] = ['panggilan' => $panggilan, 'id' => null, 'anggota' => null, 'ambigu' => $hasil->pluck('nama')->all(), 'sumber' => 'otomatis'];

                return null;
            }
        }
        $this->nama[$p] = ['panggilan' => $panggilan, 'id' => null, 'anggota' => null, 'ambigu' => [], 'sumber' => 'otomatis'];

        return null;
    }

    /** File pemetaan CSV: panggilan;nama lengkap atau id (pemisah ; atau ,) */
    private function muatPeta(string $file): void
    {
        if (! is_file($file)) {
            throw new \RuntimeException("File pemetaan tidak ditemukan: {$file}");
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
            $kolom = array_map('trim', preg_split('/[;,\t]/', $baris, 2));
            if (count($kolom) < 2 || $kolom[0] === '' || str_starts_with($kolom[0], '#')) {
                continue;
            }
            $tujuan = ctype_digit($kolom[1])
                ? $this->anggota->firstWhere('id', (int) $kolom[1])
                : $this->anggota->first(fn ($a) => self::kunci($a->nama) === self::kunci($kolom[1]));
            if (! $tujuan) {
                throw new \RuntimeException("Pemetaan \"{$kolom[0]}\": anggota \"{$kolom[1]}\" tidak ditemukan.");
            }
            $this->peta[self::kunci($kolom[0])] = $tujuan->id;
        }
    }

    private function idUnit(string $nama): ?int
    {
        if ($nama === '-') {
            return null;
        }
        $u = UnitKerja::all(['id', 'nama'])->first(fn ($u) => self::kunci($u->nama) === self::kunci($nama));
        if (! $u) {
            $u = UnitKerja::create(['nama' => $nama, 'deskripsi' => 'Ditambahkan dari impor Excel']);
            $this->unitBaru[$nama] = true;
        }

        return $u->id;
    }

    /**
     * Ruang cocok master -> [id, nama master]; tidak cocok -> [null, teks apa adanya].
     * Master ruang hanya acuan, jadi tidak dibuat otomatis.
     *
     * @return array{0: ?int, 1: string}
     */
    private function idRuang(string $tempat): array
    {
        $kunci = self::kunciRuang($tempat);
        $r = RuangRapat::all(['id', 'nama'])->first(fn ($r) => self::kunciRuang($r->nama) === $kunci);
        if (! $r) {
            $this->ruangTeks[$tempat] = true;

            return [null, $tempat];
        }

        return [$r->id, $r->nama];
    }

    // ===================================================================

    public static function kunci($v): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $v)));
    }

    /** "R. Sriwijaya Gd B Lt. 2 (zoom meeting)" & "Ruang Sriwijaya" -> "sriwijaya" */
    public static function kunciRuang($v): string
    {
        $s = self::kunci(preg_replace('/\(.*?\)/', '', (string) $v));
        $s = preg_replace('/^(r\.|ruang(\s+rapat)?)\s*/u', '', $s);
        $s = preg_replace('/\s+(gd\.?|g\.|gedung)\s.*$/u', '', $s);

        return trim($s);
    }

    public static function tanggal($v): ?string
    {
        if ($v instanceof \DateTimeInterface) {
            return Carbon::instance($v)->toDateString();
        }
        if (is_numeric($v) && $v > 20000 && $v < 80000) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject($v))->toDateString();
        }
        $s = trim((string) $v);
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $f) {
            try {
                $d = Carbon::createFromFormat('!' . $f, $s);
                if ($d && $d->format($f) === $s) {
                    return $d->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    /** "13.00", "9:30", "13.00 (menyesuaikan)" -> "13:00" */
    public static function jam($v): ?string
    {
        if (is_numeric($v) && $v > 0 && $v < 1) { // pecahan hari Excel
            $menit = (int) round($v * 1440);

            return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
        }
        if (is_numeric($v) && $v >= 1 && $v < 24) { // "19.00"/"8.30" terbaca sebagai angka 19 / 8.3
            $j = (int) floor($v);
            $m = (int) round(($v - $j) * 100);

            return $m < 60 ? sprintf('%02d:%02d', $j, $m) : null;
        }

        return preg_match('/^\s*(\d{1,2})[.:](\d{2})/', (string) $v, $m) && (int) $m[1] < 24 && (int) $m[2] < 60
            ? sprintf('%02d:%02d', $m[1], $m[2]) : null;
    }

    /** "40.43" = 40 menit 43 detik -> 41 menit; "126" -> 126; "-" -> null */
    public static function durasi($v): ?int
    {
        $s = str_replace(',', '.', trim((string) $v));
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $s, $m)) {
            return null;
        }
        $detik = isset($m[2]) ? (int) str_pad($m[2], 2, '0') : 0;
        $menit = (int) $m[1] + ($detik >= 30 ? 1 : 0);

        return $menit > 0 ? min($menit, 1440) : null;
    }

    /** Pemetaan status dari kolom Progress, Keterangan Hasil & Validasi */
    public static function status(string $progress, string $hasil, string $validasi, string $tgl): string
    {
        $p = self::kunci($progress);
        $h = self::kunci($hasil);
        $v = self::kunci($validasi);

        if ($v !== '' && $v !== '-') {
            return 'Risalah Validasi';
        }
        if ($p === 'internal' || $h === 'internal' || str_contains($h, 'risalah ok')) {
            return 'Risalah Sementara';
        }
        if (str_contains($p, 'transcript') || str_contains($p, 'transkrip') || str_contains($h, 'progres')) {
            return 'Transkripsi';
        }

        return $tgl <= now()->toDateString() ? 'Perekaman' : 'Belum Terlaksana';
    }
}
