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
 * Test fitur: soft delete, bentrok jadwal, riwayat status, lampiran, beban kerja, pengingat, filter/sort, cuti.
 * Berjalan di SQLite in-memory (lihat phpunit.xml) — TIDAK menyentuh database MySQL.
 */
class FiturBaruTest extends TestCase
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


    private function asUser(Anggota $a)
    {
        return $this->actingAs($a)->withSession(['id' => $a->id, 'nama' => $a->nama, 'role' => $a->role]);
    }

    private function payload(array $attr = []): array
    {
        return array_merge([
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '10:00', 'tempat' => 'Ruang Sriwijaya',
            'perekam_1' => 'Admin Risalah', 'rapat' => 'Rapat Kerja', 'agenda' => '<p>x</p>',
        ], $attr);
    }

    // ---------- 12. Soft delete ----------
    public function test_soft_delete_pulihkan_dan_hapus_permanen(): void
    {
        $r = $this->makeRisalah();
        $this->asAdmin()->post('/deleteRisalah/' . $r->id)->assertOk();
        $this->assertSoftDeleted('risalahs', ['id' => $r->id]);
        $this->asAdmin()->get('/risalah')->assertDontSee('Rapat Pleno');
        $this->asAdmin()->get('/sampah')->assertOk()->assertSee('Rapat Pleno');

        $this->asAdmin()->post("/sampah/risalah/{$r->id}/pulihkan")->assertOk();
        $this->assertNotSoftDeleted('risalahs', ['id' => $r->id]);

        $r->delete();
        $this->asAdmin()->post("/sampah/risalah/{$r->id}/hapus-permanen")->assertOk();
        $this->assertDatabaseMissing('risalahs', ['id' => $r->id]);

        $this->asAdmin()->post('/sampah/tidak-ada/1/pulihkan')->assertNotFound();
    }

    public function test_data_terhapus_hanya_admin(): void
    {
        $u = $this->makeAnggota();
        $a = $this->makeAnggota(['nama' => 'Hapus Saya']);
        $a->delete();
        $this->asUser($u)->get('/sampah')->assertForbidden();
        $this->asUser($u)->post("/sampah/anggota/{$a->id}/pulihkan")->assertForbidden();
        $this->asUser($u)->post("/sampah/anggota/{$a->id}/hapus-permanen")->assertForbidden();
        $this->asAdmin()->post("/sampah/anggota/{$a->id}/pulihkan")->assertOk();
    }

    // ---------- 13. Bentrok jadwal ----------
    public function test_bentrok_ruang_dan_perekam_bisa_dikonfirmasi(): void
    {
        $this->makeRisalah(['jam' => '09:00']);
        $res = $this->asAdmin()->postJson('/storeRisalah', $this->payload());
        $res->assertStatus(409)->assertJson(['bentrok' => true]);
        $this->assertCount(2, $res->json('details')); // ruang + perekam

        $this->asAdmin()->postJson('/storeRisalah', $this->payload(['abaikan_bentrok' => 1]))->assertCreated();
        $this->assertSame(2, Risalah::count());

        // jarak >= 2 jam atau tanggal lain: tidak bentrok
        $this->asAdmin()->postJson('/storeRisalah', $this->payload(['jam' => '13:00']))->assertCreated();
        $this->asAdmin()->postJson('/storeRisalah', $this->payload(['tgl' => '2026-11-21']))->assertCreated();
    }

    public function test_edit_tidak_bentrok_dengan_dirinya_sendiri(): void
    {
        $r = $this->makeRisalah(['jam' => '10:00']);
        $this->asAdmin()->postJson('/storeRisalah/' . $r->id, $this->payload(['rapat' => 'Ubah']))->assertSuccessful();
        $this->assertSame('Ubah', $r->fresh()->rapat);
    }

    // ---------- 14. Riwayat status ----------
    public function test_riwayat_status_tercatat(): void
    {
        $this->asAdmin()->postJson('/storeRisalah', $this->payload())->assertCreated();
        $r = Risalah::first();
        $this->asAdmin()->post('/risalah/changeStatus/' . $r->id, ['status' => 'Perekaman'])->assertSuccessful();

        $logs = $r->statusLogs()->reorder("id")->get();
        $this->assertCount(2, $logs);
        $this->assertNull($logs[0]->status_lama);
        $this->assertSame('Perekaman', $logs[1]->status_baru);
        $this->assertSame('Admin Risalah', $logs[1]->nama_pengubah);

        $this->asAdmin()->get('/viewRisalah/' . $r->id)->assertOk()->assertSee('Riwayat status')->assertSee('Perekaman');
    }

    // ---------- 15. Lampiran hasil risalah ----------
    public function test_lampiran_pdf_docx_diterima_lainnya_ditolak(): void
    {
        Storage::fake('local');
        $r = $this->makeRisalah();

        $pdfPath = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($pdfPath, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $pdf = new UploadedFile($pdfPath, 'hasil.pdf', null, null, true);
        $res = $this->asAdmin()->post("/risalah/{$r->id}/lampiran", ['file' => $pdf]);
        $res->assertCreated()->assertJsonPath('data.ekstensi', 'pdf');

        $zip = new \ZipArchive();
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        $zip->addFromString('word/document.xml', '<w:document/>');
        $zip->close();
        $docx = new UploadedFile($path, 'hasil.docx', null, null, true);
        $this->asAdmin()->post("/risalah/{$r->id}/lampiran", ['file' => $docx])->assertCreated()->assertJsonPath('data.ekstensi', 'docx');

        foreach (['catatan.txt' => 'halo', 'gambar.jpg' => 'xx', 'lama.doc' => 'xx'] as $nama => $isi) {
            $this->asAdmin()->post("/risalah/{$r->id}/lampiran", ['file' => UploadedFile::fake()->createWithContent($nama, $isi)])->assertStatus(422);
        }
        // ekstensi dipalsukan (isi teks, nama .pdf) -> ditolak karena MIME dibaca dari isi file
        $palsu = tempnam(sys_get_temp_dir(), 'pls');
        file_put_contents($palsu, 'ini hanya teks biasa, bukan pdf');
        $this->asAdmin()->post("/risalah/{$r->id}/lampiran", ['file' => new UploadedFile($palsu, 'palsu.pdf', null, null, true)])->assertStatus(422);

        $this->assertSame(2, $r->lampirans()->count());
        $l = $r->lampirans()->first();
        Storage::disk('local')->assertExists($l->path);

        $this->asAdmin()->get("/risalah/lampiran/{$l->id}/unduh")->assertOk()->assertDownload($l->nama_asli);
        $this->asAdmin()->get('/risalah')->assertSee('badge-lampiran', false);
    }

    public function test_hapus_lampiran_hanya_pengunggah_atau_admin_dan_hapus_permanen_membersihkan_file(): void
    {
        Storage::fake('local');
        $r = $this->makeRisalah();
        $u1 = $this->makeAnggota();
        $u2 = $this->makeAnggota();
        $pdf = fn () => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%%EOF");

        $id = $this->asUser($u1)->post("/risalah/{$r->id}/lampiran", ['file' => $pdf()])->json('data.id');
        $this->asUser($u2)->post("/risalah/lampiran/{$id}/hapus")->assertForbidden();
        $this->asUser($u1)->post("/risalah/lampiran/{$id}/hapus")->assertOk();

        $this->asUser($u2)->post("/risalah/{$r->id}/lampiran", ['file' => $pdf()])->assertCreated();
        $path = $r->lampirans()->first()->path;
        $r->delete();
        Storage::disk('local')->assertExists($path); // soft delete: file tetap
        $r->forceDelete();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('risalah_lampirans', 0);
    }

    // ---------- 16. Beban kerja ----------
    public function test_beban_kerja_per_masa_sidang(): void
    {
        $this->makeRisalah(['tgl' => '2026-11-05', 'perekam_1' => 'Budi', 'perekam_2' => 'Sari', 'transkrip' => 'Budi', 'editor' => 'Sari']);
        $this->makeRisalah(['tgl' => '2026-11-06', 'perekam_1' => 'Budi']);
        $this->makeRisalah(['tgl' => '2026-09-01', 'perekam_1' => 'Lama']); // MS I

        $ms2 = MasaSidang::where('nama', 'MS II')->first();
        $res = $this->asAdmin()->getJson('/dashboard/beban-kerja?masa_sidang_id=' . $ms2->id)->assertOk();
        $this->assertSame(3, $res->json('maks'));
        $this->assertSame(['nama' => 'Budi', 'perekam' => 2, 'transkrip' => 1, 'editor' => 0, 'total' => 3, 'menit_transkrip' => 0], $res->json('data.0'));
        $this->assertNotContains('Lama', array_column($res->json('data'), 'nama'));

        $this->asAdmin()->get('/dashboard')->assertOk()->assertSee('Kinerja Pegawai');
    }

    public function test_opsi_masa_sidang_hanya_yang_masih_ada_risalah_belum_validasi(): void
    {
        // MS I: semua sudah validasi -> tidak muncul; MS II: masih ada proses -> muncul
        $this->makeRisalah(['tgl' => '2026-09-01', 'status' => 'Risalah Validasi', 'masa_sidang' => 'MS I']);
        $this->makeRisalah(['tgl' => '2026-09-02', 'status' => 'Risalah Validasi', 'masa_sidang' => 'MS I']);
        $this->makeRisalah(['tgl' => '2026-11-05', 'status' => 'Transkripsi']);
        // risalah terhapus tidak dihitung
        $this->makeRisalah(['tgl' => '2026-09-03', 'status' => 'Perekaman', 'masa_sidang' => 'MS I'])->delete();

        $this->assertSame('Masa Sidang I 2026/2027', MasaSidang::where('nama', 'MS I')->first()->label);

        $res = $this->asAdmin()->getJson('/dashboard/beban-kerja')->assertOk();
        $this->assertSame(['Masa Sidang II 2026/2027'], array_column($res->json('opsi'), 'label'));
        $this->assertSame('Masa Sidang II 2026/2027', $res->json('masa_sidang'));
        $this->assertSame(1, $res->json('data.0.total'));

        // Semua tervalidasi -> tidak ada opsi, data kosong
        Risalah::query()->update(['status' => 'Risalah Validasi']);
        $res = $this->asAdmin()->getJson('/dashboard/beban-kerja')->assertOk();
        $this->assertSame([], $res->json('opsi'));
        $this->assertNull($res->json('masa_sidang'));
        $this->assertSame([], $res->json('data'));

        // Widget ada di setiap halaman
        $this->asAdmin()->get('/risalah')->assertSee('id="bkWidget"', false);
    }

    // ---------- 17. Pengingat H-1 ----------
    public function test_pengingat_h1_terkirim_sekali(): void
    {
        $budi = $this->makeAnggota(['nama' => 'Budi', 'email' => 'budi@dpd.go.id']);
        $r = $this->makeRisalah(['tgl' => '2026-12-02', 'perekam_1' => 'Budi', 'transkrip' => 'Budi', 'editor' => 'Tidak Terdaftar']);

        $this->artisan('risalah:kirim-pengingat', ['--tanggal' => '2026-12-02'])->assertSuccessful();
        $this->artisan('risalah:kirim-pengingat', ['--tanggal' => '2026-12-02'])->assertSuccessful();
        $this->assertSame(1, $budi->notifications()->count());
        $this->assertStringContainsString('Rapat Pleno', $budi->notifications()->first()->data['judul']);

        $res = $this->asUser($budi)->getJson('/notifikasi')->assertOk();
        $this->assertSame(1, $res->json('belum_dibaca'));
        $this->assertStringContainsString('dari=2026-12-02', $res->json('data.0.url'));
        $this->asUser($budi)->post('/notifikasi/baca')->assertOk();
        $this->assertSame(0, $budi->unreadNotifications()->count());
    }

    public function test_pengingat_tetap_tersimpan_walau_mail_server_gagal(): void
    {
        config(['services.pengingat.email' => true, 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mail.tidak-ada.invalid', 'mail.mailers.smtp.port' => 1025]);
        $budi = $this->makeAnggota(['nama' => 'Budi', 'email' => 'budi@dpd.go.id']);
        $sari = $this->makeAnggota(['nama' => 'Sari', 'email' => 'sari@dpd.go.id']);
        $this->makeRisalah(['tgl' => '2026-12-02', 'perekam_1' => 'Budi', 'editor' => 'Sari']);

        $this->artisan('risalah:kirim-pengingat', ['--tanggal' => '2026-12-02'])->assertSuccessful();
        $this->assertSame(1, $budi->notifications()->count());
        $this->assertSame(1, $sari->notifications()->count());
    }

    // ---------- 18. Filter & sort ----------
    public function test_filter_lanjutan_dan_urutan(): void
    {
        DB::table('unit_kerjas')->insert(['nama' => 'Komite II', 'deskripsi' => 'K', 'created_at' => now(), 'updated_at' => now()]);
        $this->makeRisalah(['rapat' => 'Rapat Alpha', 'tgl' => '2026-11-02', 'unit_kerja' => 'Komite I']);
        $this->makeRisalah(['rapat' => 'Rapat Beta', 'tgl' => '2026-11-10', 'unit_kerja' => 'Komite II']);
        $this->makeRisalah(['rapat' => 'Rapat Gamma', 'tgl' => '2026-09-10', 'unit_kerja' => 'Komite II', 'masa_sidang' => 'MS I']);

        $this->asAdmin()->get('/risalah?unit_kerja=Komite+II')->assertSee('Rapat Beta')->assertDontSee('Rapat Alpha');
        $this->asAdmin()->get('/risalah?dari=2026-11-05&sampai=2026-11-30')->assertSee('Rapat Beta')->assertDontSee('Rapat Alpha')->assertDontSee('Rapat Gamma');
        $ms1 = MasaSidang::where('nama', 'MS I')->first();
        $this->asAdmin()->get('/risalah?masa_sidang_id=' . $ms1->id)->assertSee('Rapat Gamma')->assertDontSee('Rapat Beta');

        $this->asAdmin()->get('/risalah?sort=tgl&dir=asc')->assertSeeInOrder(['Rapat Gamma', 'Rapat Alpha', 'Rapat Beta']);
        $this->asAdmin()->get('/risalah?sort=tgl&dir=desc')->assertSeeInOrder(['Rapat Beta', 'Rapat Alpha', 'Rapat Gamma']);
        $this->asAdmin()->get('/risalah?sort=rapat&dir=asc')->assertSeeInOrder(['Rapat Alpha', 'Rapat Beta', 'Rapat Gamma']);
        $this->asAdmin()->get('/risalah?sort=password;drop&dir=x')->assertOk(); // kolom tidak dikenal diabaikan
    }

    // ---------- 19. Cuti ----------
    public function test_cuti_crud_dan_terpakai_di_cek_bentrok(): void
    {
        $sari = $this->makeAnggota(['nama' => 'Sari']);
        $this->asAdmin()->get("/anggota/{$sari->id}/cuti")->assertOk()->assertSee('Belum ada riwayat cuti');
        $this->asAdmin()->postJson("/anggota/{$sari->id}/cuti", ['mulai' => '2026-11-18', 'selesai' => '2026-11-22', 'keterangan' => 'Cuti tahunan'])->assertCreated();
        $this->asAdmin()->postJson("/anggota/{$sari->id}/cuti", ['mulai' => '2026-11-22', 'selesai' => '2026-11-25'])->assertStatus(422); // tumpang
        $this->asAdmin()->postJson("/anggota/{$sari->id}/cuti", ['mulai' => '2026-11-25', 'selesai' => '2026-11-24'])->assertStatus(422); // terbalik

        $this->asAdmin()->getJson('/anggota/tidak-tersedia?tgl=2026-11-20')->assertJson(['nama' => ['Sari']]);
        $this->asAdmin()->getJson('/anggota/tidak-tersedia?tgl=2026-11-23')->assertJson(['nama' => []]);

        $res = $this->asAdmin()->postJson('/storeRisalah', $this->payload(['editor' => 'Sari']));
        $res->assertStatus(409);
        $this->assertStringContainsString('Sari sedang cuti', $res->json('messages'));

        $this->asAdmin()->get('/dashboard')->assertOk();

        $id = $sari->cuti()->first()->id;
        $this->asAdmin()->post("/cuti/{$id}/hapus")->assertOk();
        $this->assertDatabaseCount('cuti_anggotas', 0);
    }
}
