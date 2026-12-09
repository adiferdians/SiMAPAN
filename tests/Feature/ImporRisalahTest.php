<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\RuangRapat;
use App\Models\UnitKerja;
use App\Services\ImporRisalahExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImporRisalahTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        // status "Belum Terlaksana" vs "Perekaman" bergantung pada tanggal hari ini
        \Illuminate\Support\Carbon::setTestNow('2026-12-01 08:00:00');
        foreach (['Arif Rahman', 'Muhammad Ovan', 'Vica Amelia', 'Bani Saputra', 'Wiwid Widya', 'Fajar Nugroho', 'Fajar Setiawan', 'Erine Damayanti'] as $i => $n) {
            DB::table('anggotas')->insert(['nama' => $n, 'nip' => "9{$i}", 'telepon' => '0', 'status' => 'aktif', 'role' => 'anggota', 'jk' => 'L',
                'pangkat_golongan' => '-', 'jabatan' => '-', 'email' => "x{$i}@t.id", 'password' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        }
        UnitKerja::create(['nama' => 'Komite I', 'deskripsi' => '-']);
        RuangRapat::create(['nama' => 'Ruang Sriwijaya', 'gedung' => 'B', 'lantai' => '2']);
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => '2026-12-15', 'tahun_sidang' => '2026/2027']);

        $judul = ['No', 'Unit kerja', 'Hari', 'Tanggal', 'Waktu (WIB)', 'Tempat', 'Perekam 1', 'Perekam 2', 'Transkrip', 'Editor', 'Rapat', 'Agenda',
            'Progress Transkrip & Risalah', 'Keterangan Hasil', 'Tanggal Selesai ', null, 'Validasi', 'Durasi Rapat (Menit)'];
        $tgl = fn ($d) => ExcelDate::PHPToExcel(new \DateTime($d));
        $baris = [
            [1, 'PURT', 'Senin', $tgl('2026-11-02'), '19.00', 'ZOOM Meeting', 'Arif', null, 'Arif', 'Vica', 'Rapat Pleno', 'Pengesahan SOP PURT',
                'Transcript Ok', 'Risalah OK', $tgl('2026-11-18'), null, 'Vica', 40.43],
            [2, 'Komite I', 'Selasa', $tgl('2026-11-03'), '10.00', 'R. Sriwijaya Gd B Lt. 2 (zoom meeting)', 'Ovan', null, 'Barengan', 'Bani, Wiwid, Erin', 'Rapat', 'Rapat Pimpinan',
                'Transcript Ok', 'Risalah OK', '-', null, 'Wiwid&Bani', '126'],
            [3, 'Komite I', 'Rabu', $tgl('2026-11-04'), '13.00 (menyesuaikan)', 'R. Kutai Gd. B Lt. 3', 'Fajar', null, 'Fajar', 'Internal', 'RDP', 'RDP dengan Menteri',
                'Transcript On Progress', null, 'eror pada rekaman', null, null, '-'],
            [4, 'BK', 'Kamis', $tgl('2026-12-03'), '09.00', null, null, null, null, null, 'Sidang Etik', 'Sesi I Sidang Etik', null, null, null, null, null, null],
            [],
            [null, 'Nama', 'Perekam', null, 'Risalah OK', 14],
            [null, 'Arif', 6],
        ];
        $ss = new Spreadsheet();
        $ss->getActiveSheet()->fromArray([$judul, ...$baris], null, 'A1', true);
        $this->file = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new Xlsx($ss))->save($this->file);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_pratinjau_tidak_menyimpan_dan_memetakan_kolom(): void
    {
        $this->artisan('risalah:impor', ['file' => $this->file])
            ->expectsOutputToContain('4 jadwal terbaca')
            ->expectsOutputToContain('AMBIGU: Fajar Nugroho / Fajar Setiawan')
            ->expectsOutputToContain('PRATINJAU')
            ->assertSuccessful();
        $this->assertSame(0, Risalah::count());

        $baris = array_values((new ImporRisalahExcel())->baca($this->file)['baris']);
        $this->assertSame(['Risalah Validasi', 'Risalah Validasi', 'Transkripsi', 'Belum Terlaksana'], array_column($baris, 'status'));
        $this->assertSame(['19:00', '10:00', '13:00', '09:00'], array_column($baris, 'jam'));
        $this->assertSame([41, 126, null, null], array_column($baris, 'durasi_menit'));
        $this->assertSame(['2026-11-18', null, null, null], array_column($baris, 'tgl_selesai'));
    }

    public function test_simpan_dengan_pemetaan_dan_tidak_dobel(): void
    {
        $peta = tempnam(sys_get_temp_dir(), 'peta');
        file_put_contents($peta, "# panggilan;nama\nFajar;Fajar Nugroho\n");

        $this->artisan('risalah:impor', ['file' => $this->file, '--simpan' => true, '--peta' => $peta])
            ->expectsConfirmation('Simpan 4 jadwal ke database?', 'yes')
            ->expectsOutputToContain('4 jadwal disimpan')
            ->assertSuccessful();

        $id = fn ($n) => Anggota::where('nama', $n)->value('id');
        $a = Risalah::where('rapat', 'Rapat Pleno')->firstOrFail();
        $this->assertSame(['Arif Rahman', $id('Arif Rahman'), 'Vica Amelia', $id('Vica Amelia'), '2026-11-18', 41, 'Masa Sidang II 2026/2027', 'ZOOM Meeting'],
            [$a->perekam_1, $a->perekam_1_id, $a->validator, $a->validator_id, $a->tgl_selesai->toDateString(), $a->durasi_menit, $a->masa_sidang, $a->tempat]);
        $this->assertSame('Impor Excel', $a->statusLogs()->first()->nama_pengubah);

        $b = Risalah::where('rapat', 'Rapat')->firstOrFail();
        $this->assertSame([null, null, 'Bani Saputra, Wiwid Widya, Erine Damayanti', $id('Bani Saputra'), 'Wiwid Widya, Bani Saputra', $id('Wiwid Widya')],
            [$b->transkrip, $b->transkrip_id, $b->editor, $b->editor_id, $b->validator, $b->validator_id]);
        // setiap nama menjadi petugas tersendiri
        $this->assertSame([$id('Bani Saputra'), $id('Wiwid Widya'), $id('Erine Damayanti')], $b->petugasPeran('editor')->pluck('anggota_id')->all());
        $this->assertSame([RuangRapat::where('nama', 'Ruang Sriwijaya')->value('id'), 'Ruang Sriwijaya'], [$b->ruang_rapat_id, $b->tempat], 'cocok master ruang');
        $this->assertNull($b->tgl_selesai);

        $c = Risalah::where('rapat', 'RDP')->firstOrFail();
        $this->assertSame(['Fajar Nugroho', $id('Fajar Nugroho'), null, null], [$c->perekam_1, $c->perekam_1_id, $c->editor, $c->editor_id]);

        $d = Risalah::where('rapat', 'Sidang Etik')->firstOrFail();
        $this->assertSame(['-', '-', 'Belum Terlaksana'], [$d->perekam_1, $d->tempat, $d->status]);

        // unit baru dibuat di master; ruang di luar master tetap teks apa adanya, tanpa master baru
        $this->assertTrue(UnitKerja::where('nama', 'PURT')->exists());
        $this->assertSame([null, 'R. Kutai Gd. B Lt. 3'], [$c->ruang_rapat_id, $c->tempat]);
        $this->assertSame(1, RuangRapat::count());

        // impor ulang: tidak ada yang dobel
        $this->artisan('risalah:impor', ['file' => $this->file, '--simpan' => true, '--peta' => $peta, '--no-interaction' => true])
            ->expectsOutputToContain('0 jadwal disimpan, 4 dilewati')
            ->assertSuccessful();
        $this->assertSame(4, Risalah::count());
        @unlink($peta);
    }
}
