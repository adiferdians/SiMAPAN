<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\CutiAnggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Perekam / transkrip / editor / validator boleh lebih dari satu orang.
 */
class PetugasMultiTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->admin = $this->buat('Admin Risalah', 'admin');
        foreach (['Arif', 'Bani', 'Citra', 'Dewi', 'Eka'] as $n) {
            $this->p[$n] = $this->buat($n);
        }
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

    private function id(string ...$nama): array
    {
        return array_map(fn ($n) => (string) $this->p[$n]->id, $nama);
    }

    private function kirim(array $ubah = [], ?int $id = null)
    {
        return $this->actingAs($this->admin)->postJson($id ? "/storeRisalah/{$id}" : '/storeRisalah', array_merge([
            'id' => $id, 'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '09:00', 'tempat' => 'Ruang A',
            'rapat' => 'Rapat Pleno', 'agenda' => '<p>x</p>',
            'perekam' => $this->id('Arif', 'Bani', 'Citra'), 'transkrip' => $this->id('Dewi', 'Eka'), 'editor' => [],
        ], $ubah));
    }

    public function test_simpan_banyak_petugas_dan_ringkasan_kolom(): void
    {
        $this->kirim()->assertStatus(201);
        $r = Risalah::firstOrFail();

        $this->assertSame(['Arif', 'Bani', 'Citra'], $r->petugasPeran('perekam')->pluck('nama')->all());
        $this->assertSame(['Dewi', 'Eka'], $r->petugasPeran('transkrip')->pluck('nama')->all());
        $this->assertSame(['Arif', 'Bani, Citra', 'Dewi, Eka', null], [$r->perekam_1, $r->perekam_2, $r->transkrip, $r->editor]);
        $this->assertSame([$this->p['Arif']->id, $this->p['Bani']->id], [$r->perekam_1_id, $r->perekam_2_id]);

        // ubah: perekam dikurangi, editor ditambah, duplikat diabaikan
        $this->kirim(['perekam' => $this->id('Citra', 'Citra'), 'editor' => $this->id('Arif', 'Eka')], $r->id)->assertStatus(201);
        $r->refresh();
        $this->assertSame(['Citra'], $r->petugasPeran('perekam')->pluck('nama')->all());
        $this->assertSame(['Citra', null, 'Arif, Eka'], [$r->perekam_1, $r->perekam_2, $r->editor]);

        // nama pegawai diganti -> ringkasan ikut
        $this->p['Eka']->update(['nama' => 'Eka Putri']);
        $this->assertSame('Arif, Eka Putri', $r->fresh()->editor);
    }

    public function test_perekam_opsional_saat_input_pertama_wajib_saat_ubah(): void
    {
        $this->kirim(['perekam' => ['99999']])->assertStatus(422);
        $this->kirim(['perekam' => ['<script>']])->assertStatus(422);
        $this->assertSame(0, Risalah::count());

        // input pertama tanpa perekam -> tersimpan, kolom ringkasan '-'
        $this->kirim(['perekam' => [], 'transkrip' => []])->assertStatus(201);
        $r = Risalah::firstOrFail();
        $this->assertSame(['-', null, 0], [$r->perekam_1, $r->perekam_1_id, $r->petugasPeran('perekam')->count()]);

        // ubah, status masih Belum Terlaksana -> perekam tetap boleh kosong
        $this->kirim(['perekam' => [], 'transkrip' => [], 'status' => 'Belum Terlaksana', 'jam' => '10:00'], $r->id)->assertStatus(201);

        // ubah status lewat tabel ke Perekaman tanpa perekam -> ditolak; status asal-asalan ditolak
        $this->actingAs($this->admin)->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Perekaman'])->assertStatus(422)
            ->assertJsonPath('message', 'Isi perekam terlebih dahulu (menu Ubah) sebelum status diubah ke Perekaman.');
        $this->actingAs($this->admin)->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Ngawur'])->assertStatus(422);
        $this->assertSame('Belum Terlaksana', $r->fresh()->status);

        // isi perekam -> status bisa naik; setelah itu perekam wajib saat ubah
        $this->kirim(['perekam' => $this->id('Arif'), 'transkrip' => [], 'status' => 'Belum Terlaksana'], $r->id)->assertStatus(201);
        $this->actingAs($this->admin)->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Perekaman'])->assertStatus(201);
        $this->kirim(['perekam' => [], 'transkrip' => [], 'status' => 'Perekaman'], $r->id)->assertStatus(422)
            ->assertJsonFragment(['messages' => 'Perekam wajib diisi minimal 1 orang bila status sudah Perekaman.']);
        $this->assertSame('Arif', $r->fresh()->perekam_1);

        // input baru langsung dengan status lanjut tanpa perekam -> ditolak
        $this->kirim(['perekam' => [], 'transkrip' => [], 'status' => 'Transkripsi', 'jam' => '15:00'])->assertStatus(422);
    }

    public function test_tanda_wajib_perekam_mengikuti_status(): void
    {
        $this->actingAs($this->admin)->get('/createRisalah')->assertOk()
            ->assertSee('Pilih perekam (boleh menyusul)')->assertDontSee('<label for="perekam_cari">Perekam <b>*</b>', false);
        $this->kirim()->assertStatus(201);
        $r = Risalah::firstOrFail();
        $this->actingAs($this->admin)->get('/editRisalah/' . $r->id)->assertOk()->assertSee('Pilih perekam (boleh menyusul)');
        $r->update(['status' => 'Perekaman']);
        $this->actingAs($this->admin)->get('/editRisalah/' . $r->id)->assertOk()
            ->assertSee('<label for="perekam_cari">Perekam <b>*</b>', false);
    }

    public function test_bentrok_dan_cuti_dicek_untuk_setiap_orang(): void
    {
        $this->kirim()->assertStatus(201);
        // Citra juga merekam di jam berdekatan -> bentrok
        $res = $this->kirim(['tempat' => 'Ruang B', 'jam' => '09:30', 'perekam' => $this->id('Citra'), 'transkrip' => []]);
        $res->assertStatus(409);
        $this->assertStringContainsString('Citra sudah bertugas merekam', $res->json('messages'));

        CutiAnggota::create(['anggota_id' => $this->p['Eka']->id, 'mulai' => '2026-11-21', 'selesai' => '2026-11-21']);
        $res = $this->kirim(['tgl' => '2026-11-21', 'perekam' => $this->id('Arif'), 'transkrip' => $this->id('Dewi', 'Eka')]);
        $res->assertStatus(409);
        $this->assertStringContainsString('Eka sedang cuti', $res->json('messages'));
    }

    public function test_kinerja_menghitung_semua_orang_dan_durasi_transkrip_dibagi_rata(): void
    {
        $this->kirim()->assertStatus(201);
        Risalah::first()->update(['durasi_menit' => 125]);

        $data = collect($this->actingAs($this->admin)->getJson('/dashboard/beban-kerja')->assertOk()->json('data'));
        $this->assertSame(1, $data->firstWhere('nama', 'Citra')['perekam']);
        $this->assertSame(1, $data->firstWhere('nama', 'Dewi')['transkrip']);
        $this->assertSame(63, $data->firstWhere('nama', 'Dewi')['menit_transkrip']); // 125 / 2 = 62.5 -> 63
        $this->assertSame(0, $data->firstWhere('nama', 'Arif')['menit_transkrip']);
    }

    public function test_validator_multi_otomatis_dan_manual(): void
    {
        $this->kirim()->assertStatus(201);
        $r = Risalah::firstOrFail();
        $this->p['Arif']->update(['role' => 'admin']); // validasi hanya oleh admin
        $this->actingAs($this->p['Arif'])->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Risalah Validasi'])->assertStatus(201);
        $this->assertSame(['Arif'], $r->fresh()->petugasPeran('validator')->pluck('nama')->all());

        // ditambah manual: Arif + Bani; lalu admin ubah status lagi ke Validasi tidak menghapus
        $this->actingAs($this->p['Arif'])->postJson("/risalah/{$r->id}/penyelesaian", ['validator' => $this->id('Arif', 'Bani')])->assertOk();
        $this->assertSame('Arif, Bani', $r->fresh()->validator);

        // status mundur -> validator dikosongkan
        $this->actingAs($this->admin)->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Risalah Sementara'])->assertStatus(201);
        $this->assertSame([], $r->fresh()->petugasPeran('validator')->all());

        // tampil di detail sebagai picker multi
        $this->actingAs($this->admin)->postJson("/risalah/changeStatus/{$r->id}", ['status' => 'Risalah Validasi'])->assertStatus(201);
        $this->actingAs($this->admin)->get("/viewRisalah/{$r->id}")->assertOk()->assertSee('id="rpValidator" multiple', false);
    }

    public function test_form_memuat_pilihan_terpilih_dan_nama_teks_lama(): void
    {
        $this->kirim()->assertStatus(201);
        $r = Risalah::firstOrFail();
        $r->aturPetugas('editor', [['id' => null, 'nama' => 'Barengan']]);

        $html = $this->actingAs($this->admin)->get("/editRisalah/{$r->id}")->assertOk()->getContent();
        $this->assertStringContainsString('<select id="perekam" multiple', $html);
        $this->assertMatchesRegularExpression('/<option value="' . $this->p['Bani']->id . '" selected>Bani<\/option>/', $html);
        $this->assertStringContainsString('value="nama:Barengan" selected', $html);
    }

    public function test_migrasi_memecah_teks_lama_menjadi_beberapa_petugas(): void
    {
        $id = DB::table('risalahs')->insertGetId([
            'unit_kerja' => 'Komite I', 'tgl' => '2026-11-20', 'jam' => '09:00', 'tempat' => 'R', 'rapat' => 'X', 'agenda' => 'x',
            'status' => 'Risalah Validasi', 'masa_sidang' => '-', 'created_at' => now(), 'updated_at' => now(),
            'perekam_1' => 'Arif', 'perekam_1_id' => $this->p['Arif']->id, 'perekam_2' => 'Bani',
            'transkrip' => 'Barengan', 'editor' => 'Citra, Dewi & Zaki', 'editor_id' => $this->p['Citra']->id, 'validator' => 'Eka',
        ]);
        DB::table('risalah_petugas')->delete();

        (require database_path('migrations/2026_12_01_000014_create_risalah_petugas_table.php'))->up();

        $r = Risalah::findOrFail($id);
        $this->assertSame(['Arif', 'Bani'], $r->petugasPeran('perekam')->pluck('nama')->all());
        $this->assertSame($this->p['Bani']->id, $r->petugasPeran('perekam')[1]->anggota_id, 'nama tanpa ID dicocokkan');
        $this->assertSame([['Barengan', null]], $r->petugasPeran('transkrip')->map(fn ($p) => [$p->nama, $p->anggota_id])->all());
        $this->assertSame(['Citra', 'Dewi', 'Zaki'], $r->petugasPeran('editor')->pluck('nama')->all());
        $this->assertNull($r->petugasPeran('editor')[2]->anggota_id, 'tidak ditemukan = teks');
        $this->assertSame([$this->p['Eka']->id], $r->petugasPeran('validator')->pluck('anggota_id')->all());
    }
}
