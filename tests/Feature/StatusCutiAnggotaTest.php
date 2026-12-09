<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\CutiAnggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Status anggota: aktif/nonaktif (admin), cuti = periode (anggota sendiri / admin), penanda otomatis.
 */
class StatusCutiAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;
    private Anggota $budi;
    private Anggota $sari;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->admin = $this->buat(['nama' => 'Admin Risalah', 'role' => 'admin']);
        $this->budi = $this->buat(['nama' => 'Budi']);
        $this->sari = $this->buat(['nama' => 'Sari']);
    }

    private function buat(array $attr): Anggota
    {
        $id = DB::table('anggotas')->insertGetId(array_merge([
            'nama' => 'Pegawai ' . uniqid(), 'nip' => (string) random_int(100000, 999999), 'telepon' => '0812', 'status' => 'aktif', 'role' => 'anggota',
            'jk' => 'L', 'pangkat_golongan' => 'III/a', 'jabatan' => 'Pranata', 'email' => uniqid() . '@dpd.go.id',
            'password' => Hash::make('x'), 'created_at' => now(), 'updated_at' => now(),
        ], $attr));

        return Anggota::findOrFail($id);
    }

    private function cuti(Anggota $a, string $mulai, string $selesai): CutiAnggota
    {
        return CutiAnggota::create(['anggota_id' => $a->id, 'mulai' => $mulai, 'selesai' => $selesai]);
    }

    public function test_anggota_mengatur_cuti_sendiri_saja_admin_semua(): void
    {
        $bulanDepan = now()->addMonth()->startOfMonth();
        $as = fn (Anggota $a) => $this->actingAs($a);

        // Budi mencatat cuti bulan depan untuk dirinya sendiri
        $as($this->budi)->get("/anggota/{$this->budi->id}/cuti")->assertOk();
        $id = $as($this->budi)->postJson("/anggota/{$this->budi->id}/cuti", [
            'mulai' => $bulanDepan->toDateString(), 'selesai' => $bulanDepan->copy()->addDays(2)->toDateString(), 'keterangan' => 'Cuti tahunan',
        ])->assertCreated()->json('data.id');

        // Budi tidak bisa melihat / menambah / menghapus cuti Sari
        $c = $this->cuti($this->sari, now()->toDateString(), now()->toDateString());
        $as($this->budi)->get("/anggota/{$this->sari->id}/cuti")->assertForbidden();
        $as($this->budi)->postJson("/anggota/{$this->sari->id}/cuti", ['mulai' => '2027-01-01', 'selesai' => '2027-01-02'])->assertForbidden();
        $as($this->budi)->postJson("/cuti/{$c->id}/hapus")->assertForbidden();
        $this->assertNotNull(CutiAnggota::find($c->id));

        // Admin bisa untuk siapa saja
        $this->actingAs($this->admin)->postJson("/anggota/{$this->sari->id}/cuti", ['mulai' => '2027-01-01', 'selesai' => '2027-01-02'])->assertCreated();
        $this->actingAs($this->admin)->postJson("/cuti/{$c->id}/hapus")->assertOk();

        // Budi menghapus cutinya sendiri
        $as($this->budi)->postJson("/cuti/{$id}/hapus")->assertOk();
        $this->assertNull(CutiAnggota::find($id));
    }

    public function test_modal_cuti_memisahkan_berjalan_akan_datang_dan_riwayat(): void
    {
        $this->cuti($this->budi, now()->subMonth()->toDateString(), now()->subMonth()->addDays(1)->toDateString());
        $this->cuti($this->budi, now()->subDay()->toDateString(), now()->addDay()->toDateString());
        $this->cuti($this->budi, now()->addMonth()->toDateString(), now()->addMonth()->addDay()->toDateString());

        $res = $this->actingAs($this->budi)->get("/anggota/{$this->budi->id}/cuti")->assertOk();
        $res->assertSeeInOrder(['Sedang &amp; akan datang', 'Sedang cuti', 'Akan datang', 'Riwayat'], false);
        $this->assertSame(1, substr_count($res->getContent(), 'calendar-check-outline'), 'satu baris riwayat');
    }

    public function test_penanda_status_di_daftar_anggota_dan_tombol_cuti(): void
    {
        $this->cuti($this->sari, now()->subDay()->toDateString(), now()->addDays(3)->toDateString());
        $this->cuti($this->budi, now()->addWeek()->toDateString(), now()->addWeek()->toDateString()); // belum mulai
        $pensiun = $this->buat(['nama' => 'Pak Pensiun', 'status' => 'nonaktif']);

        $html = $this->actingAs($this->budi)->get('/anggota')->assertOk()->getContent();
        $this->assertStringNotContainsString('flipswitch', $html, 'saklar manual sudah dihapus');
        $this->assertStringContainsString('st-tanda cuti', $html);
        $this->assertStringContainsString('s.d. ' . now()->addDays(3)->locale('id')->isoFormat('D MMM YYYY'), $html);
        $this->assertStringContainsString('st-tanda off', $html);
        $this->assertSame(['Aktif', 'ok', null], $this->budi->fresh()->penandaStatus(), 'cuti minggu depan belum ditandai');

        // Tombol cuti: Budi hanya di barisnya sendiri; admin di semua baris
        $this->assertSame(1, substr_count($html, 'onclick="cutiAnggota('));
        $this->assertStringContainsString("cutiAnggota({$this->budi->id})", $html);
        $adm = $this->actingAs($this->admin)->get('/anggota')->getContent();
        $this->assertSame(4, substr_count($adm, 'onclick="cutiAnggota('));
        $this->get('/ubahStatustoreAnggota/' . $pensiun->id)->assertNotFound();
    }

    public function test_form_jadwal_tanpa_pegawai_nonaktif_tapi_yang_cuti_tetap_ada(): void
    {
        $this->cuti($this->sari, now()->toDateString(), now()->addDays(7)->toDateString());
        $this->buat(['nama' => 'Pak Pensiun', 'status' => 'nonaktif']);

        $this->actingAs($this->admin)->get('/createRisalah')->assertOk()
            ->assertSee('>Sari<', false)->assertDontSee('Pak Pensiun');
    }

    public function test_hanya_admin_mengubah_nonaktif_dan_nilai_tervalidasi(): void
    {
        $p = fn (Anggota $a, array $x = []) => array_merge([
            'id' => $a->id, 'nama' => $a->nama, 'nip' => $a->nip, 'telepon' => '0812', 'email' => $a->email,
            'jk' => 'L', 'jabatan' => 'Pranata', 'pangkat' => 'III/a', 'role' => 'anggota',
        ], $x);

        $this->actingAs($this->budi)->postJson("/storeAnggota/{$this->budi->id}", $p($this->budi, ['status' => 'nonaktif']))->assertOk();
        $this->assertSame('aktif', $this->budi->fresh()->status);

        $this->actingAs($this->admin)->postJson("/storeAnggota/{$this->budi->id}", $p($this->budi, ['status' => 'inactive']))->assertStatus(422);
        $this->actingAs($this->admin)->postJson("/storeAnggota/{$this->budi->id}", $p($this->budi, ['status' => 'nonaktif']))->assertOk();
        $this->assertTrue($this->budi->fresh()->isNonaktif());
    }

    public function test_migrasi_memetakan_status_lama(): void
    {
        $a = $this->buat(['status' => 'cuti']);
        $b = $this->buat(['status' => 'inactive']);
        $c = $this->buat(['status' => 'Tidak Aktif']);
        $d = $this->buat(['status' => 'Aktif']);

        (require database_path('migrations/2026_12_01_000011_status_anggota_aktif_nonaktif.php'))->up();

        $this->assertSame(['aktif', 'nonaktif', 'nonaktif', 'aktif'], [
            $a->fresh()->status, $b->fresh()->status, $c->fresh()->status, $d->fresh()->status,
        ]);
    }

    public function test_dinas_luar_sama_dengan_cuti_dan_tidak_boleh_bertumpuk(): void
    {
        $hari = now()->toDateString();
        $besok = now()->addDay()->toDateString();

        // Budi mencatat dinas luar sendiri; tidak bisa untuk Sari
        $this->actingAs($this->budi)->get("/anggota/{$this->budi->id}/dinas-luar")->assertOk()->assertSee('Tidak ada dinas luar');
        $this->actingAs($this->budi)->postJson("/anggota/{$this->budi->id}/dinas-luar", ['mulai' => $hari, 'selesai' => $besok, 'keterangan' => 'Kunker Mataram'])->assertCreated();
        $this->actingAs($this->budi)->postJson("/anggota/{$this->sari->id}/dinas-luar", ['mulai' => $hari, 'selesai' => $hari])->assertForbidden();
        $this->assertSame(CutiAnggota::DINAS_LUAR, CutiAnggota::first()->jenis);
        $this->assertSame(0, $this->budi->cuti()->count());
        $this->assertSame(1, $this->budi->dinasLuar()->count());

        // cuti pada rentang yang sama ditolak (bertumpuk dengan dinas luar)
        $this->actingAs($this->budi)->postJson("/anggota/{$this->budi->id}/cuti", ['mulai' => $besok, 'selesai' => $besok])
            ->assertStatus(422)->assertJsonFragment(['success' => false]);

        // modal cuti tidak menampilkan dinas luar, dan sebaliknya
        $this->actingAs($this->budi)->get("/anggota/{$this->budi->id}/cuti")->assertOk()->assertDontSee('Kunker Mataram');
        $this->actingAs($this->budi)->get("/anggota/{$this->budi->id}/dinas-luar")->assertSee('Kunker Mataram')->assertSee('Sedang dinas luar');
        $this->actingAs($this->budi)->get("/anggota/{$this->budi->id}/lainnya")->assertNotFound();

        // status & penanda
        $this->assertSame('Dinas Luar', $this->budi->fresh()->penandaStatus()[0]);
        $this->assertSame('dl', $this->budi->fresh()->penandaStatus()[1]);
        $this->actingAs($this->admin)->get('/anggota')->assertOk()->assertSee('Dinas Luar')->assertSee('Anggota Risalah');
        $this->actingAs($this->admin)->getJson('/anggota/tidak-tersedia?tgl=' . $hari)
            ->assertJsonPath('id', [(string) $this->budi->id])->assertJsonPath('jenis.' . $this->budi->id, 'dinas luar');
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('1 dinas luar', false);
        $this->actingAs($this->budi)->get('/profil')->assertSee('Jadwal dinas luar saya');
    }
}
