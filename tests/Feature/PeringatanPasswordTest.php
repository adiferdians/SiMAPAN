<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Notifications\PasswordMasihNip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeringatanPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function anggota(string $password): Anggota
    {
        $id = DB::table('anggotas')->insertGetId([
            'nama' => 'Budi', 'nip' => '199001012020121001', 'telepon' => '0812', 'status' => 'aktif',
            'role' => 'user', 'jk' => 'Laki-laki', 'pangkat_golongan' => 'III/a', 'jabatan' => 'Pranata',
            'email' => 'budi@dpd.go.id', 'password' => Hash::make($password), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return Anggota::findOrFail($id);
    }

    public function test_login_dengan_password_nip_diberi_peringatan_tanpa_diblokir(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $budi = $this->anggota('199001012020121001');

        $this->postJson('/auth', ['email' => 'budi@dpd.go.id', 'password' => '199001012020121001'])
            ->assertOk()
            ->assertJson(['OUT_STAT' => true, 'PERINGATAN_PASSWORD' => true])
            ->assertSessionHas('peringatan_password', true);
        $this->assertSame(1, $budi->unreadNotifications()->where('type', PasswordMasihNip::class)->count());

        // Login ulang: tetap satu peringatan, tidak menumpuk
        $this->post('/logout');
        $this->postJson('/auth', ['email' => 'budi@dpd.go.id', 'password' => '199001012020121001'])->assertOk();
        $this->assertSame(1, $budi->unreadNotifications()->where('type', PasswordMasihNip::class)->count());

        // Setelah ganti password, peringatan hilang dan tidak muncul lagi
        $this->postJson('/kirimPassword', [
            'passwordLama' => '199001012020121001', 'passwordBaru' => 'rahasia123', 'passwordKonfirmasi' => 'rahasia123',
        ])->assertStatus(201);
        $this->assertSame(0, $budi->notifications()->where('type', PasswordMasihNip::class)->count());

        $this->post('/logout');
        $this->postJson('/auth', ['email' => 'budi@dpd.go.id', 'password' => 'rahasia123'])
            ->assertOk()
            ->assertJson(['PERINGATAN_PASSWORD' => false])
            ->assertSessionMissing('peringatan_password');
    }
}
