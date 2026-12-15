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
 * Tanggal selesai, tanggal validasi, dan durasi rapat (menit) pada risalah.
 */
class PenyelesaianRisalahTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;
    private Anggota $tika;   // transkrip
    private Anggota $rudi;   // perekam
    private Anggota $lain;   // tidak bertugas

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->admin = $this->buat(['nama' => 'Admin Risalah', 'role' => 'admin']);
        $this->tika = $this->buat(['nama' => 'Tika']);
        $this->rudi = $this->buat(['nama' => 'Rudi']);
        $this->lain = $this->buat(['nama' => 'Lain']);
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => null, 'tahun_sidang' => '2026/2027']);
    }

    private function buat(array $attr): Anggota
    {
        $id = DB::table('anggotas')->insertGetId(array_merge([
            'nip' => (string) random_int(100000, 999999), 'telepon' => '0812', 'status' => 'aktif', 'role' => 'anggota',
            'jk' => 'L', 'pangkat_golongan' => 'III/a', 'jabatan' => 'Pranata', 'email' => uniqid() . '@dpd.go.id',
            'password' => Hash::make('x'), 'created_at' => now(), 'updated_at' => now(),
        ], $attr));

        return Anggota::findOrFail($id);
    }

    private function risalah(array $attr = []): Risalah
    {
        $id = DB::table('risalahs')->insertGetId(array_merge([
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '09:00', 'tempat' => 'Ruang A', 'rapat' => 'Rapat Pleno',
            'agenda' => '<p>x</p>', 'status' => 'Transkripsi', 'masa_sidang' => 'MS II',
            'perekam_1' => 'Rudi', 'perekam_1_id' => $this->rudi->id, 'transkrip' => 'Tika', 'transkrip_id' => $this->tika->id,
            'created_at' => now(), 'updated_at' => now(),
        ], $attr));

        return Risalah::findOrFail($id);
    }

    public function test_tanggal_terisi_otomatis_mengikuti_status_dan_koreksi_dipertahankan(): void
    {
        $r = $this->risalah();
        $hari = now()->toDateString();
        $ubah = fn ($s) => $this->actingAs($this->admin)->postJson("/risalah/changeStatus/{$r->id}", ['status' => $s])->assertStatus(201);

        $ubah('Risalah Sementara');
        $this->assertSame([$hari, null], [$r->fresh()->tgl_selesai?->toDateString(), $r->fresh()->tgl_validasi]);

        // koreksi manual tanggal selesai, lalu validasi: tanggal selesai hasil koreksi tidak tertimpa
        $this->actingAs($this->tika)->postJson("/risalah/{$r->id}/penyelesaian", ['tgl_selesai' => '2026-11-25', 'durasi_menit' => 135])->assertOk();
        $ubah('Risalah Validasi');
        $f = $r->fresh();
        $this->assertSame(['2026-11-25', $hari, 135], [$f->tgl_selesai->toDateString(), $f->tgl_validasi->toDateString(), $f->durasi_menit]);
        $this->assertSame([$this->admin->id, 'Admin Risalah'], [$f->validator_id, $f->validator], 'validator otomatis = pengubah status');

        // status mundur: tanggal validasi dikosongkan, lalu tanggal selesai juga
        $ubah('Risalah Sementara');
        $this->assertNull($r->fresh()->tgl_validasi);
        $this->assertNull($r->fresh()->validator_id, 'status mundur: validator dikosongkan');
        $this->assertSame('2026-11-25', $r->fresh()->tgl_selesai->toDateString());
        $ubah('Transkripsi');
        $this->assertNull($r->fresh()->tgl_selesai);
        $this->assertSame(135, $r->fresh()->durasi_menit, 'durasi tidak ikut terhapus');
    }

    public function test_hak_isi_admin_dan_petugas_saja(): void
    {
        $r = $this->risalah();
        $data = ['tgl_selesai' => '2026-11-21', 'durasi_menit' => 90];

        $this->actingAs($this->lain)->postJson("/risalah/{$r->id}/penyelesaian", $data)->assertForbidden();
        $this->assertNull($r->fresh()->durasi_menit);

        $this->actingAs($this->rudi)->postJson("/risalah/{$r->id}/penyelesaian", $data)->assertOk();
        $this->actingAs($this->admin)->postJson("/risalah/{$r->id}/penyelesaian", ['durasi_menit' => 60])->assertOk();
        $f = $r->fresh();
        $this->assertSame([null, null, 60], [$f->tgl_selesai, $f->tgl_validasi, $f->durasi_menit], 'kolom kosong = dikosongkan');
    }

    public function test_validasi_input(): void
    {
        $r = $this->risalah();
        $kirim = fn ($d) => $this->actingAs($this->tika)->postJson("/risalah/{$r->id}/penyelesaian", $d);

        $kirim(['tgl_selesai' => '2026-11-19'])->assertStatus(422)->assertJsonFragment(['messages' => 'Tanggal selesai tidak boleh sebelum tanggal rapat.']);
        $kirim(['validator_id' => $this->tika->id])->assertStatus(422)
            ->assertJsonFragment(['messages' => 'Validator hanya dapat diisi bila status risalah sudah Risalah Validasi.']);
        $kirim(['validator_id' => 99999])->assertStatus(422);
        $kirim(['durasi_menit' => 0])->assertStatus(422);
        $kirim(['durasi_menit' => 1441])->assertStatus(422);
        $kirim(['durasi_menit' => 'dua jam'])->assertStatus(422);
        $kirim(['tgl_selesai' => '2026-11-20', 'durasi_menit' => 1440])->assertOk();
    }

    public function test_validator_bisa_diganti_manual_dan_tidak_tertimpa_otomatis(): void
    {
        $r = $this->risalah();
        $this->rudi->update(['role' => 'admin']); // validasi hanya oleh admin
        $this->actingAs($this->rudi)->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Risalah Validasi'])->assertStatus(201);
        $this->assertSame('Rudi', $r->fresh()->validator);

        // diganti manual oleh petugas -> nama & tanggal validasi ikut diperbarui
        DB::table('risalahs')->where('id', $r->id)->update(['tgl_validasi' => '2026-11-28']);
        $this->actingAs($this->tika)->postJson("/risalah/{$r->id}/penyelesaian", ['validator_id' => $this->lain->id])->assertOk();
        $f = $r->fresh();
        $this->assertSame([$this->lain->id, 'Lain', now()->toDateString()], [$f->validator_id, $f->validator, $f->tgl_validasi->toDateString()]);

        // simpan lagi tanpa mengubah validator: tanggal tidak berubah; ubah status lain tidak menimpa validator
        DB::table('risalahs')->where('id', $r->id)->update(['tgl_validasi' => '2026-11-29']);
        $this->actingAs($this->tika)->postJson("/risalah/{$r->id}/penyelesaian", ['validator_id' => $this->lain->id, 'durasi_menit' => 30])->assertOk();
        $this->assertSame('2026-11-29', $r->fresh()->tgl_validasi->toDateString());
        $r->fresh()->update(['rapat' => 'Rapat Pleno Ubah']);
        $this->assertSame('Lain', $r->fresh()->validator);

        // nama validator ikut berubah bila nama pegawai diganti
        $this->lain->update(['nama' => 'Lain Sekali']);
        $this->assertSame('Lain Sekali', $r->fresh()->validator);

        // detail: form memuat pilihan validator yang terpilih
        $this->actingAs($this->tika)->get("/viewRisalah/{$r->id}")->assertOk()
            ->assertSee('id="rpValidator"', false)->assertSee('<option value="' . $this->lain->id . '" selected', false);
        $this->actingAs($this->buat(['nama' => 'Tamu']))->get("/viewRisalah/{$r->id}")->assertOk()
            ->assertDontSee('id="rpValidator"', false)->assertSee('Lain Sekali')->assertSee('29 Nov 2026');
    }

    public function test_riwayat_status_urut_kiri_ke_kanan(): void
    {
        $r = $this->risalah(['status' => 'Perekaman']);
        foreach (['Transkripsi', 'Risalah Sementara', 'Risalah Validasi'] as $st) {
            $this->actingAs($this->admin)->postJson("/risalah/changeStatus/{$r->id}", ['status' => $st])->assertStatus(201);
        }
        $html = $this->actingAs($this->admin)->get("/viewRisalah/{$r->id}")->assertOk()->getContent();
        $tl = substr($html, strpos($html, 'id="statusTimeline"'));
        $this->assertTrue(strpos($tl, 'Transkripsi') < strpos($tl, 'Risalah Sementara') && strpos($tl, 'Risalah Sementara') < strpos($tl, '<strong>Risalah Validasi'));
        $this->assertSame(1, substr_count($tl, 'class="terkini"'));
    }

    public function test_hanya_tampil_di_detail_risalah(): void
    {
        $r = $this->risalah(['durasi_menit' => 135, 'tgl_selesai' => '2026-11-25']);

        // petugas: form isian
        $this->actingAs($this->tika)->get("/viewRisalah/{$r->id}")->assertOk()
            ->assertSee('id="rpDurasi"', false)->assertSee('value="2026-11-25"', false)->assertSee('2 jam 15 menit');
        // bukan petugas: hanya baca
        $this->actingAs($this->lain)->get("/viewRisalah/{$r->id}")->assertOk()
            ->assertDontSee('id="rpDurasi"', false)->assertSee('25 Nov 2026')->assertSee('2 jam 15 menit');

        // tidak tampil di daftar risalah, jadwal, maupun data tabel jadwal
        $this->actingAs($this->admin)->get('/risalah')->assertOk()->assertDontSee('2 jam 15 menit')->assertDontSee('Tanggal validasi');
        $this->actingAs($this->admin)->get('/allData')->assertOk()->assertDontSee('durasi_menit');
    }

    public function test_durasi_dihitung_di_kinerja_untuk_transkrip_saja(): void
    {
        $this->risalah(['tgl' => '2026-11-10', 'durasi_menit' => 90, 'editor' => 'Rudi', 'editor_id' => $this->rudi->id]);
        $this->risalah(['tgl' => '2026-11-12', 'durasi_menit' => 45]);
        $this->risalah(['tgl' => '2026-11-13', 'durasi_menit' => null]);

        $data = collect($this->actingAs($this->admin)->getJson('/dashboard/beban-kerja')->assertOk()->json('data'));
        $this->assertSame(135, $data->firstWhere('nama', 'Tika')['menit_transkrip']);
        $this->assertSame(3, $data->firstWhere('nama', 'Tika')['transkrip']);
        $this->assertSame(0, $data->firstWhere('nama', 'Rudi')['menit_transkrip'], 'perekam & editor tidak mendapat durasi');
    }

    public function test_migrasi_mengisi_tanggal_dari_riwayat_status(): void
    {
        $a = $this->risalah(['status' => 'Risalah Validasi']);
        $b = $this->risalah(['status' => 'Risalah Sementara']);
        $c = $this->risalah(['status' => 'Transkripsi']);
        DB::table('risalahs')->update(['tgl_selesai' => null, 'tgl_validasi' => null]);
        $log = fn ($id, $s, $t) => DB::table('risalah_status_logs')->insert(['risalah_id' => $id, 'status_baru' => $s, 'created_at' => $t, 'updated_at' => $t]);
        $log($a->id, 'Risalah Sementara', '2026-11-22 10:00:00');
        $log($a->id, 'Risalah Validasi', '2026-11-28 09:00:00');
        $log($b->id, 'Risalah Sementara', '2026-11-23 10:00:00');
        $log($b->id, 'Risalah Sementara', '2026-11-26 10:00:00');
        $log($c->id, 'Risalah Sementara', '2026-11-23 10:00:00'); // sudah mundur ke Transkripsi

        (require database_path('migrations/2026_12_01_000012_add_penyelesaian_to_risalahs_table.php'))->up();

        $this->assertSame(['2026-11-22', '2026-11-28'], [$a->fresh()->tgl_selesai->toDateString(), $a->fresh()->tgl_validasi->toDateString()]);
        $this->assertSame('2026-11-23', $b->fresh()->tgl_selesai->toDateString());
        $this->assertNull($c->fresh()->tgl_selesai);
    }
}
