<?php

namespace Tests\Feature;

use App\Models\AlatKelengkapan;
use App\Models\Anggota;
use App\Models\AnggotaDpd;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\UnitKerja;
use App\Models\UrutanPembicara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AlatKelengkapanTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->admin = Anggota::findOrFail(DB::table('anggotas')->insertGetId([
            'nama' => 'Admin', 'nip' => '1', 'telepon' => '0', 'status' => 'aktif', 'role' => 'admin', 'jk' => 'L',
            'pangkat_golongan' => '-', 'jabatan' => '-', 'email' => 'a@t.id', 'password' => Hash::make('x'), 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function xlsx(array $baris): UploadedFile
    {
        $s = new Spreadsheet();
        $s->getActiveSheet()->fromArray($baris);
        $f = tempnam(sys_get_temp_dir(), 'alk') . '.xlsx';
        (new Xlsx($s))->save($f);

        return new UploadedFile($f, 'alkel.xlsx', null, null, true);
    }

    private const JUDUL = ['No', 'Tahun Sidang', 'No Anggota', 'Nama', 'Provinsi', 'Alat Kelengkapan', 'Jabatan'];

    private function impor(array $baris)
    {
        return $this->actingAs($this->admin)->post('/anggota-dpd/impor', ['file' => $this->xlsx($baris)], ['Accept' => 'application/json']);
    }

    public function test_master_alkel_terisi_dan_unit_kerja_terhubung_dari_nama(): void
    {
        $this->assertSame(12, AlatKelengkapan::count());
        $this->assertSame('PPUU', AlatKelengkapan::untukNamaUnit('Panitia Perancang Undang-Undang (PPUU)')->singkatan);
        $this->assertSame('Panitia Musyawarah', AlatKelengkapan::untukNamaUnit('Panmus')->nama);
        $this->assertSame('Komite I', AlatKelengkapan::untukNamaUnit('Komite I')->nama);
        $this->assertNull(AlatKelengkapan::untukNamaUnit('Biro PHM/Komite III'));
        $this->assertSame('2026/2027', AlatKelengkapan::normalTahun('2026-2027'));
        $this->assertSame('B-27', AnggotaDpd::normalNo('b 027'));
    }

    public function test_impor_keanggotaan_satu_anggota_banyak_alkel_dan_impor_ulang_mengganti(): void
    {
        AnggotaDpd::create(['nama' => 'Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N.']); // data lama tanpa nomor → dicocokkan lewat nama
        $this->impor([
            ['KOMPOSISI KEANGGOTAAN'],
            self::JUDUL,
            [1, '2026-2027', 'B-91', 'Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N.', 'KALIMANTAN TIMUR', 'Komite I', 'Ketua'],
            [2, '2026-2027', 'B-1', 'H. SUDIRMAN HAJI UMA, S.Sos., M.Sos.', 'ACEH', 'Komite I', ''],
            [3, '2026-2027', 'B-1', 'H. SUDIRMAN HAJI UMA, S.Sos., M.Sos.', 'ACEH', 'PURT', 'wakil ketua ii'],
            [4, '2026-2027', 'B-105', 'A. ABD. WARIS HALID, S.S., M.M.', 'SULAWESI SELATAN', 'BK', 'Wakil Ketua II'],
            [5, '2026-2027', 'B-105', 'A. ABD. WARIS HALID, S.S., M.M.', 'SULAWESI SELATAN', 'Badan Kerja Sama Parlemen', 'Anggota'],
            [6, '2026-2027', 'B-105', 'A. ABD. WARIS HALID, S.S., M.M.', 'SULAWESI SELATAN', 'Panmus', 'Anggota'],
        ])->assertOk()->assertJsonPath('data.dibuat', 2)->assertJsonPath('data.diperbarui', 1)->assertJsonPath('data.susunan', 6);

        $this->assertSame(3, AnggotaDpd::count());
        $andi = AnggotaDpd::where('no_anggota', 'B-91')->firstOrFail();
        $this->assertSame('KALIMANTAN TIMUR', $andi->provinsi);
        $waris = AnggotaDpd::where('no_anggota', 'B-105')->firstOrFail();
        $this->assertSame(3, $waris->alkel()->count());
        $this->assertSame('Wakil Ketua II', AnggotaDpd::where('no_anggota', 'B-1')->first()->alkel()->where('singkatan', 'PURT')->first()->pivot->jabatan);
        $this->assertSame('2026/2027', DB::table('anggota_alkel')->value('tahun_sidang'));

        // impor ulang Komite I saja: susunan Komite I diganti, alkel lain tetap
        $this->impor([self::JUDUL, [1, '2026-2027', 'B-1', 'H. SUDIRMAN HAJI UMA, S.Sos., M.Sos.', 'ACEH', 'Komite I', 'Ketua']])->assertOk();
        $k1 = AlatKelengkapan::where('nama', 'Komite I')->first();
        $this->assertSame([['nama' => 'H. SUDIRMAN HAJI UMA, S.Sos., M.Sos.', 'jabatan' => 'Ketua']],
            collect($k1->susunan('2026/2027')['anggota'])->map(fn ($a) => ['nama' => $a['nama'], 'jabatan' => $a['jabatan']])->all());
        $this->assertSame(3, $waris->alkel()->count());

        // tahun sidang lain tidak menyentuh 2026/2027
        $this->impor([self::JUDUL, [1, '2027/2028', 'B-91', 'Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N.', '', 'Komite I', 'Ketua']])->assertOk();
        $this->assertSame('H. SUDIRMAN HAJI UMA, S.Sos., M.Sos.', $k1->susunan('2026/2027')['anggota'][0]['nama']);
        $this->assertSame('Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N.', $k1->susunan('2027-2028')['anggota'][0]['nama']);
        $this->assertSame('2027/2028', $k1->susunan('2030/2031')['tahun_sidang']); // tidak ada → terbaru

        $this->actingAs($this->admin)->get('/anggota-dpd?alkel=' . $k1->id . '&ts=2026/2027')->assertOk()
            ->assertSee('H. SUDIRMAN HAJI UMA')->assertDontSee('A. ABD. WARIS HALID');
        $this->actingAs($this->admin)->get('/anggota-dpd')->assertOk()->assertSee('B-105')->assertSee('BKSP');
    }

    public function test_impor_dengan_baris_salah_tidak_menyimpan_apa_pun(): void
    {
        $this->impor([
            self::JUDUL,
            [1, '2026-2027', 'B-1', 'H. SUDIRMAN', 'ACEH', 'Komite I', 'Anggota'],
            [2, '2026-2027', 'B-2', 'Tgk. AHMADA', 'ACEH', 'Komite IX', 'Anggota'],
            [3, '2026', 'B-3', 'DARWATI', 'ACEH', 'BK', 'Bendahara'],
        ])->assertStatus(422)->assertJsonFragment(['success' => false]);
        $this->assertSame(0, AnggotaDpd::count());
        $this->assertSame(0, DB::table('anggota_alkel')->count());
    }

    public function test_form_simpan_no_anggota_dan_alkel(): void
    {
        $k1 = AlatKelengkapan::where('nama', 'Komite I')->first();
        $bk = AlatKelengkapan::where('singkatan', 'BK')->first();
        $this->actingAs($this->admin)->postJson('/store-anggota-dpd', [
            'no_anggota' => 'b27', 'nama' => 'Dr. (H.C.) SULTAN B. NAJAMUDIN', 'tahun_sidang' => '2026/2027',
            'alkel' => [['id' => $k1->id, 'jabatan' => 'Anggota'], ['id' => $bk->id, 'jabatan' => 'Ketua']],
        ])->assertStatus(201);
        $a = AnggotaDpd::where('no_anggota', 'B-27')->firstOrFail();
        $this->assertSame(['Komite I' => 'Anggota', 'Badan Kehormatan' => 'Ketua'], $a->alkel->mapWithKeys(fn ($x) => [$x->nama => $x->pivot->jabatan])->all());

        $this->actingAs($this->admin)->postJson('/store-anggota-dpd', ['id' => $a->id, 'no_anggota' => 'B-27', 'nama' => $a->nama, 'tahun_sidang' => '2026/2027', 'alkel' => []])->assertStatus(201);
        $this->assertSame(0, $a->alkel()->count());
        $this->actingAs($this->admin)->postJson('/store-anggota-dpd', ['no_anggota' => 'B-27', 'nama' => 'Orang Lain'])->assertStatus(422);
        $this->actingAs($this->admin)->get('/edit-anggota-dpd/' . $a->id)->assertOk()->assertSee('TS 2026/2027', false);
    }

    public function test_unit_kerja_bisa_dihubungkan_manual(): void
    {
        $bap = AlatKelengkapan::where('singkatan', 'BAP')->first();
        $this->actingAs($this->admin)->postJson('/store-unit-kerja', ['nama' => 'Akuntabilitas', 'deskripsi' => 'x', 'alat_kelengkapan_id' => $bap->id])->assertStatus(201);
        $this->assertSame($bap->id, UnitKerja::where('nama', 'Akuntabilitas')->value('alat_kelengkapan_id'));
        $this->actingAs($this->admin)->get('/unit-kerja')->assertOk()->assertSee('BAP');
    }

    public function test_urutan_pembicara_menyarankan_anggota_alkel_dan_mengisi_pimpinan(): void
    {
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => '2026-12-20', 'tahun_sidang' => '2026/2027']);
        $this->impor([
            self::JUDUL,
            [1, '2026-2027', 'B-91', 'ANDI SOFYAN', 'KALTIM', 'Komite I', 'Ketua'],
            [2, '2026-2027', 'B-129', 'CAREL SUEBU', 'PAPUA', 'Komite I', 'Wakil Ketua I'],
            [3, '2026-2027', 'B-1', 'SUDIRMAN', 'ACEH', 'Komite I', 'Anggota'],
            [4, '2026-2027', 'B-8', 'BADIKENITA', 'SUMUT', 'Komite II', 'Ketua'],
        ])->assertOk();
        $this->actingAs($this->admin)->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-12-08', 'jam' => '09:00', 'tempat' => 'Ruang Kutai',
            'rapat' => 'RDP', 'agenda' => '<p>x</p>',
        ])->assertStatus(201);
        $r = Risalah::firstOrFail();

        $this->actingAs($this->admin)->postJson('/urutan-pembicara/dALK00000001/ambil-risalah', ['risalah_id' => $r->id])->assertOk()
            ->assertJsonPath('alkel.nama', 'Komite I')->assertJsonPath('alkel.tahun_sidang', '2026/2027')
            ->assertJsonCount(3, 'alkel.anggota')->assertJsonPath('alkel.anggota.0.jabatan', 'Ketua')
            ->assertJsonPath('kepala.pimpinan.0.nama', 'ANDI SOFYAN')->assertJsonPath('kepala.pimpinan.1.nama', 'CAREL SUEBU')
            ->assertJsonCount(2, 'kepala.kehadiran');

        // pimpinan yang sudah diisi tidak ditimpa saat ambil ulang
        $u = UrutanPembicara::where('kunci', 'dALK00000001')->first();
        $u->update(['pimpinan' => [['id' => null, 'nama' => 'Pimpinan Lain']]]);
        $this->actingAs($this->admin)->postJson('/urutan-pembicara/dALK00000001/ambil-risalah', ['risalah_id' => $r->id])->assertOk()
            ->assertJsonCount(1, 'kepala.pimpinan')->assertJsonPath('kepala.pimpinan.0.nama', 'Pimpinan Lain');
    }

    public function test_detail_ringkas_anggota_dpd_unit_kerja_ruang_rapat(): void
    {
        $a = AnggotaDpd::create(['no_anggota' => 'B-7', 'nama' => 'Dr. Uji Detail', 'provinsi' => 'ACEH']);
        $a->alkel()->attach(AlatKelengkapan::where('singkatan', 'BK')->value('id'), ['tahun_sidang' => '2026/2027', 'jabatan' => 'Ketua']);
        $this->actingAs($this->admin)->get('/view-anggota-dpd/' . $a->id)->assertOk()->assertSee('Dr. Uji Detail')->assertSee('B-7 · ACEH')->assertSee('Badan Kehormatan (BK)')->assertSee('Ketua')->assertSee('0 kali');
        $u = UnitKerja::create(['nama' => 'Komite I', 'deskripsi' => 'Komite pertama', 'alat_kelengkapan_id' => AlatKelengkapan::where('nama', 'Komite I')->value('id')]);
        $this->actingAs($this->admin)->get('/view-unit-kerja/' . $u->id)->assertOk()->assertSee('Komite pertama')->assertSee('0 rapat');
        $r = \App\Models\RuangRapat::create(['nama' => 'Kutai', 'gedung' => 'B', 'lantai' => '3']);
        $this->actingAs($this->admin)->get('/view-ruang-rapat/' . $r->id)->assertOk()->assertSee('Gedung B · Lantai 3')->assertSee('Belum ada jadwal mendatang.');
        $this->actingAs($this->admin)->get('/anggota-dpd')->assertSee('data-detail="/view-anggota-dpd/' . $a->id . '"', false)->assertDontSee('mdi-book-open-variant', false);
        $this->actingAs($this->admin)->get('/view-ruang-rapat/99999')->assertNotFound();
    }
}
