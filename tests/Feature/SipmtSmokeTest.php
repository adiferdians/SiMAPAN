<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\RuangRapat;
use App\Models\UnitKerja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Smoke/regression test seluruh alur SIPMT.
 * Berjalan di SQLite in-memory (lihat phpunit.xml) — TIDAK menyentuh database MySQL.
 */
class SipmtSmokeTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);

        $this->admin = $this->makeAnggota([
            'nama' => 'Admin Risalah', 'email' => 'admin@dpd.go.id', 'role' => 'admin',
            'password' => Hash::make('rahasia123'),
        ]);

        DB::table('unit_kerjas')->insert(['nama' => 'Komite I', 'deskripsi' => 'Komite', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ruang_rapats')->insert(['nama' => 'Ruang Sriwijaya', 'gedung' => 'B', 'lantai' => '2', 'created_at' => now(), 'updated_at' => now()]);
        MasaSidang::create(['nama' => 'MS I', 'start_date' => '2026-08-14', 'end_date' => '2026-10-10', 'tahun_sidang' => '2026/2027']);
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => null, 'tahun_sidang' => '2026/2027']);
    }

    private function makeAnggota(array $attr = []): Anggota
    {
        $id = DB::table('anggotas')->insertGetId(array_merge([
            'nama' => 'Pegawai ' . uniqid(), 'nip' => (string) random_int(100000, 999999),
            'telepon' => '0812', 'status' => 'aktif', 'role' => 'user', 'jk' => 'Laki-laki',
            'pangkat_golongan' => 'III/a', 'jabatan' => 'Pranata', 'email' => uniqid() . '@dpd.go.id',
            'password' => Hash::make('password'), 'created_at' => now(), 'updated_at' => now(),
        ], $attr));

        return Anggota::findOrFail($id);
    }

    private function makeRisalah(array $attr = []): Risalah
    {
        $id = DB::table('risalahs')->insertGetId(array_merge([
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '09:00', 'tempat' => 'Ruang Sriwijaya',
            'perekam_1' => 'Admin Risalah', 'rapat' => 'Rapat Pleno', 'agenda' => '<p>Agenda <b>A</b></p>',
            'status' => 'Belum Terlaksana', 'masa_sidang' => 'MS II', 'created_at' => now(), 'updated_at' => now(),
        ], $attr));

        return Risalah::findOrFail($id);
    }

    private function asAdmin()
    {
        return $this->actingAs($this->admin->fresh())->withSession([
            'id' => $this->admin->id, 'nama' => $this->admin->nama, 'role' => 'admin',
            'jabatan' => $this->admin->jabatan, 'nip' => $this->admin->nip,
        ]);
    }

    // ---------------- Auth ----------------

    public function test_halaman_login_dan_proteksi_auth(): void
    {
        $this->get('/')->assertOk();
        $this->get('/l051n')->assertOk();
        $this->get('/dashboard')->assertRedirect();
        $this->get('/risalah')->assertRedirect();
    }

    public function test_login_berhasil_dan_gagal_serta_logout(): void
    {
        $this->postJson('/auth', ['email' => 'admin@dpd.go.id', 'password' => 'salah'])
            ->assertStatus(401)->assertJson(['OUT_STAT' => false]);

        $this->postJson('/auth', ['email' => 'admin@dpd.go.id', 'password' => 'rahasia123'])
            ->assertOk()->assertJson(['OUT_STAT' => true, 'USER' => ['role' => 'admin']]);

        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout')->assertOk()->assertJson(['OUT_STAT' => true]);
        $this->assertGuest();
    }

    // ---------------- Halaman (GET) ----------------

    public function test_semua_halaman_bisa_dibuka(): void
    {
        $r = $this->makeRisalah();
        $other = $this->makeAnggota();
        $ruang = RuangRapat::first();
        $unit = UnitKerja::first();

        $urls = [
            '/dashboard', '/profil', '/anggota', '/createAnggota', "/viewAnggota/{$other->id}", "/editAnggota/{$other->id}",
            '/risalah', '/risalah?search=Pleno&status=Belum+Terlaksana', '/createRisalah',
            '/createRisalah?tgl_agenda=2026-11-21', "/viewRisalah/{$r->id}", "/editRisalah/{$r->id}", '/exportRisalah',
            '/allData', '/viewMasaSidang',
            '/ruang-rapat', '/create-ruang-rapat', "/edit-ruang-rapat/{$ruang->id}",
            '/unit-kerja', '/create-unit-kerja', "/edit-unit-kerja/{$unit->id}",
        ];

        foreach ($urls as $url) {
            $this->asAdmin()->get($url)->assertOk();
        }

        // Halaman detail/edit benar-benar menampilkan data record
        $this->asAdmin()->get("/viewRisalah/{$r->id}")->assertSee('Rapat Pleno');
        $this->asAdmin()->get("/editRisalah/{$r->id}")->assertSee('Rapat Pleno')->assertSee('Komite I')->assertSee('Ruang Sriwijaya');
        $this->asAdmin()->get("/viewAnggota/{$other->id}")->assertSee($other->nama);
        $this->asAdmin()->get("/editAnggota/{$other->id}")->assertSee($other->email);
        $this->asAdmin()->get("/edit-ruang-rapat/{$ruang->id}")->assertSee('Ruang Sriwijaya');
        $this->asAdmin()->get("/edit-unit-kerja/{$unit->id}")->assertSee('Komite I');
        $this->asAdmin()->get('/createRisalah?tgl_agenda=2026-11-21')->assertSee('2026-11-21');
        $this->asAdmin()->get('/risalah?search=Pleno')->assertSee('Rapat Pleno');
    }

    public function test_dashboard_menghitung_statistik_dengan_benar(): void
    {
        $sari = $this->makeAnggota();
        \App\Models\CutiAnggota::create(['anggota_id' => $sari->id, 'mulai' => now()->subDay()->toDateString(), 'selesai' => now()->addDay()->toDateString()]);
        $this->makeRisalah(['tgl' => now()->toDateString(), 'status' => 'Perekaman']);
        $this->makeRisalah(['status' => 'Risalah Sementara']);
        $this->makeRisalah(['tgl' => now()->subDays(5)->toDateString(), 'status' => 'Risalah Validasi']);
        $this->makeRisalah(['tgl' => now()->subDays(90)->toDateString(), 'status' => 'Risalah Validasi']);

        $this->asAdmin()->get('/dashboard')->assertOk()
            ->assertViewHas('cuti', 1)->assertViewHas('anggota', 2)
            ->assertViewHas('akanDatang', 1)->assertViewHas('dalamProses', 2)->assertViewHas('selesai', 1);
    }

    public function test_data_dengan_id_tidak_ada_mengembalikan_404(): void
    {
        foreach (['/viewRisalah/999', '/editRisalah/999', '/viewAnggota/999', '/editAnggota/999', '/edit-ruang-rapat/999', '/edit-unit-kerja/999'] as $url) {
            $this->asAdmin()->get($url)->assertNotFound();
        }
    }

    // ---------------- Risalah ----------------

    public function test_risalah_create_update_status_delete(): void
    {
        $payload = [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-25', 'jam' => '10:00', 'tempat' => 'Ruang Sriwijaya',
            'perekam_1' => 'Admin Risalah', 'rapat' => 'RDP', 'agenda' => 'Pembahasan RUU',
        ];

        $this->asAdmin()->postJson('/storeRisalah', [])->assertStatus(422)->assertJson(['success' => false]);
        $this->asAdmin()->postJson('/storeRisalah', $payload)->assertStatus(201)->assertJson(['success' => true]);

        $r = Risalah::firstOrFail();
        $this->assertSame('Masa Sidang II 2026/2027', $r->masa_sidang);
        $this->assertSame('Belum Terlaksana', $r->status);
        $createdAt = (string) $r->created_at;

        $this->travel(1)->hours();
        $this->asAdmin()->postJson("/storeRisalah/{$r->id}", array_merge($payload, ['tgl' => '2026-09-01', 'status' => 'Perekaman', 'rapat' => 'RDP Ubah']))
            ->assertStatus(201);
        $r->refresh();
        $this->assertSame('RDP Ubah', $r->rapat);
        $this->assertSame('Masa Sidang I 2026/2027', $r->masa_sidang);
        $this->assertSame($createdAt, (string) $r->created_at, 'created_at tidak boleh berubah saat update');
        $this->assertSame(1, Risalah::count());

        $this->asAdmin()->postJson("/risalah/changeStatus/{$r->id}", [])->assertStatus(422);
        $this->asAdmin()->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Transkripsi'])->assertStatus(201);
        $this->assertSame('Transkripsi', $r->fresh()->status);

        $this->asAdmin()->postJson("/deleteRisalah/{$r->id}")->assertOk()->assertJson(['success' => true]);
        $this->assertSame(0, Risalah::count());
    }

    public function test_risalah_di_luar_masa_sidang_menjadi_masa_reses(): void
    {
        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-10-20', 'jam' => '10:00', 'tempat' => 'R',
            'perekam_1' => 'A', 'rapat' => 'RDP', 'agenda' => 'x',
        ])->assertStatus(201);
        $this->assertSame('Masa Reses I 2026/2027', Risalah::first()->masa_sidang);
    }

    public function test_export_excel_risalah(): void
    {
        $this->makeRisalah();
        $this->makeRisalah(['tgl' => '2026-11-22', 'rapat' => 'RDP']);
        $res = $this->asAdmin()->post('/getExport', ['start' => '2026-11-01', 'end' => '2026-11-30'])
            ->assertOk()->assertDownload('risalah_2026-11-01_sampai_2026-11-30.xlsx');

        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame('LAPORAN RISALAH RAPAT', $sheet->getCell('A1')->getValue());
        $this->assertSame('No', $sheet->getCell('A4')->getValue());
        $this->assertSame(1, $sheet->getCell('A5')->getValue());
        $this->assertSame(2, $sheet->getCell('A6')->getValue());
        $this->assertStringContainsString('Agenda A', (string) $sheet->getCell('J5')->getValue());
        $this->assertSame('Perekam', $sheet->getCell('F4')->getValue());
        // tanggal & jam bertipe nilai Excel, bukan teks
        $this->assertTrue(\PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($sheet->getCell('C5')));
        $this->assertSame('hh:mm', $sheet->getStyle('D5')->getNumberFormat()->getFormatCode());

        $this->asAdmin()->postJson('/getExport', ['start' => '2026-11-30', 'end' => '2026-11-01'])->assertStatus(422);
    }

    public function test_kalender_agenda_dashboard(): void
    {
        $this->makeRisalah(['tgl' => '2026-11-20', 'status' => 'Belum Terlaksana']);
        $this->makeRisalah(['tgl' => '2026-11-21', 'status' => 'Transkripsi']);
        $this->makeRisalah(['tgl' => '2027-01-01']);

        $res = $this->asAdmin()->getJson('/dashboard/agenda?start=2026-11-01T00:00:00+07:00&end=2026-12-07T00:00:00+07:00')
            ->assertOk()->assertJsonCount(2)->json();

        $this->assertSame('#0d6efd', $res[0]['backgroundColor']);
        $this->assertSame('#ffc107', $res[1]['backgroundColor']);
        $this->assertStringStartsWith('2026-11-20T09:00:00', $res[0]['start']);
    }

    // ---------------- Jadwal / Masa Sidang ----------------

    public function test_data_jadwal_tahun_dan_masa_sidang(): void
    {
        $this->makeRisalah(['tgl' => '2026-09-01']);
        $this->makeRisalah(['tgl' => '2026-11-20']);
        $this->makeRisalah(['tgl' => '2025-05-05']);

        $this->asAdmin()->getJson('/getListTahun')->assertOk()->assertExactJson([2026, 2025]);
        $this->asAdmin()->getJson('/dataJadwal?tahun=2026')->assertOk()->assertJsonCount(2);
        $this->asAdmin()->getJson('/dataJadwal?masa_sidang_id=1')->assertOk()->assertJsonCount(1);
        $this->asAdmin()->getJson('/dataJadwal?masa_sidang_id=99')->assertOk()->assertJsonCount(0);
        $this->asAdmin()->getJson('/getMasaSidangList')->assertOk()
            ->assertJsonCount(2, 'data')->assertJson(['default_active_id' => 2]);
    }

    public function test_simpan_masa_sidang_valid_dan_tidak_valid(): void
    {
        $this->asAdmin()->postJson('/simpanMasaSidang', ['masa_sidang' => [
            ['id' => 1, 'tanggal_mulai' => '2026-08-14', 'tanggal_selesai' => '2026-08-01'],
        ]])->assertStatus(422);

        $this->asAdmin()->postJson('/simpanMasaSidang', ['masa_sidang' => [
            ['id' => 1, 'tanggal_mulai' => '2026-08-14', 'tanggal_selesai' => '2026-10-10'],
            ['id' => 2, 'tanggal_mulai' => '2026-10-01', 'tanggal_selesai' => null],
        ]])->assertStatus(422);

        $this->asAdmin()->postJson('/simpanMasaSidang', ['masa_sidang' => [
            ['id' => 1, 'tanggal_mulai' => '2026-08-14', 'tanggal_selesai' => '2026-10-10'],
            ['id' => 2, 'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-12-15'],
            ['id' => 3, 'tanggal_mulai' => null, 'tanggal_selesai' => null],
        ]])->assertOk();

        $this->assertSame('MS III', MasaSidang::find(3)->nama);
        $this->assertSame('2026/2027', MasaSidang::find(2)->tahun_sidang);
    }

    // ---------------- Anggota ----------------

    public function test_anggota_create_update_status_delete(): void
    {
        $payload = [
            'nama' => 'Budi', 'nip' => '199001012020121001', 'telepon' => '0812', 'status' => 'aktif',
            'role' => 'user', 'pangkat' => 'III/a', 'jk' => 'Laki-laki', 'jabatan' => 'Pranata', 'email' => 'budi@dpd.go.id',
        ];

        $this->asAdmin()->postJson('/storeAnggota', [])->assertStatus(422);
        $this->asAdmin()->postJson('/storeAnggota', $payload)->assertOk()->assertJson(['success' => true]);
        $this->asAdmin()->postJson('/storeAnggota', $payload)->assertStatus(422); // email duplikat

        $budi = Anggota::where('email', 'budi@dpd.go.id')->firstOrFail();
        $this->assertTrue(Hash::check('199001012020121001', $budi->password), 'password awal = NIP');
        $this->assertSame('III/a', $budi->pangkat_golongan);

        // login dengan password awal
        $this->postJson('/auth', ['email' => 'budi@dpd.go.id', 'password' => '199001012020121001'])->assertOk();
        $this->post('/logout');

        $this->asAdmin()->postJson("/storeAnggota/{$budi->id}", array_merge($payload, ['nama' => 'Budi S']))->assertOk();
        $this->assertSame('Budi S', $budi->fresh()->nama);
        $this->assertTrue(Hash::check('199001012020121001', $budi->fresh()->password), 'update tidak boleh mengubah password');

        $this->asAdmin()->postJson("/storeAnggota/{$budi->id}", array_merge($payload, ['status' => 'nonaktif']))->assertOk();
        $this->assertSame('nonaktif', $budi->fresh()->status);
        $this->asAdmin()->postJson("/storeAnggota/{$budi->id}", array_merge($payload, ['status' => 'cuti']))->assertStatus(422);

        $this->asAdmin()->postJson("/deleteAnggota/{$this->admin->id}")->assertStatus(422);
        $this->asAdmin()->postJson("/deleteAnggota/{$budi->id}")->assertOk();
        $this->assertNull(Anggota::find($budi->id));
    }

    public function test_upload_foto_profil(): void
    {
        Storage::fake('public');
        $payload = [
            'nama' => 'Admin Risalah', 'nip' => '1', 'telepon' => '0812', 'status' => 'aktif', 'role' => 'admin',
            'pangkat' => 'III/a', 'jk' => 'Laki-laki', 'jabatan' => 'Pranata', 'email' => 'admin@dpd.go.id',
        ];

        $this->asAdmin()->post("/storeAnggota/{$this->admin->id}", $payload + ['foto_profil' => UploadedFile::fake()->image('a.jpg')])->assertOk();
        $first = $this->admin->fresh()->foto_profil;
        $this->assertNotNull($first);
        Storage::disk('public')->assertExists('profile/' . $first);

        $this->travel(2)->seconds();
        $this->asAdmin()->post("/storeAnggota/{$this->admin->id}", $payload + ['foto_profil' => UploadedFile::fake()->image('b.png')])->assertOk();
        $second = $this->admin->fresh()->foto_profil;
        Storage::disk('public')->assertExists('profile/' . $second);
        Storage::disk('public')->assertMissing('profile/' . $first);

        $this->asAdmin()->get('/dashboard')->assertOk()->assertSee('storage/profile/' . $second, false);
    }

    public function test_factory_dan_seeder_bisa_dipakai(): void
    {
        \App\Models\UnitKerja::factory()->count(2)->create();
        \App\Models\RuangRapat::factory()->count(2)->create();
        Anggota::factory()->count(3)->create();
        Risalah::factory()->count(5)->create();
        $this->assertSame(5, Risalah::count());
    }

    public function test_ubah_password(): void
    {
        $this->asAdmin()->get('/ubahPassword')->assertRedirect('/profil#keamanan');
        $this->asAdmin()->get('/profil')->assertOk()->assertSee('id="keamanan"', false)->assertSee('Simpan Password');
        $this->asAdmin()->get('/dashboard')->assertDontSee('href="/ubahPassword"', false);
        $this->asAdmin()->postJson('/kirimPassword', ['passwordLama' => 'salah', 'passwordBaru' => 'baru1234', 'passwordKonfirmasi' => 'baru1234'])->assertStatus(422);
        $this->asAdmin()->postJson('/kirimPassword', ['passwordLama' => 'rahasia123', 'passwordBaru' => 'baru1234', 'passwordKonfirmasi' => 'beda1234'])->assertStatus(422);
        $this->asAdmin()->postJson('/kirimPassword', ['passwordLama' => 'rahasia123', 'passwordBaru' => 'baru1234', 'passwordKonfirmasi' => 'baru1234'])->assertStatus(201);
        $this->assertTrue(Hash::check('baru1234', $this->admin->fresh()->password));
    }

    // ---------------- Ruang Rapat & Unit Kerja ----------------

    public function test_ruang_rapat_crud(): void
    {
        $this->asAdmin()->postJson('/store-ruang-rapat', ['nama' => 'X'])->assertStatus(422);
        $this->asAdmin()->postJson('/store-ruang-rapat', ['nama' => 'Ruang Majapahit', 'gedung' => 'A', 'lantai' => '3'])->assertStatus(201);
        $ruang = RuangRapat::where('nama', 'Ruang Majapahit')->firstOrFail();

        $this->asAdmin()->postJson('/store-ruang-rapat', ['id' => $ruang->id, 'nama' => 'Ruang Majapahit 2', 'gedung' => 'A', 'lantai' => '3'])->assertStatus(201);
        $this->assertSame('Ruang Majapahit 2', $ruang->fresh()->nama);
        $this->assertSame(2, RuangRapat::count());

        $this->asAdmin()->postJson("/delete-ruang-rapat/{$ruang->id}")->assertOk();
        $this->assertSame(1, RuangRapat::count());
    }

    public function test_unit_kerja_crud(): void
    {
        $this->asAdmin()->postJson('/store-unit-kerja', ['nama' => 'X'])->assertStatus(422);
        $this->asAdmin()->postJson('/store-unit-kerja', ['nama' => 'Komite II', 'deskripsi' => 'd'])->assertStatus(201);
        $unit = UnitKerja::where('nama', 'Komite II')->firstOrFail();

        $this->asAdmin()->postJson('/store-unit-kerja', ['id' => $unit->id, 'nama' => 'Komite III', 'deskripsi' => 'd'])->assertStatus(201);
        $this->assertSame('Komite III', $unit->fresh()->nama);

        $this->asAdmin()->postJson("/delete-unit-kerja/{$unit->id}")->assertOk();
        $this->assertSame(1, UnitKerja::count());
    }

    // ---------------- Hak akses admin ----------------

    private function asAnggota(Anggota $a)
    {
        return $this->actingAs($a)->withSession([
            'id' => $a->id, 'nama' => $a->nama, 'role' => $a->role, 'jabatan' => $a->jabatan, 'nip' => $a->nip,
        ]);
    }

    public function test_anggota_biasa_ditolak_pada_aksi_khusus_admin(): void
    {
        $biasa = $this->makeAnggota();
        $lain = $this->makeAnggota();
        $risalah = $this->makeRisalah();
        $ruang = RuangRapat::firstOrFail();
        $unit = UnitKerja::firstOrFail();
        $msSebelum = MasaSidang::orderBy('id')->get(['nama', 'start_date', 'end_date'])->toArray();

        $ditolak = [
            ['POST', "/deleteAnggota/{$lain->id}", []],
            ['POST', "/deleteRisalah/{$risalah->id}", []],
            ['POST', '/simpanMasaSidang', ['masa_sidang' => [['id' => 1, 'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-02-01']]]],
            ['POST', '/store-ruang-rapat', ['nama' => 'Ruang Baru', 'gedung' => 'A', 'lantai' => '1']],
            ['POST', "/delete-ruang-rapat/{$ruang->id}", []],
            ['POST', '/store-unit-kerja', ['nama' => 'Komite Baru', 'deskripsi' => 'd']],
            ['POST', "/delete-unit-kerja/{$unit->id}", []],
            ['GET', '/create-ruang-rapat', []],
            ['GET', "/edit-ruang-rapat/{$ruang->id}", []],
            ['GET', '/create-unit-kerja', []],
            ['GET', "/edit-unit-kerja/{$unit->id}", []],
        ];
        foreach ($ditolak as [$metode, $url, $data]) {
            $this->asAnggota($biasa)->json($metode, $url, $data)
                ->assertStatus(403)->assertJson(['success' => false]);
        }
        // Halaman biasa (bukan AJAX) juga ditolak
        $this->asAnggota($biasa)->get('/create-ruang-rapat')->assertForbidden();

        // Tidak ada data yang berubah
        $this->assertNotNull(Anggota::find($lain->id));
        $this->assertNotNull(Risalah::find($risalah->id));
        $this->assertSame(1, RuangRapat::count());
        $this->assertSame(1, UnitKerja::count());
        $this->assertSame($msSebelum, MasaSidang::orderBy('id')->get(['nama', 'start_date', 'end_date'])->toArray());

        // Admin tetap bisa
        $this->asAdmin()->get('/create-ruang-rapat')->assertOk();
        $this->asAdmin()->postJson("/delete-unit-kerja/{$unit->id}")->assertOk();
        $this->asAdmin()->postJson("/deleteAnggota/{$lain->id}")->assertOk();
    }

    public function test_validasi_risalah_hanya_oleh_admin(): void
    {
        $biasa = $this->makeAnggota();
        $risalah = $this->makeRisalah(['status' => 'Perekaman']);

        // Status biasa tetap boleh diubah anggota
        $this->asAnggota($biasa)->postJson("/risalah/changeStatus/{$risalah->id}", ['status' => 'Belum Terlaksana'])->assertStatus(201);
        $this->assertSame('Belum Terlaksana', $risalah->fresh()->status);

        // Menaikkan ke Validasi ditolak
        $risalah->update(['status' => 'Risalah Sementara']);
        $this->asAnggota($biasa)->postJson("/risalah/changeStatus/{$risalah->id}", ['status' => 'Risalah Validasi'])
            ->assertStatus(403)->assertJson(['success' => false]);
        $this->assertSame('Risalah Sementara', $risalah->fresh()->status);

        // Membatalkan validasi juga ditolak
        $risalah->update(['status' => 'Risalah Validasi']);
        $this->asAnggota($biasa)->postJson("/risalah/changeStatus/{$risalah->id}", ['status' => 'Belum Terlaksana'])->assertStatus(403);
        $this->assertSame('Risalah Validasi', $risalah->fresh()->status);

        // Admin boleh
        $this->asAdmin()->postJson("/risalah/changeStatus/{$risalah->id}", ['status' => 'Belum Terlaksana'])->assertStatus(201);
        $this->assertSame('Belum Terlaksana', $risalah->fresh()->status);
    }
}
