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
 * Test: relasi ID risalah, tipe tgl/jam, dan fitur laporan harian dihapus.
 * Berjalan di SQLite in-memory (lihat phpunit.xml) — TIDAK menyentuh database MySQL.
 */
class RelasiRisalahTest extends TestCase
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


    // ---------- Issue 9: relasi ID ----------
    public function test_simpan_dengan_id_mengisi_nama_dan_rename_tersinkron(): void
    {
        $budi = $this->makeAnggota(['nama' => 'Budi']);
        $unit = UnitKerja::first();
        $ruang = RuangRapat::first();

        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja_id' => $unit->id, 'tgl' => '2026-11-20', 'jam' => '10:00', 'tempat' => 'ruang sriwijaya',
            'perekam_1_id' => $budi->id, 'editor_id' => $this->admin->id, 'rapat' => 'Rapat ID', 'agenda' => '<p>x</p>',
        ])->assertCreated();

        $r = Risalah::where('rapat', 'Rapat ID')->first();
        $this->assertSame([$budi->id, 'Budi'], [$r->perekam_1_id, $r->perekam_1]);
        $this->assertSame([$this->admin->id, 'Admin Risalah'], [$r->editor_id, $r->editor]);
        $this->assertSame([$unit->id, 'Komite I'], [$r->unit_kerja_id, $r->unit_kerja]);
        $this->assertSame([$ruang->id, 'Ruang Sriwijaya'], [$r->ruang_rapat_id, $r->tempat]); // nama dicocokkan
        $this->assertNull($r->perekam_2_id);

        // Ganti nama di data master -> riwayat risalah ikut
        $budi->update(['nama' => 'Budi Santoso']);
        $unit->update(['nama' => 'Komite I DPD']);
        $ruang->update(['nama' => 'Sriwijaya 2']);
        $r->refresh();
        $this->assertSame('Budi Santoso', $r->perekam_1);
        $this->assertSame('Komite I DPD', $r->unit_kerja);
        $this->assertSame('Sriwijaya 2', $r->tempat);

        // Hapus permanen pegawai -> nama tetap tersimpan, ID dikosongkan
        $budi->forceDelete();
        $r->refresh();
        $this->assertNull($r->perekam_1_id);
        $this->assertSame('Budi Santoso', $r->perekam_1);
    }

    public function test_nama_tanpa_master_tetap_diterima_dan_id_tidak_valid_ditolak(): void
    {
        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-21', 'jam' => '10:00', 'tempat' => 'Gedung Nusantara V',
            'perekam_1' => 'Admin Risalah', 'rapat' => 'Rapat Nama', 'agenda' => '<p>x</p>',
        ])->assertCreated();
        $r = Risalah::where('rapat', 'Rapat Nama')->first();
        $this->assertNull($r->ruang_rapat_id);
        $this->assertSame('Gedung Nusantara V', $r->tempat);
        $this->assertSame($this->admin->id, $r->perekam_1_id);

        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-21', 'jam' => '10:00', 'tempat' => 'X',
            'perekam_1_id' => 99999, 'rapat' => 'Rapat Salah', 'agenda' => '<p>x</p>',
        ])->assertStatus(422);
    }

    public function test_form_edit_memakai_id_dan_pegawai_nonaktif_tetap_ada(): void
    {
        $lama = $this->makeAnggota(['nama' => 'Pegawai Pensiun', 'status' => 'nonaktif']);
        $r = $this->makeRisalah(['perekam_1' => 'Pegawai Pensiun', 'perekam_1_id' => $lama->id]);

        $html = $this->asAdmin()->get('/editRisalah/' . $r->id)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="' . $lama->id . '"\s+selected\s*>Pegawai Pensiun<\/option>/', $html);
        $this->asAdmin()->get('/createRisalah')->assertOk()->assertDontSee('Pegawai Pensiun');
    }

    public function test_cuti_dan_beban_kerja_memakai_id(): void
    {
        $sari = $this->makeAnggota(['nama' => 'Sari']);
        $this->asAdmin()->postJson("/anggota/{$sari->id}/cuti", ['mulai' => '2026-11-20', 'selesai' => '2026-11-20'])->assertCreated();
        $this->asAdmin()->getJson('/anggota/tidak-tersedia?tgl=2026-11-20')->assertJson(['id' => [(string) $sari->id]]);

        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '14:00', 'tempat' => 'Lain',
            'perekam_1_id' => $this->admin->id, 'transkrip_id' => $sari->id, 'rapat' => 'R', 'agenda' => '<p>x</p>',
        ])->assertStatus(409)->assertJsonFragment(['details' => ['Sari sedang cuti pada tanggal tersebut.']]);

        // Beban kerja: nama lama tanpa ID & dengan ID untuk orang yang sama tidak terhitung ganda setelah rename
        $this->makeRisalah(['tgl' => '2026-11-05', 'perekam_1' => 'Sari', 'perekam_1_id' => $sari->id]);
        $this->makeRisalah(['tgl' => '2026-11-06', 'perekam_1' => 'Sari', 'perekam_1_id' => $sari->id, 'editor' => 'Sari', 'editor_id' => $sari->id]);
        $sari->update(['nama' => 'Sari W']);
        $ms2 = MasaSidang::where('nama', 'MS II')->first();
        $data = collect($this->asAdmin()->getJson('/dashboard/beban-kerja?masa_sidang_id=' . $ms2->id)->json('data'));
        $this->assertSame(['nama' => 'Sari W', 'perekam' => 2, 'transkrip' => 0, 'editor' => 1, 'total' => 3, 'menit_transkrip' => 0], $data->firstWhere('nama', 'Sari W'));
    }

    // ---------- Issue 10: tipe tanggal & jam ----------
    public function test_tgl_jam_dinormalkan(): void
    {
        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-22', 'jam' => '9.30', 'tempat' => 'X',
            'perekam_1' => 'Admin Risalah', 'rapat' => 'Rapat Jam', 'agenda' => '<p>x</p>',
        ])->assertCreated();
        $raw = DB::table('risalahs')->where('rapat', 'Rapat Jam')->first();
        $this->assertSame('09:30:00', $raw->jam);
        $this->assertSame('2026-11-22', $raw->tgl);
        $this->assertSame('09:30', Risalah::where('rapat', 'Rapat Jam')->first()->jam);

        $this->asAdmin()->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-22', 'jam' => 'pagi', 'tempat' => 'X',
            'perekam_1' => 'Admin Risalah', 'rapat' => 'Rapat Salah', 'agenda' => '<p>x</p>',
        ])->assertStatus(422);
    }

    public function test_normalisasi_data_lama_di_migrasi(): void
    {
        $m = require database_path('migrations/2026_12_01_000009_ubah_tgl_jam_ke_date_time.php');
        $this->assertSame('2026-11-20', $m::normalTanggal('20/11/2026'));
        $this->assertSame('2026-11-20', $m::normalTanggal('20-11-2026'));
        $this->assertSame('2026-11-20', $m::normalTanggal('2026-11-20'));
        $this->assertNull($m::normalTanggal(''));
        $this->assertSame('09:30:00', $m::normalJam('9.30'));
        $this->assertSame('14:05:00', $m::normalJam('14:05 WIB'));
        $this->assertNull($m::normalJam('25:00'));
        $this->assertNull($m::normalJam('siang'));
    }

    public function test_laporan_harian_sudah_dihapus(): void
    {
        $this->asAdmin()->get('/laporan-harian')->assertNotFound();
        $this->asAdmin()->get('/dashboard')->assertOk()->assertDontSee('Laporan Harian');
    }
}
