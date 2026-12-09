<?php

namespace App\Services;

use App\Models\Risalah;
use App\Models\UrutanPembicara;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Dokumen "Label Urutan Pembicara" (DOCX & HTML/PDF) dari data risalah + urutan pembicara.
 * DOCX dibuat langsung (ZipArchive + WordprocessingML) sehingga tidak butuh paket tambahan.
 */
class DokumenUrutanPembicara
{
    private const LOGO = 'assets/images/logo-setjen-dpd.jpg';

    public function __construct(private UrutanPembicara $u)
    {
        $u->loadMissing('baris');
    }

    /** Isi kepala yang disalin dari risalah ("Ambil dari risalah") */
    public static function dariRisalah(Risalah $r): array
    {
        // "Masa Sidang II 2026/2027" -> masa "Masa Sidang II", tahun "2026/2027"
        $label = trim((string) $r->masa_sidang);
        $tahun = preg_match('/(\d{4}\s*\/\s*\d{4})\s*$/', $label, $m) ? str_replace(' ', '', $m[1]) : '';
        $masa = trim($tahun ? substr($label, 0, -strlen($m[0])) : $label);

        return [
            'nama_rapat'       => trim($r->rapat . ' ' . $r->unit_kerja),
            'tahun_sidang'     => $tahun ?: null,
            'masa_persidangan' => $masa && $masa !== '-' ? $masa : null,
            'jenis_rapat'      => $r->rapat,
            'tgl'              => Carbon::parse($r->tgl)->toDateString(),
            'tempat'           => $r->tempat,
            'waktu_mulai'      => substr((string) $r->jam, 0, 5) ?: null,
            'acara'            => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], ' ', (string) $r->agenda)), ENT_QUOTES | ENT_HTML5))),
            'perekam'          => $r->petugasPeran('perekam')->pluck('nama')->implode(', ') ?: null,
        ];
    }

    /** Isi kepala dokumen untuk dicetak */
    public static function kepala(UrutanPembicara $u): array
    {
        $jam = fn ($t) => $t ? str_replace(':', '.', substr($t, 0, 5)) . ' WIB' : '';

        return [
            'nama_rapat'   => $u->nama_rapat ?: '-',
            'tahun_sidang' => $u->tahun_sidang ?: '-',
            'masa'         => $u->masa_persidangan ?: '-',
            'jenis_rapat'  => $u->jenis_rapat ?: '-',
            'sifat_rapat'  => $u->sifat_rapat ?: 'Terbuka',
            'hari_tanggal' => $u->tgl ? $u->tgl->copy()->locale('id')->isoFormat('dddd, D MMMM YYYY') : '-',
            'tempat'       => $u->tempat ?: '-',
            'waktu'        => $jam($u->waktu_mulai),
            'acara'        => $u->acara ?: '',
            'pimpinan'     => collect($u->pimpinan ?? [])->pluck('nama')->all(),
            'sekretaris'   => $u->sekretaris_rapat ?: '',
            'kehadiran'    => collect($u->kehadiran ?? [])->pluck('nama')->all(),
            'mulai'        => $jam($u->waktu_mulai),
            'selesai'      => $jam($u->waktu_selesai),
            'perekam'      => $u->perekam ? [$u->perekam] : [],
        ];
    }

    public function namaFile(string $ext): string
    {
        $tgl = $this->u->tgl ? $this->u->tgl->copy()->locale('id')->isoFormat('dddd, D MMMM YYYY') : '';

        return Str::limit(trim(preg_replace('/\s+/', ' ', preg_replace('/[^\pL\pN ,()._-]+/u', '', "Daftar Urut Pembicara {$tgl} {$this->u->nama_rapat}"))), 150, '') . '.' . $ext;
    }

    /** Baris pembicara: teks yang dicetak */
    private function baris(): array
    {
        return $this->u->baris->map(fn ($b) => $b->teks_cetak)->all();
    }

    // ================================================================ HTML / PDF

    public function html(bool $cetakOtomatis = false): string
    {
        $logo = public_path(self::LOGO);

        return view('content.urutanPembicara.dokumen', [
            'k'     => self::kepala($this->u),
            'baris' => $this->baris(),
            'logo'  => is_file($logo) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logo)) : null,
            'cetak' => $cetakOtomatis,
            'judul' => pathinfo($this->namaFile('pdf'), PATHINFO_FILENAME),
        ])->render();
    }

    // ================================================================ DOCX

    public function docx(): string
    {
        $k = self::kepala($this->u);
        $x = fn ($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        // --- potongan WordprocessingML
        $run = fn (string $t, bool $b = false, int $sz = 22) => '<w:r><w:rPr>' . ($b ? '<w:b/>' : '') . '<w:sz w:val="' . $sz . '"/></w:rPr><w:t xml:space="preserve">' . $x($t) . '</w:t></w:r>';
        $para = fn (string $isi, string $jc = 'left', int $after = 0, string $extra = '') => '<w:p><w:pPr>' . $extra . '<w:spacing w:before="0" w:after="' . $after . '" w:line="240" w:lineRule="auto"/><w:jc w:val="' . $jc . '"/></w:pPr>' . $isi . '</w:p>';
        $sel = fn (int $w, string $isi, string $extra = '') => '<w:tc><w:tcPr><w:tcW w:w="' . $w . '" w:type="dxa"/>' . $extra . '<w:vAlign w:val="center"/></w:tcPr>' . $isi . '</w:tc>';
        $garis = '<w:tblBorders>' . collect(['top', 'left', 'bottom', 'right', 'insideH', 'insideV'])->map(fn ($s) => "<w:{$s} w:val=\"single\" w:sz=\"4\" w:space=\"0\" w:color=\"000000\"/>")->implode('') . '</w:tblBorders>';
        $tabel = fn (array $lebar, string $baris, string $extra = '') => '<w:tbl><w:tblPr><w:tblW w:w="' . array_sum($lebar) . '" w:type="dxa"/><w:jc w:val="center"/>' . $garis . '<w:tblLayout w:type="fixed"/><w:tblCellMar><w:top w:w="40" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:bottom w:w="40" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar>' . $extra . '</w:tblPr><w:tblGrid>' . collect($lebar)->map(fn ($w) => '<w:gridCol w:w="' . $w . '"/>')->implode('') . '</w:tblGrid>' . $baris . '</w:tbl>';
        $daftar = function (array $nama) use ($para, $run) {
            if (! $nama) {
                return $para($run('-'));
            }

            return collect($nama)->values()->map(fn ($n, $i) => $para($run(($i + 1) . '.') . '<w:r><w:tab/></w:r>' . $run($n), 'left', 0,
                '<w:tabs><w:tab w:val="left" w:pos="400"/></w:tabs><w:ind w:left="400" w:hanging="400"/>'))->implode('');
        };

        // --- kepala
        // grid 4 kolom: label | ":" | isi (2 kolom); baris terakhir: DIMULAI (3 kolom) | SELESAI (1 kolom)
        $L = [2350, 300, 1850, 4500];
        $baris = '';
        foreach ([
            ['Nama Rapat', $para($run($k['nama_rapat']))],
            ['Tahun Sidang', $para($run($k['tahun_sidang']))],
            ['Masa Persidangan', $para($run($k['masa']))],
            ['Jenis Rapat', $para($run($k['jenis_rapat']))],
            ['Sifat Rapat', $para($run($k['sifat_rapat']))],
            ['Hari, Tanggal Rapat', $para($run($k['hari_tanggal']))],
            ['Tempat', $para($run($k['tempat']))],
            ['Waktu', $para($run($k['waktu'] ?: '-', true))],
            ['Acara', $para($run($k['acara'] ?: '-'), 'both')],
            ['Pimpinan Rapat', $daftar($k['pimpinan'])],
            ['Sekretaris Rapat', $para($run($k['sekretaris'] ?: '-'))],
            ['Kehadiran Anggota', $daftar($k['kehadiran'])],
        ] as [$label, $isi]) {
            $baris .= '<w:tr><w:trPr><w:cantSplit/><w:trHeight w:val="480"/></w:trPr>' . $sel($L[0], $para($run($label, true))) . $sel($L[1], $para($run(':', true), 'center')) . $sel($L[2] + $L[3], $isi, '<w:gridSpan w:val="2"/>') . '</w:tr>';
        }
        $baris .= '<w:tr><w:trPr><w:cantSplit/><w:trHeight w:val="520"/></w:trPr>'
            . $sel($L[0] + $L[1] + $L[2], $para($run('RAPAT DIMULAI: ' . ($k['mulai'] ?: '-'), true)), '<w:gridSpan w:val="3"/>')
            . $sel($L[3], $para($run('RAPAT SELESAI: ' . ($k['selesai'] ?: '-'), true))) . '</w:tr>';
        $kepalaTabel = $tabel($L, $baris);

        // --- tabel pembicara (judul kolom berulang di tiap halaman)
        $P = [700, 8300];
        $isiP = '<w:tr><w:trPr><w:tblHeader/><w:trHeight w:val="450"/></w:trPr>' . $sel($P[0], $para($run('NO', true), 'center')) . $sel($P[1], $para($run('PEMBICARA', true), 'center')) . '</w:tr>';
        foreach ($this->baris() as $i => $nama) {
            $isiP .= '<w:tr><w:trPr><w:cantSplit/><w:trHeight w:val="450"/></w:trPr>' . $sel($P[0], $para($run(($i + 1) . '.', false, 20), 'center')) . $sel($P[1], $para($run($nama), 'center')) . '</w:tr>';
        }
        if (! $this->baris()) {
            $isiP .= '<w:tr><w:trPr><w:trHeight w:val="450"/></w:trPr>' . $sel($P[0], $para('')) . $sel($P[1], $para($run('-'), 'center')) . '</w:tr>';
        }

        // --- logo
        $logo = public_path(self::LOGO);
        $adaLogo = is_file($logo);
        $gambar = '';
        if ($adaLogo) {
            [$pw, $ph] = getimagesize($logo);
            $cx = 1440000; // lebar 4 cm (EMU)
            $cy = (int) round($cx * $ph / $pw);
            $gambar = $para('<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="' . $cx . '" cy="' . $cy . '"/><wp:docPr id="1" name="Logo"/>'
                . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
                . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:nvPicPr><pic:cNvPr id="1" name="logo.jpg"/><pic:cNvPicPr/></pic:nvPicPr>'
                . '<pic:blipFill><a:blip r:embed="rIdLogo"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
                . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>'
                . '</a:graphicData></a:graphic></wp:inline></w:drawing></w:r>', 'center', 200);
        }

        $perekam = $k['perekam'] ? implode(', ', $k['perekam']) : '..........................';
        $body = $gambar
            . $para($run('DEWAN PERWAKILAN DAERAH', true, 24), 'center')
            . $para($run('REPUBLIK INDONESIA', true, 24), 'center', 280)
            . $para($run('LABEL URUTAN PEMBICARA', true, 24), 'center', 280)
            . $kepalaTabel
            . '<w:p><w:r><w:br w:type="page"/></w:r></w:p>'
            . $tabel($P, $isiP)
            . $para('', 'left', 240)
            . $para($run('PEREKAM'), 'right', 900, '<w:ind w:right="900"/>')
            . $para($run('( ' . $perekam . ' )'), 'right', 0, '<w:ind w:right="600"/>');

        $dokumen = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
            . '<w:body>' . $body
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1418" w:header="567" w:footer="567" w:gutter="0"/></w:sectPr>'
            . '</w:body></w:document>';

        $gaya = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:eastAsia="Arial" w:cs="Arial"/><w:sz w:val="22"/><w:szCs w:val="22"/><w:lang w:val="id-ID"/></w:rPr></w:rPrDefault>'
            . '<w:pPrDefault><w:pPr><w:spacing w:after="0" w:line="240" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style></w:styles>';

        $tipe = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Default Extension="jpg" ContentType="image/jpeg"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>';
        $relsRoot = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>';
        $relsDoc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rIdGaya" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . ($adaLogo ? '<Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/logo.jpg"/>' : '')
            . '</Relationships>';
        $core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>' . $x('Label Urutan Pembicara ' . $k['nama_rapat']) . '</dc:title><dc:creator>SIMAPAN</dc:creator>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . now()->toIso8601ZuluString() . '</dcterms:created></cp:coreProperties>';

        $path = tempnam(sys_get_temp_dir(), 'dup') . '.docx';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $tipe);
        $zip->addFromString('_rels/.rels', $relsRoot);
        $zip->addFromString('docProps/core.xml', $core);
        $zip->addFromString('word/document.xml', $dokumen);
        $zip->addFromString('word/styles.xml', $gaya);
        $zip->addFromString('word/_rels/document.xml.rels', $relsDoc);
        if ($adaLogo) {
            $zip->addFile($logo, 'word/media/logo.jpg');
        }
        $zip->close();

        return $path;
    }
}
