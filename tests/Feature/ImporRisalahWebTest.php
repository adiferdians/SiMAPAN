<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\RisalahStatusLog;
use App\Models\UnitKerja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImporRisalahWebTest extends TestCase
{
    use RefreshDatabase;

    private string $file;
    private Anggota $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        foreach (['Arif Munandar', 'Oktavian Amar Maruf', 'Vica Ashary Damayanti', 'Fajar Nugroho', 'Fajar Setiawan'] as $i => $n) {
            DB::table('anggotas')->insert(['nama' => $n, 'nip' => "9{$i}", 'telepon' => '0', 'status' => 'aktif', 'role' => 'anggota', 'jk' => 'L',
                'pangkat_golongan' => '-', 'jabatan' => '-', 'email' => "x{$i}@t.id", 'password' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->admin = Anggota::forceCreate(['nama' => 'Admin Uji', 'nip' => '1', 'telepon' => '0', 'status' => 'aktif', 'role' => 'admin', 'jk' => 'L',
            'pangkat_golongan' => '-', 'jabatan' => '-', 'email' => 'admin@t.id', 'password' => bcrypt('x')]);
        UnitKerja::create(['nama' => 'Komite I', 'deskripsi' => '-']);
        MasaSidang::create(['nama' => 'MS II', 'start_date' => '2026-11-01', 'end_date' => '2026-12-15', 'tahun_sidang' => '2026/2027']);

        $judul = ['No', 'Unit kerja', 'Hari', 'Tanggal', 'Waktu (WIB)', 'Tempat', 'Perekam 1', 'Perekam 2', 'Transkrip', 'Editor', 'Rapat', 'Agenda',
            'Progress Transkrip & Risalah', 'Keterangan Hasil', 'Tanggal Selesai ', null, 'Validasi', 'Durasi Rapat (Menit)'];
        $tgl = fn ($d) => ExcelDate::PHPToExcel(new \DateTime($d));
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->fromArray([
            $judul,
            [1, 'Komite I', 'Senin', $tgl('2026-11-02'), '10.00', 'Fakultas Hukum UPN', 'Arif', null, 'Arif', 'Vica', 'Rapat', 'Sesi I', 'Transcript Ok', 'Risalah OK', null, null, 'Vica', 60],
            [2, 'BK', 'Senin', $tgl('2026-11-02'), '13.00', 'R. Kutai', 'Ovan', null, 'Fajar', null, 'Sidang Etik', 'Sesi II', null, null, null, null, null, null],
            // perekam digabung (merge) dengan baris di atas
            [3, 'BK', 'Senin', $tgl('2026-11-02'), '14.00', 'R. Kutai', null, null, null, null, 'Sidang Etik', 'Sesi III', null, null, null, null, null, null],
        ], null, 'A1', true);
        $sh->mergeCells('G3:G4');
        $this->file = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new Xlsx($ss))->save($this->file);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    private function unggah(): UploadedFile
    {
        return new UploadedFile($this->file, 'rekap.xlsx', null, null, true);
    }

    public function test_hanya_admin(): void
    {
        $anggota = Anggota::where('nama', 'Arif Munandar')->first();
        $this->actingAs($anggota)->get('/imporRisalah')->assertForbidden();
        $this->actingAs($anggota)->post('/risalah/impor/pratinjau', ['file' => $this->unggah()])->assertForbidden();
        $this->actingAs($anggota)->get('/risalah')->assertOk()->assertDontSee('id="imporRisalah"', false);
        $this->actingAs($this->admin)->get('/risalah')->assertOk()->assertSee('id="imporRisalah"', false);
        $this->actingAs($this->admin)->get('/imporRisalah')->assertOk()->assertSee('impZona', false);
    }

    public function test_tolak_bukan_xlsx(): void
    {
        $this->actingAs($this->admin)->postJson('/risalah/impor/pratinjau', ['file' => UploadedFile::fake()->create('a.csv', 1)])
            ->assertStatus(422)->assertJsonPath('message', 'File harus berformat .xlsx.');
    }

    public function test_pratinjau_pemetaan_lalu_simpan(): void
    {
        $r = $this->actingAs($this->admin)->post('/risalah/impor/pratinjau', ['file' => $this->unggah()])->assertOk();
        $this->assertSame(0, Risalah::count(), 'pratinjau tidak menyimpan');
        $token = $r->json('token');
        $this->assertSame(['Ovan', 'Ovan'], collect($r->json('baris'))->slice(1)->pluck('perekam.teks')->values()->all(), 'sel gabung terisi');
        $fajar = collect($r->json('nama'))->firstWhere('panggilan', 'Fajar');
        $this->assertNull($fajar['id']);
        $this->assertSame(['Fajar Nugroho', 'Fajar Setiawan'], $fajar['ambigu']);
        $this->assertSame(['BK'], $r->json('master.unit'));
        $this->assertSame(['Fakultas Hukum UPN', 'R. Kutai'], $r->json('master.ruang'));

        // pilih Fajar Setiawan dari dropdown -> pratinjau ulang memakai token
        $idFajar = Anggota::where('nama', 'Fajar Setiawan')->value('id');
        $r2 = $this->actingAs($this->admin)->post('/risalah/impor/pratinjau', ['token' => $token, 'peta' => ['Fajar' => $idFajar]])->assertOk();
        $this->assertSame($idFajar, collect($r2->json('nama'))->firstWhere('panggilan', 'Fajar')['id']);

        $this->actingAs($this->admin)->postJson('/risalah/impor/simpan', ['token' => $token, 'peta' => ['Fajar' => $idFajar]])
            ->assertOk()->assertJson(['dibuat' => 3, 'duplikat' => 0, 'unit_baru' => ['BK']]);
        $this->assertSame([], Storage::disk('local')->files('impor-risalah'), 'file unggahan dihapus');

        $b = Risalah::where('agenda', '<p>Sesi II</p>')->firstOrFail();
        $this->assertSame(['Fajar Setiawan', $idFajar, null, 'R. Kutai'], [$b->transkrip, $b->transkrip_id, $b->ruang_rapat_id, $b->tempat]);
        $c = Risalah::where('agenda', '<p>Sesi III</p>')->firstOrFail();
        $this->assertSame('Ovan', $c->perekam_1);
        $log = RisalahStatusLog::where('risalah_id', $c->id)->first();
        $this->assertSame([$this->admin->id, 'Admin Uji (impor Excel)'], [$log->anggota_id, $log->nama_pengubah]);

        // unggah file yang sama lagi -> semua ditandai sudah ada
        $r3 = $this->actingAs($this->admin)->post('/risalah/impor/pratinjau', ['file' => $this->unggah()])->assertOk();
        $this->assertSame([true, true, true], array_column($r3->json('baris'), 'duplikat'));
    }

    public function test_token_tidak_valid(): void
    {
        $this->actingAs($this->admin)->postJson('/risalah/impor/simpan', ['token' => str_repeat('a', 40)])
            ->assertStatus(422)->assertJsonPath('message', 'File unggahan sudah tidak tersedia. Unggah ulang.');
        $this->actingAs($this->admin)->postJson('/risalah/impor/simpan', ['token' => '../../.env'])->assertStatus(422);
    }
}
