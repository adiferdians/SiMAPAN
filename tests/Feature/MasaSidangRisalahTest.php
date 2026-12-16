<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Masa sidang risalah otomatis dari tanggal rapat; di luar masa sidang = masa reses.
 */
class MasaSidangRisalahTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $id = DB::table('anggotas')->insertGetId([
            'nama' => 'Admin', 'nip' => '1', 'telepon' => '0', 'status' => 'aktif', 'role' => 'admin', 'jk' => 'L',
            'pangkat_golongan' => 'III/a', 'jabatan' => 'X', 'email' => 'a@dpd.go.id', 'password' => Hash::make('x'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->admin = Anggota::findOrFail($id);
        MasaSidang::create(['nama' => 'MS I', 'start_date' => '2026-08-14', 'end_date' => '2026-10-10', 'tahun_sidang' => '2026/2027']);
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => '2026-12-15', 'tahun_sidang' => '2026/2027']);
    }

    private function simpan(string $tgl, string $rapat = 'Rapat'): Risalah
    {
        $this->actingAs($this->admin)->postJson('/storeRisalah', [
            'unit_kerja' => 'Komite I', 'tgl' => $tgl, 'jam' => '10:00', 'tempat' => 'R',
            'perekam_1' => 'Admin', 'rapat' => $rapat, 'agenda' => 'x',
        ])->assertStatus(201);

        return Risalah::where('rapat', $rapat)->firstOrFail();
    }

    public function test_label_mengikuti_tanggal_rapat_bukan_hari_ini(): void
    {
        $this->assertSame('Masa Sidang I 2026/2027', $this->simpan('2026-09-01', 'A')->masa_sidang);
        $this->assertSame('Masa Reses I 2026/2027', $this->simpan('2026-10-20', 'B')->masa_sidang);
        $this->assertSame('Masa Sidang II 2026/2027', $this->simpan('2026-12-15', 'C')->masa_sidang);
        $this->assertSame('Masa Reses II 2026/2027', $this->simpan('2027-01-05', 'D')->masa_sidang);
        $this->assertSame('Masa Reses', $this->simpan('2026-07-01', 'E')->masa_sidang, 'sebelum masa sidang pertama');

        // edit tanggal: label ikut berubah
        $b = Risalah::where('rapat', 'B')->first();
        $b->update(['tgl' => '2026-11-03']);
        $this->assertSame('Masa Sidang II 2026/2027', $b->fresh()->masa_sidang);
    }

    public function test_label_lama_ikut_diperbarui_saat_periode_diubah(): void
    {
        $r = $this->simpan('2026-10-20');
        $this->assertSame('Masa Reses I 2026/2027', $r->masa_sidang);

        // MS I diperpanjang sampai 31 Okt -> rapat 20 Okt masuk MS I
        $this->actingAs($this->admin)->postJson('/simpanMasaSidang', ['masa_sidang' => [
            ['id' => 1, 'tanggal_mulai' => '2026-08-14', 'tanggal_selesai' => '2026-10-31'],
            ['id' => 2, 'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-12-15'],
        ]])->assertSuccessful();
        $this->assertSame('Masa Sidang I 2026/2027', $r->fresh()->masa_sidang);
    }

    public function test_filter_dan_kinerja_masa_sidang_termasuk_reses_sesudahnya(): void
    {
        $this->simpan('2026-09-01', 'Rapat Sidang');
        $this->simpan('2026-10-20', 'Rapat Reses');
        $this->simpan('2026-11-05', 'Rapat MS Dua');

        $ms1 = MasaSidang::where('nama', 'MS I')->first();
        $this->assertSame(['2026-08-14', '2026-10-31'], $ms1->rentangDenganReses());

        $this->actingAs($this->admin)->get('/risalah?masa_sidang_id=' . $ms1->id)->assertOk()
            ->assertSee('Rapat Sidang')->assertSee('Rapat Reses')->assertDontSee('Rapat MS Dua');
        $this->actingAs($this->admin)->getJson('/dataJadwal?masa_sidang_id=' . $ms1->id)->assertOk()->assertJsonCount(2);

        $res = $this->actingAs($this->admin)->getJson('/dashboard/beban-kerja?masa_sidang_id=' . $ms1->id)->assertOk();
        $this->assertSame(2, collect($res->json('data'))->firstWhere('nama', 'Admin')['perekam']);
        $this->assertStringContainsString('termasuk reses', collect($res->json('opsi'))->firstWhere('id', $ms1->id)['rentang']);
    }

    public function test_migrasi_mengisi_validator_dan_label_masa_sidang(): void
    {
        $r = $this->simpan('2026-10-20');
        DB::table('risalahs')->where('id', $r->id)->update(['masa_sidang' => '-', 'status' => 'Risalah Validasi', 'validator' => null, 'validator_id' => null]);
        DB::table('risalah_status_logs')->insert([
            'risalah_id' => $r->id, 'status_baru' => 'Risalah Validasi', 'anggota_id' => $this->admin->id,
            'nama_pengubah' => 'Admin', 'created_at' => now(), 'updated_at' => now(),
        ]);

        (require database_path('migrations/2026_12_01_000013_add_validator_dan_masa_sidang_risalah.php'))->up();

        $f = $r->fresh();
        $this->assertSame(['Masa Reses I 2026/2027', $this->admin->id, 'Admin'], [$f->masa_sidang, $f->validator_id, $f->validator]);
    }

    public function test_tab_jadwal_aktif_mengikuti_masa_sidang_berjalan(): void
    {
        $ms1 = MasaSidang::where('nama', 'MS I')->value('id');
        $ms2 = MasaSidang::where('nama', 'MS II')->value('id');
        // Risalah di masa depan tidak boleh menggeser tab aktif
        $this->simpan('2027-03-01');

        $this->travelTo('2026-09-01');
        $this->actingAs($this->admin)->getJson('/getMasaSidangList')->assertOk()->assertJsonPath('default_active_id', $ms1);

        // Masa reses sesudah MS I tetap masuk MS I
        $this->travelTo('2026-10-20');
        $this->actingAs($this->admin)->getJson('/getMasaSidangList')->assertJsonPath('default_active_id', $ms1);

        // Sesudah MS II selesai: masa sidang terakhir = MS II
        $this->travelTo('2026-12-16');
        $this->actingAs($this->admin)->getJson('/getMasaSidangList')->assertJsonPath('default_active_id', $ms2);

        // Sebelum ada masa sidang yang dimulai: yang paling awal
        $this->travelTo('2026-01-01');
        $this->actingAs($this->admin)->getJson('/getMasaSidangList')->assertJsonPath('default_active_id', $ms1);
    }
}
