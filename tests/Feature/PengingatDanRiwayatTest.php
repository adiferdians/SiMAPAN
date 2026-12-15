<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\RisalahPerubahan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengingat 1 jam sebelum rapat & riwayat perubahan isi risalah.
 * Berjalan di SQLite in-memory (lihat phpunit.xml).
 */
class PengingatDanRiwayatTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->admin = $this->makeAnggota(['nama' => 'Admin Risalah', 'email' => 'admin@dpd.go.id', 'role' => 'admin']);
        DB::table('unit_kerjas')->insert(['nama' => 'Komite I', 'deskripsi' => 'Komite', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ruang_rapats')->insert(['nama' => 'Ruang Sriwijaya', 'gedung' => 'B', 'lantai' => '2', 'created_at' => now(), 'updated_at' => now()]);
        // Kolom risalahs.masa_sidang wajib diisi; label diambil dari data masa sidang saat risalah disimpan
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => null, 'tahun_sidang' => '2026/2027']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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
            'unit_kerja' => 'Komite I', 'tgl' => '2026-12-02', 'jam' => '10:00:00', 'tempat' => 'Ruang Sriwijaya',
            'perekam_1' => 'Budi', 'rapat' => 'Rapat Pleno', 'agenda' => '<p>Agenda <b>A</b></p>',
            'status' => 'Belum Terlaksana', 'masa_sidang' => 'MS II', 'created_at' => now(), 'updated_at' => now(),
        ], $attr));

        return Risalah::findOrFail($id);
    }

    private function asAdmin()
    {
        return $this->actingAs($this->admin->fresh())->withSession(['id' => $this->admin->id, 'nama' => $this->admin->nama, 'role' => 'admin']);
    }

    // ---------- Pengingat 1 jam sebelum ----------

    public function test_pengingat_sejam_hanya_untuk_rapat_dalam_60_menit_dan_sekali(): void
    {
        $budi = $this->makeAnggota(['nama' => 'Budi']);
        Carbon::setTestNow('2026-12-02 09:05:00');
        $this->makeRisalah(['jam' => '10:00:00', 'rapat' => 'Rapat Dekat']);        // 55 menit lagi -> kirim
        $this->makeRisalah(['jam' => '11:30:00', 'rapat' => 'Rapat Siang']);        // masih jauh -> belum
        $this->makeRisalah(['jam' => '08:00:00', 'rapat' => 'Rapat Lewat']);        // sudah lewat -> tidak
        $this->makeRisalah(['tgl' => '2026-12-03', 'jam' => '09:30:00', 'rapat' => 'Rapat Besok']);

        $this->artisan('risalah:kirim-pengingat', ['--sejam' => true])->assertSuccessful();
        $this->artisan('risalah:kirim-pengingat', ['--sejam' => true])->assertSuccessful();

        $this->assertSame(1, $budi->notifications()->count());
        $data = $budi->notifications()->first()->data;
        $this->assertSame('sejam', $data['jenis']);
        $this->assertSame('Tugas 1 jam lagi: Rapat Dekat', $data['judul']);

        // 11:30 masuk jendela saat 10:30
        Carbon::setTestNow('2026-12-02 10:30:00');
        $this->artisan('risalah:kirim-pengingat', ['--sejam' => true])->assertSuccessful();
        $this->assertSame(2, $budi->notifications()->count());
    }

    public function test_pengingat_h1_dan_sejam_berdiri_sendiri(): void
    {
        $budi = $this->makeAnggota(['nama' => 'Budi']);
        $r = $this->makeRisalah(['jam' => '10:00:00']);

        Carbon::setTestNow('2026-12-01 15:00:00');
        $this->artisan('risalah:kirim-pengingat')->assertSuccessful();          // H-1 (besok = 2 Des)
        $this->assertSame(1, $budi->notifications()->count());

        Carbon::setTestNow('2026-12-02 09:10:00');
        $this->artisan('risalah:kirim-pengingat', ['--sejam' => true])->assertSuccessful();
        $this->assertSame(2, $budi->notifications()->count(), 'H-1 yang sudah terkirim tidak menghalangi pengingat 1 jam');

        // H-1 dijalankan ulang tidak mengirim dobel
        $this->artisan('risalah:kirim-pengingat', ['--tanggal' => '2026-12-02'])->assertSuccessful();
        $this->assertSame(2, $budi->notifications()->count());

        // Jadwal dimundurkan ke 10:30 -> pengingat 1 jam dikirim lagi untuk jam baru
        DB::table('risalahs')->where('id', $r->id)->update(['jam' => '10:30:00']);
        Carbon::setTestNow('2026-12-02 09:40:00');
        $this->artisan('risalah:kirim-pengingat', ['--sejam' => true])->assertSuccessful();
        $this->assertSame(3, $budi->notifications()->count());
    }

    public function test_jadwal_pengingat_terdaftar(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('risalah:kirim-pengingat --sejam')->assertSuccessful();
    }

    // ---------- Riwayat perubahan ----------

    public function test_ubah_info_rapat_dan_petugas_tercatat(): void
    {
        $this->makeAnggota(['nama' => 'Budi']);
        $sari = $this->makeAnggota(['nama' => 'Sari']);
        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '10:00', 'tempat' => 'Ruang Sriwijaya',
            'perekam_1' => 'Budi', 'rapat' => 'Rapat Kerja', 'agenda' => '<p>Agenda lama</p>',
        ])->assertCreated();
        $r = Risalah::first();
        $this->assertSame(0, RisalahPerubahan::count(), 'membuat risalah baru bukan perubahan');

        $this->asAdmin()->postJson('/storeRisalah', [
            'id' => $r->id, 'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '13:00', 'tempat' => 'Ruang Sriwijaya',
            'perekam_1' => 'Sari', 'perekam_1_id' => $sari->id, 'rapat' => 'Rapat Kerja Lanjutan', 'agenda' => '<p>Agenda <b>baru</b></p>',
        ])->assertCreated();

        $log = RisalahPerubahan::where('risalah_id', $r->id)->get()->keyBy('kolom');
        $this->assertSame(['10:00', '13:00'], [$log['jam']->nilai_lama, $log['jam']->nilai_baru]);
        $this->assertSame('Rapat Kerja Lanjutan', $log['rapat']->nilai_baru);
        $this->assertSame('Agenda baru', $log['agenda']->nilai_baru, 'agenda disimpan sebagai teks polos');
        $this->assertSame(['Budi', 'Sari'], [$log['perekam']->nilai_lama, $log['perekam']->nilai_baru]);
        $this->assertSame('Admin Risalah', $log['jam']->nama_pengubah);
        $this->assertArrayNotHasKey('tgl', $log->all(), 'kolom yang tidak berubah tidak dicatat');

        $this->asAdmin()->get('/viewRisalah/' . $r->id)->assertOk()
            ->assertSee('Riwayat perubahan')->assertSee('id="perubahanTimeline"', false)
            ->assertSee('Rapat Kerja Lanjutan')->assertSee('Agenda diubah');
    }

    public function test_penyelesaian_dan_file_hasil_tercatat(): void
    {
        Storage::fake('local');
        $r = $this->makeRisalah();

        $this->asAdmin()->postJson("/risalah/{$r->id}/penyelesaian", ['durasi_menit' => 90])->assertOk();
        $durasi = RisalahPerubahan::where('kolom', 'durasi_menit')->first();
        $this->assertSame('90', $durasi->nilai_baru);
        $this->assertSame('1 jam 30 menit', $durasi->tampil($durasi->nilai_baru));

        $pdfPath = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($pdfPath, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $id = $this->asAdmin()->post("/risalah/{$r->id}/lampiran", ['file' => new UploadedFile($pdfPath, 'hasil.pdf', null, null, true)])
            ->assertCreated()->json('data.id');
        $this->asAdmin()->post("/risalah/lampiran/{$id}/hapus")->assertOk();

        $file = RisalahPerubahan::where('kolom', 'lampiran')->orderBy('id')->get();
        $this->assertSame([null, 'hasil.pdf'], [$file[0]->nilai_lama, $file[0]->nilai_baru]);
        $this->assertSame(['hasil.pdf', null], [$file[1]->nilai_lama, $file[1]->nilai_baru]);

        $this->asAdmin()->get('/viewRisalah/' . $r->id)->assertOk()->assertSee('Diunggah: hasil.pdf')->assertSee('Dihapus: hasil.pdf');
    }

    public function test_nilai_berbahaya_ditampilkan_sebagai_teks(): void
    {
        $r = $this->makeRisalah();
        $this->actingAs($this->admin);
        $r->update(['rapat' => '<img src=x onerror=alert(1)>']);

        $html = $this->asAdmin()->get('/viewRisalah/' . $r->id)->assertOk()->getContent();
        $bagian = substr($html, strpos($html, 'id="perubahanTimeline"'));
        $this->assertStringNotContainsString('<img src=x', $bagian);
        $this->assertStringContainsString('&lt;img src=x', $bagian);
    }

    public function test_hapus_permanen_ikut_membersihkan_riwayat_perubahan(): void
    {
        $r = $this->makeRisalah();
        $r->update(['rapat' => 'Rapat Diganti']);
        $this->assertSame(1, RisalahPerubahan::count());

        $r->forceDelete();
        $this->assertSame(0, RisalahPerubahan::count());
    }
}
