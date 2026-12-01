<?php

namespace App\Exports;

use App\Models\Risalah;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export jadwal risalah ke Excel, satu tema dengan tabel di halaman Jadwal:
 * header hijau lembut, baris putih bergaris tipis, aksen hijau aplikasi,
 * status berwarna seperti pil di aplikasi. Tanggal & jam disimpan sebagai
 * nilai tanggal/waktu Excel asli (bisa diurutkan & difilter).
 */
class RisalahExport implements FromQuery, WithMapping, WithHeadings, WithCustomStartCell, WithColumnFormatting, WithEvents, WithTitle
{
    use Exportable;

    /** Warna tema aplikasi (sama dengan tabel Jadwal) */
    private const HIJAU = '548F12';
    private const HEADER_BG = 'F3F7EE';
    private const HEADER_TEKS = '5A6651';
    private const GARIS = 'E3E9DC';
    private const TEKS = '2B3524';
    private const REDUP = '6F7A66';
    private const ZEBRA = 'FAFCF7';

    /** Warna status: [teks, latar] — sama dengan pil status di halaman Jadwal */
    private const STATUS = [
        'Belum Terlaksana'  => ['5F6B72', 'F1F3F5'],
        'Perekaman'         => ['4B49AC', 'EEEEFB'],
        'Transkripsi'       => ['9A6B00', 'FFF6DC'],
        'Risalah Sementara' => ['0B7A91', 'E5F6FA'],
        'Risalah Validasi'  => ['3F6E0C', 'EEF6E4'],
    ];

    /** [judul, lebar] — urutan = kolom A..K */
    private const KOLOM = [
        ['No', 6],
        ['Unit Kerja', 22],
        ['Tanggal', 29],
        ['Jam', 9],
        ['Ruangan', 18],
        ['Perekam', 26],
        ['Transkrip', 20],
        ['Editor', 20],
        ['Rapat', 26],
        ['Agenda', 55],
        ['Status', 19],
    ];

    private const BARIS_HEADER = 4;

    private int $nomor = 0;

    public function __construct(protected $startDate, protected $endDate)
    {
    }

    public function title(): string
    {
        return 'Jadwal Risalah';
    }

    public function query()
    {
        return Risalah::query()
            ->whereBetween('tgl', [$this->startDate, $this->endDate])
            ->orderBy('tgl')->orderBy('jam');
    }

    public function startCell(): string
    {
        return 'A' . self::BARIS_HEADER;
    }

    public function headings(): array
    {
        return array_column(self::KOLOM, 0);
    }

    public function map($row): array
    {
        return [
            ++$this->nomor,
            $row->unit_kerja,
            $row->tgl ? ExcelDate::PHPToExcel(Carbon::parse($row->tgl)->startOfDay()) : null,
            self::jamExcel($row->jam),
            $row->tempat,
            collect([$row->perekam_1, $row->perekam_2])->map(fn ($n) => trim((string) $n))->filter(fn ($n) => $n !== '' && $n !== '-')->implode(', '),
            $row->transkrip,
            $row->editor,
            $row->rapat,
            self::agendaTeks($row->agenda),
            $row->status,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'C' => '[$-421]dddd, d mmmm yyyy', // Kamis, 6 Agustus 2026
            'D' => 'hh:mm',
        ];
    }

