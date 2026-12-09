<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\AnggotaDpd;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\UrutanPembicara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UrutanPembicaraTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;
    private Anggota $perekam;
    private Anggota $lain;
    private Risalah $r;
    private AnggotaDpd $ketua;
    private AnggotaDpd $sultan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->admin = $this->buat('Admin Risalah', 'admin');
        $this->perekam = $this->buat('Adi Ferdian');
        $this->lain = $this->buat('Bani');
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => '2026-12-20', 'tahun_sidang' => '2026/2027']);
        $this->ketua = AnggotaDpd::create(['nama' => 'Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N.', 'provinsi' => 'Kalimantan Timur']);
        $this->sultan = AnggotaDpd::create(['nama' => 'SULTAN HIDAYATULLAH SJAH II, S.I.P., M.A.P.']);

        $this->actingAs($this->admin)->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-12-08', 'jam' => '09:00', 'tempat' => 'Ruang Rapat Kutai lt.3',
            'rapat' => 'Audiensi', 'agenda' => '<p>Audiensi dg Panitia Persiapan Pemekaran</p>', 'perekam' => [(string) $this->perekam->id],
        ])->assertStatus(201);
        $this->r = Risalah::firstOrFail();
    }

    private function buat(string $nama, string $role = 'anggota'): Anggota
    {
        return Anggota::findOrFail(DB::table('anggotas')->insertGetId([
            'nama' => $nama, 'nip' => (string) random_int(1e5, 1e6), 'telepon' => '0', 'status' => 'aktif', 'role' => $role,
            'jk' => 'L', 'pangkat_golongan' => '-', 'jabatan' => '-', 'email' => uniqid() . '@t.id', 'password' => Hash::make('x'),
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function baris(array $d, ?Anggota $oleh = null)
    {
        return $this->actingAs($oleh ?? $this->perekam)->postJson("/urutan-pembicara/{$this->r->id}/baris", $d);
    }

    private function urutanNama(): array
    {
        return UrutanPembicara::firstOrFail()->baris()->pluck('nama')->all();
    }

    public function test_hanya_perekam_bertugas_atau_admin_yang_mencatat(): void
    {
        $this->baris(['kunci' => 'kAAAAAA1', 'nama' => 'X'], $this->lain)->assertForbidden();
        $this->actingAs($this->lain)->get("/urutan-pembicara/{$this->r->id}")->assertOk()->assertSee('Mode lihat')->assertSee('data-boleh="0"', false);
        $this->baris(['kunci' => 'kAAAAAA1', 'nama' => 'X'])->assertOk();
        $this->baris(['kunci' => 'kAAAAAA2', 'nama' => 'Y'], $this->admin)->assertOk();
        $this->actingAs($this->perekam)->get("/urutan-pembicara/{$this->r->id}")->assertOk()->assertSee('data-boleh="1"', false);
    }

    public function test_tambah_kirim_ulang_tidak_ganda_sisip_urutkan_hapus(): void
    {
        $this->baris(['kunci' => 'kSATU001', 'nama' => $this->ketua->nama, 'anggota_dpd_id' => $this->ketua->id, 'jam' => '09:15:02'])->assertOk()
            ->assertJsonPath('data.jam', '09:15');
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'SEKDA (PEMDA KAB HALMAHERA UTARA)', 'setelah' => 'kSATU001'])->assertOk();
        // kiriman ulang dengan kunci sama (mis. jaringan putus setelah server menyimpan) = tidak ganda
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'SEKDA (PEMDA KAB HALMAHERA UTARA)', 'setelah' => 'kSATU001'])->assertOk();
        $this->baris(['kunci' => 'kTIGA003', 'nama' => $this->sultan->nama, 'keterangan' => 'OFF MIC'])->assertOk();
        // sisipkan setelah baris pertama
        $this->baris(['kunci' => 'kSISIP04', 'nama' => 'INGGRID PAPARANG', 'setelah' => 'kSATU001'])->assertOk();
        $this->assertSame([$this->ketua->nama, 'INGGRID PAPARANG', 'SEKDA (PEMDA KAB HALMAHERA UTARA)', $this->sultan->nama], $this->urutanNama());

        // ubah nama (kunci sama) -> tetap di posisinya
        $this->baris(['kunci' => 'kSISIP04', 'nama' => 'INGGRID PAPARANG (WAKIL KETUA DPRD)'])->assertOk();
        $this->actingAs($this->perekam)->postJson("/urutan-pembicara/{$this->r->id}/urutkan", ['kunci' => ['kTIGA003', 'kSATU001', 'kSISIP04', 'kDUA0002']])->assertOk();
        $this->assertSame([$this->sultan->nama, $this->ketua->nama, 'INGGRID PAPARANG (WAKIL KETUA DPRD)', 'SEKDA (PEMDA KAB HALMAHERA UTARA)'], $this->urutanNama());

        $this->actingAs($this->perekam)->postJson("/urutan-pembicara/{$this->r->id}/baris/hapus", ['kunci' => 'kSATU001'])->assertOk();
        $this->actingAs($this->perekam)->postJson("/urutan-pembicara/{$this->r->id}/baris/hapus", ['kunci' => 'kSATU001'])->assertOk(); // hapus ulang aman
        $this->assertSame([1, 2, 3], UrutanPembicara::firstOrFail()->baris()->pluck('urut')->all());
        $this->assertSame('OFF MIC', UrutanPembicara::firstOrFail()->baris()->first()->keterangan);
        $this->baris(['kunci' => 'kKOSONG5', 'nama' => '  '])->assertStatus(422);
    }

    public function test_kepala_rapat_dan_saran_narasumber_hanya_hari_yang_sama(): void
    {
        $this->actingAs($this->perekam)->postJson("/urutan-pembicara/{$this->r->id}/kepala", [
            'sifat_rapat' => 'Terbuka', 'waktu_mulai' => '09:12', 'waktu_selesai' => '10:19', 'sekretaris_rapat' => 'Kabag Kom I',
            'pimpinan' => [(string) $this->ketua->id], 'kehadiran' => [(string) $this->ketua->id, (string) $this->sultan->id, 'nama:Tamu Kehormatan'],
        ])->assertOk();
        $u = UrutanPembicara::firstOrFail();
        $this->assertSame(['09:12:00', '10:19:00', 'Kabag Kom I'], [$u->waktu_mulai, $u->waktu_selesai, $u->sekretaris_rapat]);
        $this->assertSame([$this->ketua->nama, $this->sultan->nama, 'Tamu Kehormatan'], array_column($u->kehadiran, 'nama'));
        $this->assertNull($u->kehadiran[2]['id']);

        $this->baris(['kunci' => 'kNARA001', 'nama' => 'PANITIA CDOB KAB KAO RAYA'])->assertOk();
        // rapat lain pada hari yang sama melihat saran narasumber; hari lain tidak
        $sama = Risalah::create(['unit_kerja' => 'Komite II', 'tgl' => '2026-12-08', 'jam' => '13:00', 'tempat' => 'A', 'rapat' => 'RDP', 'agenda' => 'x', 'perekam_1' => '-', 'status' => 'Belum Terlaksana']);
        $beda = Risalah::create(['unit_kerja' => 'Komite II', 'tgl' => '2026-12-09', 'jam' => '13:00', 'tempat' => 'A', 'rapat' => 'RDP', 'agenda' => 'x', 'perekam_1' => '-', 'status' => 'Belum Terlaksana']);
        $this->actingAs($this->admin)->getJson("/urutan-pembicara/{$sama->id}/data")->assertJsonPath('narasumber', ['PANITIA CDOB KAB KAO RAYA']);
        $this->actingAs($this->admin)->getJson("/urutan-pembicara/{$beda->id}/data")->assertJsonPath('narasumber', []);
    }

    public function test_ekspor_docx_dan_pdf(): void
    {
        $this->actingAs($this->perekam)->postJson("/urutan-pembicara/{$this->r->id}/kepala", [
            'waktu_mulai' => '09:12', 'waktu_selesai' => '10:19', 'pimpinan' => [(string) $this->ketua->id], 'kehadiran' => [(string) $this->ketua->id],
        ])->assertOk();
        $this->baris(['kunci' => 'kSATU001', 'nama' => $this->ketua->nama])->assertOk();
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'PAUL FINSEN MAYOR & Co <test>', 'keterangan' => 'OFF MIC'])->assertOk();

        $res = $this->actingAs($this->lain)->get("/urutan-pembicara/{$this->r->id}/docx")->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($file) === true);
        $xml = $zip->getFromName('word/document.xml');
        $this->assertNotFalse($zip->getFromName('word/media/logo.jpg'));
        $zip->close();
        $this->assertNotFalse(simplexml_load_string($xml), 'document.xml valid');
        foreach (['LABEL URUTAN PEMBICARA', 'Audiensi Komite I', '2026/2027', 'Masa Sidang II', 'Selasa, 8 Desember 2026', '09.12 WIB', 'RAPAT SELESAI: 10.19 WIB',
            'Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N.', 'PAUL FINSEN MAYOR &amp; Co &lt;test&gt; (OFF MIC)', '( Adi Ferdian )'] as $t) {
            $this->assertStringContainsString($t, $xml, $t);
        }
        $this->assertStringContainsString('.docx', $res->headers->get('content-disposition'));

        // tanpa dompdf: halaman siap-cetak
        if (! class_exists(\Dompdf\Dompdf::class)) {
            $this->actingAs($this->lain)->get("/urutan-pembicara/{$this->r->id}/pdf")->assertOk()
                ->assertSee('LABEL URUTAN PEMBICARA')->assertSee('Simpan sebagai PDF', false)->assertSee('PAUL FINSEN MAYOR &amp; Co &lt;test&gt; (OFF MIC)', false);
        }
    }

    public function test_daftar_rapat_per_tanggal(): void
    {
        $this->baris(['kunci' => 'kSATU001', 'nama' => 'A'])->assertOk();
        $this->actingAs($this->perekam)->get('/urutan-pembicara?tgl=2026-12-08')->assertOk()
            ->assertSee('Audiensi')->assertSee('1 pembicara')->assertSee('Lanjutkan');
        $this->actingAs($this->lain)->get('/urutan-pembicara?tgl=2026-12-08')->assertOk()->assertSee('Lihat');
        $this->actingAs($this->lain)->get('/urutan-pembicara?tgl=2026-12-08&saya=1')->assertOk()->assertDontSee('Audiensi');
        $this->actingAs($this->lain)->get('/urutan-pembicara?tgl=2026-12-09')->assertOk()->assertSee('Tidak ada rapat pada tanggal ini.');
    }

    public function test_master_anggota_dpd_admin_dan_impor_excel(): void
    {
        $this->actingAs($this->lain)->get('/anggota-dpd')->assertOk()->assertSee('ANDI SOFYAN');
        $this->actingAs($this->lain)->postJson('/store-anggota-dpd', ['nama' => 'X'])->assertForbidden();
        $this->actingAs($this->admin)->postJson('/store-anggota-dpd', ['nama' => 'Drs. ISMETH ABDULLAH', 'provinsi' => 'Kepulauan Riau'])->assertStatus(201);
        $this->actingAs($this->admin)->postJson('/store-anggota-dpd', ['nama' => 'Drs. ISMETH ABDULLAH'])->assertStatus(422);

        $ss = new Spreadsheet();
        $ss->getActiveSheet()->fromArray([['No', 'Nama', 'Provinsi', 'Keterangan'], [1, 'DENTY EKA WIDI PRATIWI, S.E., M.H.', 'Jawa Tengah', 'Komite I'], [2, 'Drs. ISMETH ABDULLAH', 'Kepri', ''], [3, '', '', '']]);
        $f = tempnam(sys_get_temp_dir(), 'dpd') . '.xlsx';
        (new Xlsx($ss))->save($f);
        $this->actingAs($this->admin)->post('/anggota-dpd/impor', ['file' => new UploadedFile($f, 'dpd.xlsx', null, null, true)])->assertOk()
            ->assertJsonPath('data.dibuat', 1)->assertJsonPath('data.lewat', 1);
        $this->assertSame('Komite I', AnggotaDpd::where('nama', 'DENTY EKA WIDI PRATIWI, S.E., M.H.')->value('keterangan'));
        @unlink($f);
    }
}
