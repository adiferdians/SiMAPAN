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

    private const DOK = 'dUJI00000001';

    private function baris(array $d, ?Anggota $oleh = null, string $dok = self::DOK)
    {
        return $this->actingAs($oleh ?? $this->perekam)->postJson("/urutan-pembicara/{$dok}/baris", $d);
    }

    private function urutanNama(string $dok = self::DOK): array
    {
        return UrutanPembicara::where('kunci', $dok)->firstOrFail()->baris()->pluck('nama')->all();
    }

    public function test_menu_membuka_dokumen_baru_kosong_dan_tersimpan_saat_pertama_diisi(): void
    {
        $html = $this->actingAs($this->lain)->get('/urutan-pembicara')->assertOk()->assertSee('Dokumen baru')->assertSee('data-boleh="1"', false)->getContent();
        $this->assertSame(0, UrutanPembicara::count(), 'membuka menu tidak membuat dokumen');
        $this->assertMatchesRegularExpression('/data-kunci="d[a-z0-9]{20}"/', $html);

        // rapat dadakan tanpa risalah: isi kepala sendiri
        $this->actingAs($this->lain)->postJson('/urutan-pembicara/' . self::DOK . '/kepala', [
            'nama_rapat' => 'Rapat Dadakan Pimpinan', 'tgl' => '2026-12-10', 'tempat' => 'Ruang Pimpinan', 'waktu_mulai' => '14.05',
        ])->assertOk();
        $u = UrutanPembicara::where('kunci', self::DOK)->firstOrFail();
        $this->assertSame([$this->lain->id, null, 'Rapat Dadakan Pimpinan', '14:05:00', 'Bani'], [$u->dibuat_oleh_id, $u->risalah_id, $u->nama_rapat, $u->waktu_mulai, $u->perekam]);
        $this->actingAs($this->lain)->get('/urutan-pembicara/' . self::DOK)->assertOk()->assertSee('Rapat Dadakan Pimpinan');
    }

    public function test_hak_ubah_pembuat_perekam_rapat_dan_admin(): void
    {
        $this->baris(['kunci' => 'kAAAAAA1', 'nama' => 'X'], $this->lain)->assertOk(); // Bani pembuat
        $this->baris(['kunci' => 'kAAAAAA2', 'nama' => 'Y'], $this->perekam)->assertForbidden(); // belum tertaut risalah
        $this->baris(['kunci' => 'kAAAAAA3', 'nama' => 'Z'], $this->admin)->assertOk();
        $this->actingAs($this->perekam)->get('/urutan-pembicara/' . self::DOK)->assertOk()->assertSee('Mode lihat')->assertSee('data-boleh="0"', false);

        // setelah ditautkan ke risalah, perekam rapat itu boleh mengubah
        $this->actingAs($this->lain)->postJson('/urutan-pembicara/' . self::DOK . '/ambil-risalah', ['risalah_id' => $this->r->id])->assertOk();
        $this->baris(['kunci' => 'kAAAAAA4', 'nama' => 'W'], $this->perekam)->assertOk();
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/hapus')->assertOk();
        $this->assertSame(0, UrutanPembicara::count());
    }

    public function test_ambil_dari_risalah_mengisi_kepala_dan_satu_rapat_satu_dokumen(): void
    {
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/kepala', [
            'sekretaris_rapat' => 'Kabag Kom I', 'pimpinan' => [(string) $this->ketua->id], 'kehadiran' => [(string) $this->ketua->id, 'nama:Tamu Kehormatan'],
        ])->assertOk();
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/ambil-risalah', ['risalah_id' => $this->r->id])->assertOk()
            ->assertJsonPath('kepala.nama_rapat', 'Audiensi Komite I')->assertJsonPath('kepala.tahun_sidang', '2026/2027')
            ->assertJsonPath('kepala.masa_persidangan', 'Masa Sidang II')->assertJsonPath('kepala.tgl', '2026-12-08')
            ->assertJsonPath('kepala.waktu_mulai', '09:00')->assertJsonPath('kepala.perekam.0.nama', 'Adi Ferdian')->assertJsonPath('kepala.perekam.0.id', $this->perekam->id)
            ->assertJsonPath('kepala.sekretaris_rapat', 'Kabag Kom I') // tidak ditimpa
            ->assertJsonPath('kepala.kehadiran.1.nama', 'Tamu Kehormatan')->assertJsonPath('kepala.kehadiran.1.peran', 'Narasumber');

        // pilihan rapat menandai dokumen yang sudah ada; dokumen lain tidak boleh menautkan rapat yang sama
        $this->actingAs($this->lain)->getJson('/urutan-pembicara/rapat?tgl=2026-12-08')->assertOk()
            ->assertJsonPath('0.rapat', 'Audiensi')->assertJsonPath('0.dokumen', self::DOK);
        $this->actingAs($this->lain)->getJson('/urutan-pembicara/rapat?q=audi&tgl=2026-01-01')->assertJsonPath('0.id', $this->r->id);
        $this->actingAs($this->lain)->postJson('/urutan-pembicara/dLAIN0000001/ambil-risalah', ['risalah_id' => $this->r->id])->assertStatus(409)
            ->assertJsonPath('dokumen', self::DOK);
    }

    public function test_tambah_kirim_ulang_tidak_ganda_sisip_urutkan_hapus(): void
    {
        $this->baris(['kunci' => 'kSATU001', 'nama' => $this->ketua->nama, 'anggota_dpd_id' => $this->ketua->id, 'jam' => '09:15:02'])->assertOk()
            ->assertJsonPath('data.jam', '09:15');
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'SEKDA (PEMDA KAB HALMAHERA UTARA)', 'setelah' => 'kSATU001'])->assertOk();
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'SEKDA (PEMDA KAB HALMAHERA UTARA)', 'setelah' => 'kSATU001'])->assertOk(); // kirim ulang
        $this->baris(['kunci' => 'kTIGA003', 'nama' => $this->sultan->nama, 'keterangan' => 'OFF MIC'])->assertOk();
        $this->baris(['kunci' => 'kSISIP04', 'nama' => 'INGGRID PAPARANG', 'setelah' => 'kSATU001'])->assertOk();
        $this->assertSame([$this->ketua->nama, 'INGGRID PAPARANG', 'SEKDA (PEMDA KAB HALMAHERA UTARA)', $this->sultan->nama], $this->urutanNama());

        $this->baris(['kunci' => 'kSISIP04', 'nama' => 'INGGRID PAPARANG (WAKIL KETUA DPRD)'])->assertOk();
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/urutkan', ['kunci' => ['kTIGA003', 'kSATU001', 'kSISIP04', 'kDUA0002']])->assertOk();
        $this->assertSame([$this->sultan->nama, $this->ketua->nama, 'INGGRID PAPARANG (WAKIL KETUA DPRD)', 'SEKDA (PEMDA KAB HALMAHERA UTARA)'], $this->urutanNama());

        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/baris/hapus', ['kunci' => 'kSATU001'])->assertOk();
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/baris/hapus', ['kunci' => 'kSATU001'])->assertOk();
        $this->assertSame([1, 2, 3], UrutanPembicara::firstOrFail()->baris()->pluck('urut')->all());
        $this->baris(['kunci' => 'kKOSONG5', 'nama' => '  '])->assertStatus(422);
    }

    public function test_saran_narasumber_hanya_tanggal_yang_sama(): void
    {
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/kepala', ['tgl' => '2026-12-08'])->assertOk();
        $this->baris(['kunci' => 'kNARA001', 'nama' => 'PANITIA CDOB KAB KAO RAYA'])->assertOk();
        $this->baris(['kunci' => 'kNARA002', 'nama' => $this->ketua->nama, 'anggota_dpd_id' => $this->ketua->id])->assertOk();
        $this->actingAs($this->lain)->getJson('/urutan-pembicara/narasumber?tgl=2026-12-08')->assertExactJson(['PANITIA CDOB KAB KAO RAYA']);
        $this->actingAs($this->lain)->getJson('/urutan-pembicara/narasumber?tgl=2026-12-09')->assertExactJson([]);
    }

    public function test_ekspor_docx_dan_pdf(): void
    {
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/ambil-risalah', ['risalah_id' => $this->r->id])->assertOk();
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/kepala', [
            'nama_rapat' => 'Audiensi Komite I', 'tahun_sidang' => '2026/2027', 'masa_persidangan' => 'Masa Sidang II', 'jenis_rapat' => 'Audiensi',
            'tgl' => '2026-12-08', 'tempat' => 'Ruang Rapat Kutai lt.3', 'perekam' => [['id' => $this->perekam->id, 'nama' => 'x']],
            'waktu_mulai' => '09:12', 'waktu_selesai' => '10:19', 'pimpinan' => [(string) $this->ketua->id], 'kehadiran' => [(string) $this->ketua->id],
        ])->assertOk();
        $this->baris(['kunci' => 'kSATU001', 'nama' => $this->ketua->nama, 'jam' => '10:15:22'])->assertOk();
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'PAUL FINSEN MAYOR & Co <test>', 'keterangan' => 'OFF MIC'])->assertOk();

        $res = $this->actingAs($this->lain)->get('/urutan-pembicara/' . self::DOK . '/docx')->assertOk();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()) === true);
        $xml = $zip->getFromName('word/document.xml');
        $this->assertNotFalse($zip->getFromName('word/media/logo.jpg'));
        $zip->close();
        $this->assertNotFalse(simplexml_load_string($xml), 'document.xml valid');
        foreach (['LABEL URUTAN PEMBICARA', 'Audiensi Komite I', '2026/2027', 'Masa Sidang II', 'Selasa, 8 Desember 2026', '09.12 WIB', 'RAPAT SELESAI: 10.19 WIB',
            'Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N.', 'PAUL FINSEN MAYOR &amp; Co &lt;test&gt; (OFF MIC)', '( Adi Ferdian )', '>WAKTU<', '>10.15<', '<w:noWrap/>'] as $t) {
            $this->assertStringContainsString($t, $xml, $t);
        }
        $this->assertStringContainsString('Audiensi Komite I.docx', $res->headers->get('content-disposition'));

        if (! class_exists(\Dompdf\Dompdf::class)) {
            $this->actingAs($this->lain)->get('/urutan-pembicara/' . self::DOK . '/pdf')->assertOk()
                ->assertSee('LABEL URUTAN PEMBICARA')->assertSee('Simpan sebagai PDF', false)->assertSee('PAUL FINSEN MAYOR &amp; Co &lt;test&gt; (OFF MIC)', false);
        }
        $this->actingAs($this->lain)->get('/urutan-pembicara/dTIDAKADA001/docx')->assertNotFound();
    }

    public function test_daftar_dokumen_sebelumnya(): void
    {
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/ambil-risalah', ['risalah_id' => $this->r->id])->assertOk();
        $this->baris(['kunci' => 'kSATU001', 'nama' => 'A'])->assertOk();
        $this->actingAs($this->lain)->get('/urutan-pembicara/dokumen')->assertOk()->assertSee('Audiensi Komite I')->assertSee('1 pembicara');
        $this->actingAs($this->lain)->get('/urutan-pembicara/dokumen?saya=1')->assertOk()->assertDontSee('Audiensi Komite I');
        $this->actingAs($this->perekam)->get('/urutan-pembicara/dokumen?saya=1')->assertOk()->assertSee('Audiensi Komite I');
        $this->actingAs($this->lain)->get('/urutan-pembicara/dokumen?tgl=2026-12-09')->assertOk()->assertDontSee('Audiensi Komite I');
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

    public function test_hapus_masuk_data_terhapus_dan_bisa_dipulihkan(): void
    {
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/ambil-risalah', ['risalah_id' => $this->r->id])->assertOk();
        $this->baris(['kunci' => 'kSATU001', 'nama' => 'A'])->assertOk();
        $this->actingAs($this->perekam)->get('/urutan-pembicara/dokumen')->assertSee('btn-outline-danger dk-hapus', false);
        $this->actingAs($this->lain)->get('/urutan-pembicara/dokumen')->assertDontSee('btn-outline-danger dk-hapus', false);
        $this->actingAs($this->lain)->postJson('/urutan-pembicara/' . self::DOK . '/hapus')->assertForbidden();

        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/hapus')->assertOk();
        $u = UrutanPembicara::onlyTrashed()->where('kunci', self::DOK)->firstOrFail();
        $this->assertSame('Adi Ferdian', $u->dihapus_oleh);
        $this->assertNull($u->risalah_id);
        $this->assertSame(1, $u->baris()->count()); // baris tetap ada untuk dipulihkan

        // alamat lama → daftar dengan pesan; tulis ke dokumen terhapus ditolak
        $this->actingAs($this->perekam)->get('/urutan-pembicara/' . self::DOK)->assertRedirect('/urutan-pembicara/dokumen');
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'B'])->assertStatus(410);
        $this->actingAs($this->admin)->get('/sampah')->assertOk()->assertSee('Urutan Pembicara')->assertSee('oleh Adi Ferdian');

        // rapat itu bisa dibuatkan dokumen lain selama yang lama di Data Terhapus
        $this->actingAs($this->admin)->postJson("/sampah/urutan-pembicara/{$u->id}/pulihkan")->assertOk();
        $u->refresh();
        $this->assertNull($u->deleted_at);
        $this->assertSame($this->r->id, $u->risalah_id);
        $this->assertNull($u->dihapus_oleh);
    }

    public function test_masa_sidang_otomatis_dan_peserta_lain_serta_banyak_perekam(): void
    {
        $this->actingAs($this->perekam)->getJson('/urutan-pembicara/masa?tgl=2026-12-08')->assertJson(['masa' => 'Masa Sidang II', 'tahun' => '2026/2027']);
        $this->actingAs($this->perekam)->getJson('/urutan-pembicara/masa?tgl=2027-01-05')->assertJson(['masa' => null, 'tahun' => null]); // reses

        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/kepala', [
            'nama_rapat' => 'RDP Gabungan', 'tgl' => '2026-12-08',
            'kehadiran' => [['id' => $this->ketua->id, 'nama' => 'x'], ['id' => null, 'nama' => 'Ir. Budi (DPR)', 'peran' => 'Anggota DPR RI'], ['id' => null, 'nama' => 'Sekda Prov X'], 'nama:Tamu Lama'],
            'perekam' => [['id' => $this->perekam->id, 'nama' => 'x'], ['id' => null, 'nama' => 'Perekam Tamu']],
        ])->assertOk();
        $u = UrutanPembicara::where('kunci', self::DOK)->first();
        $this->assertSame(['Anggota DPR RI', 'Narasumber', 'Narasumber'], collect($u->kehadiran)->pluck('peran')->filter()->values()->all());
        $this->assertSame('Adi Ferdian, Perekam Tamu', $u->perekam);

        $html = $this->actingAs($this->lain)->get('/urutan-pembicara/' . self::DOK . '/pdf')->getContent();
        if (! class_exists(\Dompdf\Dompdf::class)) {
            foreach (['Kehadiran Anggota', 'Anggota DPR RI', 'Ir. Budi (DPR)', 'Narasumber', 'Sekda Prov X', 'Tamu Lama', '( Adi Ferdian )', '( Perekam Tamu )', 'WAKTU'] as $t) {
                $this->assertStringContainsString($t, $html, $t);
            }
        }
        $xml = (function ($res) { $z = new \ZipArchive(); $z->open($res->baseResponse->getFile()->getPathname()); $x = $z->getFromName('word/document.xml'); $z->close(); return $x; })(
            $this->actingAs($this->lain)->get('/urutan-pembicara/' . self::DOK . '/docx'));
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('Anggota DPR RI', $xml);
        $this->assertStringContainsString('( Perekam Tamu )', $xml);

        // perekam tambahan (pegawai) ikut boleh mengubah
        $u->update(['perekam_list' => [['id' => $this->lain->id, 'nama' => 'Bani']]]);
        $this->baris(['kunci' => 'kSATU001', 'nama' => 'A'], $this->lain)->assertOk();
    }

    public function test_ketua_rapat_dan_keterangan_tetap_tercetak_per_giliran(): void
    {
        $this->baris(['kunci' => 'kSATU001', 'nama' => $this->ketua->nama, 'jam' => '10:00'])->assertOk();
        $this->baris(['kunci' => 'kDUA0002', 'nama' => 'Adi Ferdian', 'keterangan' => 'OFF MIC'])->assertOk();
        $this->baris(['kunci' => 'kTIGA003', 'nama' => 'adi  ferdian'])->assertOk();
        $this->baris(['kunci' => 'kEMPAT04', 'nama' => 'RAPAT : SETUJU'])->assertOk();
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/kepala', [
            'ketua_rapat' => ['id' => null, 'nama' => 'Adi Ferdian'],
            'keterangan_tetap' => [['id' => null, 'nama' => 'Adi Ferdian', 'keterangan' => 'DPR Dapil Jateng'], ['id' => $this->ketua->id, 'nama' => 'x', 'keterangan' => '']],
        ])->assertOk();
        $u = UrutanPembicara::where('kunci', self::DOK)->first();
        $this->assertCount(1, $u->keterangan_tetap); // keterangan kosong dibuang
        $this->actingAs($this->perekam)->getJson('/urutan-pembicara/' . self::DOK . '/data')
            ->assertJsonPath('kepala.ketua_rapat.nama', 'Adi Ferdian')->assertJsonPath('kepala.keterangan_tetap.0.keterangan', 'DPR Dapil Jateng');

        $teks = $u->baris->map(fn ($b) => $u->teksBaris($b))->all();
        $this->assertSame([
            $this->ketua->nama,
            'Adi Ferdian (Ketua Rapat) (DPR Dapil Jateng OFF MIC)',
            'adi ferdian (Ketua Rapat) (DPR Dapil Jateng)',
            'RAPAT : SETUJU',
        ], array_map(fn ($t) => preg_replace('/\s+/', ' ', $t), $teks));

        $xml = (function ($res) { $z = new \ZipArchive(); $z->open($res->baseResponse->getFile()->getPathname()); $x = $z->getFromName('word/document.xml'); $z->close(); return $x; })(
            $this->actingAs($this->lain)->get('/urutan-pembicara/' . self::DOK . '/docx'));
        $this->assertStringContainsString('Adi Ferdian (Ketua Rapat) (DPR Dapil Jateng OFF MIC)', $xml);

        // ketua dicabut → penanda hilang dari semua giliran
        $this->actingAs($this->perekam)->postJson('/urutan-pembicara/' . self::DOK . '/kepala', ['ketua_rapat' => null])->assertOk();
        $u->refresh();
        $this->assertNull($u->ketua_rapat);
        $this->assertSame('Adi Ferdian (DPR Dapil Jateng OFF MIC)', $u->teksBaris($u->baris[1]));
    }
}