    /** "14:15[:00]" -> pecahan hari (format waktu Excel) */
    private static function jamExcel($jam): ?float
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', (string) $jam, $m)) {
            return null;
        }

        return ((int) $m[1] * 3600 + (int) $m[2] * 60 + (int) ($m[3] ?? 0)) / 86400;
    }

    /** HTML agenda (editor) -> teks rapi untuk sel Excel */
    public static function agendaTeks($html): string
    {
        if (blank($html)) {
            return '';
        }
        $teks = preg_replace(['~<br\s*/?>~i', '~</(p|div|li)>~i', '~<li[^>]*>~i'], ["\n", "\n", '• '], (string) $html);
        $teks = html_entity_decode(strip_tags($teks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = preg_replace("/[ \t]+/u", ' ', $teks);

        return trim(preg_replace("/\s*\n\s*/u", "\n", $teks));
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $e) => $this->tata($e->sheet->getDelegate())];
    }

    private function tata(Worksheet $s): void
    {
        $h = self::BARIS_HEADER;
        $akhirKol = 'K';
        $akhirBaris = max($h, $s->getHighestRow());
        $jumlah = $akhirBaris - $h;
        $data = "A" . ($h + 1) . ":{$akhirKol}{$akhirBaris}";

        $s->setShowGridlines(false);
        $s->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10.5)->getColor()->setRGB(self::TEKS);

        foreach (self::KOLOM as $i => [, $lebar]) {
            $s->getColumnDimensionByColumn($i + 1)->setWidth($lebar);
        }

        // ---- Judul & periode (rata kiri, seperti judul halaman aplikasi)
        $id = fn ($t) => Carbon::parse($t)->locale('id')->translatedFormat('j F Y');
        $s->setCellValue('A1', 'LAPORAN RISALAH RAPAT');
        $s->setCellValue('A2', "Periode {$id($this->startDate)} – {$id($this->endDate)}  ·  {$jumlah} jadwal");
        $s->mergeCells("A1:{$akhirKol}1");
        $s->mergeCells("A2:{$akhirKol}2");
        $s->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => self::TEKS]],
            'alignment' => ['vertical' => Alignment::VERTICAL_BOTTOM, 'indent' => 1],
        ]);
        $s->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10.5, 'color' => ['rgb' => self::REDUP]],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'indent' => 1],
        ]);
        // garis aksen hijau di bawah judul
        $s->getStyle("A2:{$akhirKol}2")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::HIJAU);
        $s->getRowDimension(1)->setRowHeight(28);
        $s->getRowDimension(2)->setRowHeight(22);
        $s->getRowDimension(3)->setRowHeight(10);

        // ---- Header tabel: latar hijau lembut, teks redup tebal
        $s->getStyle("A{$h}:{$akhirKol}{$h}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => self::HEADER_TEKS]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_BG]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CFE0BD']]],
        ]);
        foreach (['A', 'D', 'K'] as $k) {
            $s->getStyle("{$k}{$h}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setIndent(0);
        }
        $s->getRowDimension($h)->setRowHeight(30);

        if ($jumlah === 0) {
            $s->setCellValue('A' . ($h + 1), 'Tidak ada jadwal pada periode ini.');
            $s->mergeCells('A' . ($h + 1) . ":{$akhirKol}" . ($h + 1));
            $s->getStyle('A' . ($h + 1))->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => self::REDUP]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $s->getRowDimension($h + 1)->setRowHeight(36);
        } else {
            // ---- Baris data: putih, garis tipis antarbaris, zebra sangat halus
            $s->getStyle($data)->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1, 'wrapText' => true],
                'borders' => ['horizontal' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]]],
            ]);
            for ($r = $h + 1; $r <= $akhirBaris; $r++) {
                if (($r - $h) % 2 === 0) {
                    $s->getStyle("A{$r}:{$akhirKol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA);
                }
                // Tinggi baris mengikuti jumlah baris agenda (min. 30pt)
                $baris = max(1, substr_count((string) $s->getCell("J{$r}")->getValue(), "\n") + 1);
                $s->getRowDimension($r)->setRowHeight(max(30, 15 * $baris + 10));

                // Status bergaya pil: teks tebal berwarna di atas latar lembut
                $st = (string) $s->getCell("K{$r}")->getValue();
                [$warna, $latar] = self::STATUS[$st] ?? self::STATUS['Belum Terlaksana'];
                if ($st !== '') {
                    $s->getStyle("K{$r}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => $warna]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $latar]],
                    ]);
                }
            }

            $kolNo = 'A' . ($h + 1) . ":A{$akhirBaris}";
            $s->getStyle($kolNo)->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => self::REDUP]]]);
            foreach (['A', 'D', 'K'] as $k) {
                $s->getStyle("{$k}" . ($h + 1) . ":{$k}{$akhirBaris}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setIndent(0);
            }
            $s->getStyle('B' . ($h + 1) . ":B{$akhirBaris}")->getFont()->setBold(true);   // Unit kerja tebal
            $s->getStyle('I' . ($h + 1) . ":I{$akhirBaris}")->getFont()->setBold(true);   // Rapat tebal
            $s->getStyle('J' . ($h + 1) . ":J{$akhirBaris}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $s->getStyle('J' . ($h + 1) . ":J{$akhirBaris}")->getFont()->getColor()->setRGB('4A5543');

            $s->setAutoFilter("A{$h}:{$akhirKol}{$akhirBaris}");
        }

        // Garis penutup hijau tipis di bawah tabel
        $s->getStyle("A{$akhirBaris}:{$akhirKol}{$akhirBaris}")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CFE0BD');

        // Catatan kaki
        $kaki = $akhirBaris + 2;
        $s->setCellValue("A{$kaki}", 'Dicetak dari SIPMT · ' . now()->locale('id')->translatedFormat('j F Y, H:i') . ' WIB');
        $s->mergeCells("A{$kaki}:{$akhirKol}{$kaki}");
        $s->getStyle("A{$kaki}")->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '9AA394']],
            'alignment' => ['indent' => 1],
        ]);

        // ---- Navigasi & cetak
        $s->freezePane('B' . ($h + 1));
        $s->setSelectedCell('A' . ($h + 1));
        $s->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($h, $h);
        $s->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);
        $s->getHeaderFooter()->setOddFooter('&L&8Laporan Risalah Rapat&R&8Hal. &P / &N');

        $s->getParent()->getProperties()
            ->setCreator('Setjen DPD RI')
            ->setTitle('Laporan Risalah Rapat')
            ->setCategory('Laporan Resmi')
            ->setCompany('Setjen DPD RI');
    }
}
