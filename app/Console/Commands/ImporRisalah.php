<?php

namespace App\Console\Commands;

use App\Services\ImporRisalahExcel;
use Illuminate\Console\Command;

/**
 * php artisan risalah:impor "D:\Data Petugas.xlsx"              -> pratinjau (tidak menyimpan)
 * php artisan risalah:impor "D:\Data Petugas.xlsx" --simpan     -> simpan ke database
 * php artisan risalah:impor file.xlsx --peta=peta.csv           -> pemetaan panggilan -> anggota
 */
class ImporRisalah extends Command
{
    protected $signature = 'risalah:impor
        {file : Path file Excel (.xlsx)}
        {--simpan : Simpan ke database (tanpa opsi ini hanya pratinjau)}
        {--peta= : File CSV pemetaan "panggilan;nama lengkap anggota" untuk nama yang tidak cocok otomatis}';

    protected $description = 'Impor jadwal risalah dari rekap Excel Data Petugas Perekaman';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        try {
            $impor = new ImporRisalahExcel($this->option('peta'));
            ['baris' => $baris, 'lewat' => $lewat] = $impor->baca($file);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $baris) {
            $this->warn('Tidak ada baris jadwal yang terbaca.');

            return self::FAILURE;
        }

        $nama = fn ($p) => $p ? $p['teks'] . (collect($p['orang'])->every(fn ($o) => $o['id']) ? '' : ' ⚠') : '-';
        $this->info(count($baris) . ' jadwal terbaca' . ($lewat ? ', ' . count($lewat) . ' baris tanpa tanggal dilewati (blok rekap).' : '.'));
        $this->table(
            ['Baris', 'Tanggal', 'Jam', 'Unit', 'Status', 'Perekam 1', 'Transkrip', 'Editor', 'Validator', 'Durasi', 'Catatan'],
            collect($baris)->map(fn ($b, $no) => [
                $no, $b['tgl'], $b['jam'], $b['unit_kerja'], $b['status'], $nama($b['perekam_1']), $nama($b['transkrip']),
                $nama($b['editor']), $nama($b['validator']), $b['durasi_menit'] ? $b['durasi_menit'] . ' mnt' : '-',
                implode('; ', $b['catatan']),
            ])->values()->all()
        );

        // Ringkasan pencocokan nama
        $cocok = collect($impor->nama)->filter(fn ($n) => $n['id']);
        $gagal = collect($impor->nama)->reject(fn ($n) => $n['id']);
        $this->newLine();
        $this->info('Pencocokan nama panggilan -> anggota (' . $cocok->count() . ' cocok, ' . $gagal->count() . ' tidak):');
        $this->table(['Panggilan', 'Anggota', 'Keterangan'], collect($impor->nama)->sortBy('panggilan')->map(fn ($n) => [
            $n['panggilan'],
            $n['anggota'] ?? '-',
            $n['id'] ? ($n['sumber'] === 'peta' ? 'dari file pemetaan' : 'otomatis')
                : ($n['ambigu'] ? 'AMBIGU: ' . implode(' / ', $n['ambigu']) : 'TIDAK DITEMUKAN'),
        ])->values()->all());
        if ($gagal->isNotEmpty()) {
            $this->warn('⚠ Nama yang tidak cocok tetap disimpan sebagai teks (tanpa ID, tidak masuk Kinerja).');
            $this->line('  Untuk memetakan: buat file CSV, satu baris per nama, contoh:');
            foreach ($gagal->take(3) as $g) {
                $this->line("    {$g['panggilan']};Nama Lengkap Anggota");
            }
            $this->line('  lalu jalankan lagi dengan --peta=nama_file.csv');
        }

        $master = $impor->masterBaru($baris);
        if ($master['unit']) {
            $this->newLine();
            $this->info('Unit kerja baru yang akan dibuat di master:');
            $this->line('  ' . implode(', ', $master['unit']));
        }
        if ($master['ruang']) {
            $this->newLine();
            $this->info('Tempat di luar master ruang (disimpan sebagai teks, tanpa master baru):');
            $this->line('  ' . implode(', ', $master['ruang']));
        }

        if (! $this->option('simpan')) {
            $this->newLine();
            $this->comment('PRATINJAU — belum ada yang disimpan. Jalankan lagi dengan --simpan untuk menyimpan.');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive() && ! $this->confirm('Simpan ' . count($baris) . ' jadwal ke database?', true)) {
            $this->comment('Dibatalkan.');

            return self::SUCCESS;
        }

        try {
            $hasil = $impor->simpan($baris);
        } catch (\Throwable $e) {
            $this->error('Gagal menyimpan, tidak ada data yang masuk: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Selesai: {$hasil['dibuat']} jadwal disimpan, {$hasil['duplikat']} dilewati karena sudah ada.");
        $hasil['unit_baru'] && $this->line('Unit kerja baru : ' . implode(', ', $hasil['unit_baru']));
        $hasil['ruang_teks'] && $this->line('Tempat sebagai teks: ' . implode(', ', $hasil['ruang_teks']));

        return self::SUCCESS;
    }
}
