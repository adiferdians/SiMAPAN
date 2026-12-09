<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\CutiAnggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardStatTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->buat(['nama' => 'Admin', 'role' => 'admin']);
    }

    private function buat(array $a): Anggota
    {
        return Anggota::findOrFail(DB::table('anggotas')->insertGetId(array_merge([
            'nama' => 'P ' . uniqid(), 'nip' => (string) random_int(1e5, 1e6), 'telepon' => '0', 'status' => 'aktif', 'role' => 'anggota',
            'jk' => 'L', 'pangkat_golongan' => '-', 'jabatan' => '-', 'email' => uniqid() . '@t.id', 'password' => Hash::make('x'),
            'created_at' => now(), 'updated_at' => now(),
        ], $a)));
    }

    private function risalah(array $a): void
    {
        DB::table('risalahs')->insert(array_merge([
            'unit_kerja' => 'Komite I', 'tgl' => now()->toDateString(), 'jam' => '09:00', 'tempat' => 'R', 'perekam_1' => 'A',
            'rapat' => 'Rapat', 'agenda' => 'x', 'status' => 'Belum Terlaksana', 'masa_sidang' => '-', 'created_at' => now(), 'updated_at' => now(),
        ], $a));
    }

    public function test_statistik_dan_tampilan_kartu(): void
    {
        $sari = $this->buat(['nama' => 'Sari']);
        $this->buat(['nama' => 'Pensiun', 'status' => 'nonaktif']);
        CutiAnggota::create(['anggota_id' => $sari->id, 'mulai' => now()->subDay()->toDateString(), 'selesai' => now()->addDays(3)->toDateString()]);

        $this->risalah(['jam' => '00:01', 'unit_kerja' => 'Komite I']);
        $this->risalah(['jam' => '23:59', 'unit_kerja' => 'Komite IV']);
        $this->risalah(['tgl' => now()->subDays(3)->toDateString(), 'status' => 'Perekaman']);
        $this->risalah(['tgl' => now()->subDays(3)->toDateString(), 'status' => 'Transkripsi']);
        $this->risalah(['tgl' => now()->subDays(3)->toDateString(), 'status' => 'Transkripsi']);
        // rapat lama, baru divalidasi -> terhitung; rapat baru, divalidasi 2 bulan lalu (tidak mungkin, uji batas) -> tidak
        $this->risalah(['tgl' => now()->subDays(70)->toDateString(), 'status' => 'Risalah Validasi', 'tgl_validasi' => now()->subDays(2)->toDateString()]);
        $this->risalah(['tgl' => now()->subDays(10)->toDateString(), 'status' => 'Risalah Validasi', 'tgl_validasi' => now()->subDays(40)->toDateString()]);
        $this->risalah(['tgl' => now()->subDays(5)->toDateString(), 'status' => 'Risalah Validasi', 'tgl_validasi' => null]); // data lama

        $res = $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertViewHas('cuti', 1)->assertViewHas('anggota', 2) // nonaktif tidak dihitung
            ->assertViewHas('akanDatang', 2)->assertViewHas('dalamProses', 3)->assertViewHas('selesai', 2);

        $res->assertSee('Cuti &amp; Dinas Luar Hari Ini', false)->assertDontSee('Karyawan')
            ->assertSee('Sari')->assertSee('Risalah Tervalidasi')
            ->assertSee('Berikutnya 23.59 · Komite IV')
            ->assertSee('Perekaman 1')->assertSee('Transkripsi 2')->assertSee('Sementara 0')
            ->assertSee('data-href="/risalah?status=Risalah+Validasi"', false)
            ->assertSee('href="/risalah?status=Transkripsi"', false);
    }

    public function test_tanpa_rapat_hari_ini(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('Tidak ada rapat terjadwal')->assertDontSee('Lihat nama');
    }
}
