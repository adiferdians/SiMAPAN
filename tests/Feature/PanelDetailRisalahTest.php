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
 * Tabel risalah: klik baris membuka panel samping (detail + ubah per bagian).
 */
class PanelDetailRisalahTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;
    private Anggota $arif;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->admin = $this->buat('Admin Risalah', 'admin');
        $this->arif = $this->buat('Arif');
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => null, 'tahun_sidang' => '2026/2027']);
    }

    private function buat(string $nama, string $role = 'anggota'): Anggota
    {
        return Anggota::findOrFail(DB::table('anggotas')->insertGetId([
            'nama' => $nama, 'nip' => (string) random_int(1e5, 1e6), 'telepon' => '0', 'status' => 'aktif', 'role' => $role,
            'jk' => 'L', 'pangkat_golongan' => '-', 'jabatan' => '-', 'email' => uniqid() . '@t.id', 'password' => Hash::make('x'),
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function risalah(array $ubah = [], array $perekam = null): Risalah
    {
        $this->actingAs($this->admin)->postJson('/storeRisalah', array_merge([
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '09:00', 'tempat' => 'Ruang A',
            'rapat' => 'Rapat Pleno', 'agenda' => '<p>Agenda uji</p>', 'perekam' => $perekam ?? [(string) $this->arif->id],
        ], $ubah))->assertStatus(201);

        return Risalah::latest('id')->firstOrFail();
    }

    public function test_tabel_baris_bisa_diklik_tanpa_kolom_aksi_lama(): void
    {
        $r = $this->risalah();
        $html = $this->actingAs($this->admin)->get('/risalah')->assertOk()->getContent();
        $this->assertStringContainsString('<tr class="rs-baris" data-id="' . $r->id . '"', $html);
        $this->assertStringContainsString('id="rdPanel"', $html);
        $this->assertStringNotContainsString('onclick="editRisalah(', $html);
        // status tetap bisa diubah langsung dari tabel
        $this->assertStringContainsString("onclick=\"changeStatus('Perekaman', '{$r->id}')\"", $html);
        $this->assertStringContainsString("changeStatus('Risalah Validasi'", $html);
        $this->assertStringContainsString('onclick="deleteRisalah(' . $r->id . ')"', $html);

        // bukan admin: tanpa kolom ⋮ (Bagikan / Hapus)
        $html = $this->actingAs($this->arif)->get('/risalah')->assertOk()->getContent();
        $this->assertStringContainsString('<tr class="rs-baris" data-id="' . $r->id . '"', $html);
        $this->assertStringNotContainsString('deleteRisalah(' . $r->id . ')', $html);
        $this->assertStringNotContainsString("changeStatus('Risalah Validasi'", $html);
    }

    public function test_nomor_urut_berlanjut_antarhalaman(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->risalah(['jam' => sprintf('%02d:00', 7 + $i), 'abaikan_bentrok' => 1]);
        }
        $nomor = fn ($html) => preg_match_all('/<td class="rs-no" data-label="No">(\d+)<\/td>/', $html, $m) ? array_map('intval', $m[1]) : [];
        $this->assertSame(range(1, 10), $nomor($this->actingAs($this->admin)->get('/risalah')->getContent()));
        $this->assertSame([11, 12], $nomor($this->actingAs($this->admin)->get('/risalah?page=2')->getContent()));
    }

    public function test_panel_memuat_semua_bagian_dan_form_terisi(): void
    {
        $r = $this->risalah();
        $html = $this->actingAs($this->admin)->get("/viewRisalah/{$r->id}")->assertOk()->getContent();
        foreach (['Info rapat', 'Petugas', 'Hasil &amp; penyelesaian', 'Riwayat status', 'id="rd_unit"', 'id="rd_tgl" value="2026-11-20"',
            'id="rd_jam" step="300" value="09:00"', 'id="rd_tempat"', 'Ruang A', 'id="rd_perekam" multiple', 'id="lampiranFile"', 'id="rdpHapus"'] as $teks) {
            $this->assertStringContainsString($teks, $html, $teks);
        }
        $this->assertMatchesRegularExpression('/<option value="' . $this->arif->id . '" selected>Arif<\/option>/', $html);
        // unit lama di luar master tetap terpilih (tidak diganti unit pertama)
        $this->assertStringContainsString('<option value="" data-nama="Komite I" selected>Komite I (di luar data master)</option>', $html);
        $this->assertStringContainsString('Lanjut ke Perekaman', $html);
        $this->assertStringContainsString('api.whatsapp.com/send', $html);
    }

    public function test_tombol_status_mengikuti_aturan(): void
    {
        // tanpa perekam: tombol lanjut ditahan
        $r = $this->risalah([], []);
        $html = $this->actingAs($this->admin)->get("/viewRisalah/{$r->id}")->getContent();
        $this->assertMatchesRegularExpression('/class="btn rdp-lanjut" data-status="Perekaman"\s+disabled/', $html);
        $this->assertStringContainsString('Isi perekam dulu', $html);

        // Risalah Sementara -> Validasi hanya admin; bukan admin melihat "Menunggu validasi admin" & tanpa Hapus/Bagikan
        $r = $this->risalah(['jam' => '13:00']);
        $r->update(['status' => 'Risalah Sementara']);
        $html = $this->actingAs($this->arif)->get("/viewRisalah/{$r->id}")->getContent();
        $this->assertStringContainsString('Menunggu validasi admin', $html);
        $this->assertStringContainsString('Mundur ke Transkripsi', $html);
        $this->assertStringNotContainsString('id="rdpHapus"', $html);
        $this->assertStringNotContainsString('api.whatsapp.com', $html);
        $html = $this->actingAs($this->admin)->get("/viewRisalah/{$r->id}")->getContent();
        $this->assertMatchesRegularExpression('/data-status="Risalah Validasi"\s*>/', $html);

        // sudah Validasi
        $r->update(['status' => 'Risalah Validasi']);
        $this->actingAs($this->admin)->get("/viewRisalah/{$r->id}")->assertSee('Risalah tervalidasi');
    }

    public function test_simpan_per_bagian_lewat_endpoint_yang_sama(): void
    {
        $r = $this->risalah();
        $bani = $this->buat('Bani');
        // bagian petugas diubah, info rapat tetap (dikirim apa adanya dari panel)
        $this->actingAs($this->arif)->postJson("/storeRisalah/{$r->id}", [
            'id' => $r->id, 'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '09:00', 'tempat' => 'Ruang A',
            'rapat' => 'Rapat Pleno', 'agenda' => '<p>Agenda uji</p>', 'status' => 'Belum Terlaksana',
            'perekam' => [(string) $this->arif->id], 'transkrip' => [(string) $bani->id], 'editor' => [],
        ])->assertStatus(201);
        $r->refresh();
        $this->assertSame(['Bani', 'Ruang A', '<p>Agenda uji</p>'], [$r->transkrip, $r->tempat, $r->agenda]);
    }
}
