<?php

namespace Tests\Feature;

use App\Models\Anggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Test: role/status tidak bisa dinaikkan sendiri, sidebar memakai data terbaru,
 * logout lewat POST, dan batas percobaan login.
 */
class KeamananAkunTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;
    private Anggota $budi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        RateLimiter::clear('login');
        $this->admin = $this->buat(['nama' => 'Admin Risalah', 'email' => 'admin@dpd.go.id', 'role' => 'admin']);
        $this->budi = $this->buat(['nama' => 'Budi', 'email' => 'budi@dpd.go.id', 'jabatan' => 'Pranata Komputer']);
    }

    private function buat(array $attr): Anggota
    {
        $id = DB::table('anggotas')->insertGetId(array_merge([
            'nip' => (string) random_int(100000, 999999), 'telepon' => '0812', 'status' => 'aktif',
            'role' => 'anggota', 'jk' => 'L', 'pangkat_golongan' => 'III/a', 'jabatan' => 'Pranata',
            'password' => Hash::make('rahasia123'), 'created_at' => now(), 'updated_at' => now(),
        ], $attr));

        return Anggota::findOrFail($id);
    }

    private function payload(Anggota $a, array $ubah = []): array
    {
        return array_merge([
            'id' => $a->id, 'nama' => $a->nama, 'nip' => $a->nip, 'telepon' => $a->telepon,
            'email' => $a->email, 'jk' => $a->jk, 'jabatan' => $a->jabatan, 'pangkat' => 'III/a',
        ], $ubah);
    }

    public function test_user_tidak_bisa_menaikkan_role_atau_mengubah_status_sendiri(): void
    {
        $this->actingAs($this->budi)
            ->postJson("/storeAnggota/{$this->budi->id}", $this->payload($this->budi, ['nama' => 'Budi S', 'role' => 'admin', 'status' => 'nonaktif']))
            ->assertOk();
        $b = $this->budi->fresh();
        $this->assertSame(['Budi S', 'anggota', 'aktif'], [$b->nama, $b->role, $b->status]);
    }

    public function test_user_tidak_bisa_mengubah_atau_membuat_anggota_lain(): void
    {
        $this->actingAs($this->budi)
            ->postJson("/storeAnggota/{$this->admin->id}", $this->payload($this->admin, ['nama' => 'Dibajak', 'role' => 'anggota']))
            ->assertForbidden();
        $this->assertSame('Admin Risalah', $this->admin->fresh()->nama);

        $this->actingAs($this->budi)
            ->postJson('/storeAnggota', $this->payload($this->budi, ['id' => null, 'email' => 'baru@dpd.go.id', 'role' => 'admin', 'status' => 'aktif']))
            ->assertForbidden();
        $this->assertDatabaseMissing('anggotas', ['email' => 'baru@dpd.go.id']);

    }

    public function test_admin_tetap_bisa_mengatur_anggota_lain_tapi_tidak_mengunci_diri(): void
    {
        $this->actingAs($this->admin)
            ->postJson("/storeAnggota/{$this->budi->id}", $this->payload($this->budi, ['role' => 'admin', 'status' => 'nonaktif']))
            ->assertOk();
        $this->assertSame(['admin', 'nonaktif'], [$this->budi->fresh()->role, $this->budi->fresh()->status]);

        // Profil admin sendiri: tanpa role/status, tetap tersimpan dan role tidak berubah
        $this->actingAs($this->admin)
            ->postJson("/storeAnggota/{$this->admin->id}", $this->payload($this->admin, ['nama' => 'Admin Baru', 'role' => 'anggota']))
            ->assertOk();
        $this->assertSame(['Admin Baru', 'admin'], [$this->admin->fresh()->nama, $this->admin->fresh()->role]);
    }

    public function test_profil_role_status_hanya_baca_dan_sidebar_langsung_terbaru(): void
    {
        $this->actingAs($this->budi)->get('/profil')->assertOk()
            ->assertSee('name="role_lihat" value="admin" disabled', false)
            ->assertSee('name="status_lihat" value="nonaktif" disabled', false)
            ->assertDontSee('name="role" ', false)->assertDontSee('name="status" ', false);

        // Login lalu ubah profil: sidebar langsung menampilkan nama & jabatan baru tanpa login ulang
        $this->postJson('/auth', ['email' => 'budi@dpd.go.id', 'password' => 'rahasia123'])->assertOk();
        $this->postJson("/storeAnggota/{$this->budi->id}", $this->payload($this->budi, ['nama' => 'Budi Santoso', 'jabatan' => 'Pranata Ahli']))->assertOk();
        $this->app['auth']->forgetGuards(); // request baru = user dimuat ulang dari DB
        $this->get('/dashboard')->assertOk()->assertSee('Budi Santoso')->assertSee('Pranata Ahli');
    }

    public function test_logout_hanya_lewat_post(): void
    {
        $this->actingAs($this->budi);
        $this->get('/logout')->assertStatus(405);
        $this->assertAuthenticated();
        $this->post('/logout')->assertOk()->assertJson(['OUT_STAT' => true]);
        $this->assertGuest();
    }

    public function test_login_dibatasi_5_kali_per_menit_per_email(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/auth', ['email' => 'budi@dpd.go.id', 'password' => 'salah'])->assertStatus(401);
        }
        $this->postJson('/auth', ['email' => 'budi@dpd.go.id', 'password' => 'rahasia123'])
            ->assertStatus(429)->assertJson(['OUT_STAT' => false])
            ->assertJsonPath('MESSAGE', fn ($m) => str_contains($m, 'Terlalu banyak percobaan'));
        $this->assertGuest();

        // Email lain dari IP yang sama tidak ikut terblokir
        $this->postJson('/auth', ['email' => 'admin@dpd.go.id', 'password' => 'rahasia123'])->assertOk();
    }
}
