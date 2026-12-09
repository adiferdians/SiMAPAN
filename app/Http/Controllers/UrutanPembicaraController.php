<?php

namespace App\Http\Controllers;

use App\Models\AnggotaDpd;
use App\Models\Risalah;
use App\Models\UrutanPembicara;
use App\Models\UrutanPembicaraBaris;
use App\Services\DokumenUrutanPembicara;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Daftar urut pembicara per rapat. Dicatat oleh perekam yang bertugas (atau admin);
 * pengguna lain hanya melihat & mengunduh. Setiap perubahan langsung disimpan per baris
 * (dikenali lewat "kunci" dari browser, sehingga kiriman ulang tidak membuat baris ganda).
 */
class UrutanPembicaraController extends Controller
{
    /** Daftar rapat per tanggal (default hari ini) */
    public function index(Request $request)
    {
        $tgl = $this->tanggal($request->query('tgl'));
        $saya = Auth::user();
        $hanyaSaya = $request->boolean('saya');

        $rapat = Risalah::with(['petugas', 'urutanPembicara' => fn ($q) => $q->withCount('baris')])
            ->whereDate('tgl', $tgl)
            ->when($hanyaSaya, fn ($q) => $q->whereHas('petugas', fn ($p) => $p->where('peran', 'perekam')->where('anggota_id', $saya->id)))
            ->orderBy('jam')->get();

        return view('content.urutanPembicara.index', [
            'tgl'       => Carbon::parse($tgl),
            'rapat'     => $rapat,
            'hanyaSaya' => $hanyaSaya,
            'saya'      => $saya,
        ]);
    }

    /** Halaman pencatatan */
    public function show(Risalah $risalah)
    {
        $u = $risalah->urutanPembicara;

        return view('content.urutanPembicara.catat', [
            'r'      => $risalah,
            'u'      => $u,
            'kepala' => DokumenUrutanPembicara::kepala($risalah, $u),
            'data'   => $this->dataJson($risalah),
            'boleh'  => $risalah->bolehCatatPembicaraOleh(Auth::user()),
        ]);
    }

    public function data(Risalah $risalah): JsonResponse
    {
        return response()->json($this->dataJson($risalah));
    }

    public function simpanKepala(Request $request, Risalah $risalah): JsonResponse
    {
        $this->wajibPencatat($risalah);
        if ($error = $this->validateJson($request->all(), [
            'sifat_rapat'      => 'nullable|in:' . implode(',', UrutanPembicara::SIFAT),
            'waktu_mulai'      => ['nullable', 'regex:/^\d{1,2}[:.]\d{2}$/'],
            'waktu_selesai'    => ['nullable', 'regex:/^\d{1,2}[:.]\d{2}$/'],
            'sekretaris_rapat' => 'nullable|string|max:255',
            'pimpinan'         => 'nullable|array|max:30',
            'pimpinan.*'       => 'string|max:255',
            'kehadiran'        => 'nullable|array|max:200',
            'kehadiran.*'      => 'string|max:255',
        ])) {
            return $error;
        }

        $u = UrutanPembicara::firstOrCreate(['risalah_id' => $risalah->id]);
        $u->fill([
            'sifat_rapat'      => $request->sifat_rapat ?: 'Terbuka',
            'waktu_mulai'      => $this->jam($request->waktu_mulai),
            'waktu_selesai'    => $this->jam($request->waktu_selesai),
            'sekretaris_rapat' => trim((string) $request->sekretaris_rapat) ?: null,
            'pimpinan'         => $this->daftarOrang($request->input('pimpinan', [])),
            'kehadiran'        => $this->daftarOrang($request->input('kehadiran', [])),
            'diubah_oleh'      => Auth::user()->nama,
        ])->save();

        return $this->ok('Kepala rapat disimpan', ['diperbarui' => $u->updated_at->toIso8601String()]);
    }

    /**
     * Tambah atau ubah satu baris (dikenali dari kunci). Baris baru diletakkan setelah
     * baris "setelah" (kunci), atau di akhir bila kosong; "awal" = di posisi pertama.
     */
    public function simpanBaris(Request $request, Risalah $risalah): JsonResponse
    {
        $this->wajibPencatat($risalah);
        if ($error = $this->validateJson($request->all(), [
            'kunci'          => ['required', 'regex:/^[A-Za-z0-9_-]{6,40}$/'],
            'nama'           => 'required|string|max:500',
            'anggota_dpd_id' => 'nullable|integer|exists:anggota_dpds,id',
            'keterangan'     => 'nullable|string|max:255',
            'jam'            => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'setelah'        => ['nullable', 'regex:/^([A-Za-z0-9_-]{6,40}|awal)$/'],
        ], ['nama.required' => 'Nama pembicara tidak boleh kosong.'])) {
            return $error;
        }

        $baris = DB::transaction(function () use ($request, $risalah) {
            $u = UrutanPembicara::firstOrCreate(['risalah_id' => $risalah->id]);
            $data = [
                'nama'           => preg_replace('/\s+/u', ' ', trim($request->nama)),
                'anggota_dpd_id' => $request->anggota_dpd_id ?: null,
                'keterangan'     => trim((string) $request->keterangan) ?: null,
            ];
            $b = $u->baris()->where('kunci', $request->kunci)->first();
            if ($b) {
                $b->update($data);
            } else {
                $urut = $u->baris()->max('urut') + 1;
                if ($request->setelah === 'awal') {
                    $urut = 1;
                } elseif ($request->filled('setelah') && ($acuan = $u->baris()->where('kunci', $request->setelah)->first())) {
                    $urut = $acuan->urut + 1;
                }
                $u->baris()->where('urut', '>=', $urut)->increment('urut');
                $b = $u->baris()->create($data + [
                    'kunci' => $request->kunci,
                    'urut'  => $urut,
                    'jam'   => $request->jam ?: now()->format('H:i:s'),
                ]);
            }
            $u->forceFill(['diubah_oleh' => Auth::user()->nama])->touch();

            return $b->fresh();
        });

        return $this->ok('Baris disimpan', $this->barisJson($baris));
    }

    public function hapusBaris(Request $request, Risalah $risalah): JsonResponse
    {
        $this->wajibPencatat($risalah);
        $request->validate(['kunci' => ['required', 'regex:/^[A-Za-z0-9_-]{6,40}$/']]);
        $u = $risalah->urutanPembicara;
        if ($u) {
            $u->baris()->where('kunci', $request->kunci)->delete(); // sudah terhapus = tetap sukses
            $u->rapikanUrut();
            $u->forceFill(['diubah_oleh' => Auth::user()->nama])->touch();
        }

        return $this->ok('Baris dihapus');
    }

    /** Urutan baru (daftar kunci lengkap dari atas ke bawah) */
    public function urutkan(Request $request, Risalah $risalah): JsonResponse
    {
        $this->wajibPencatat($risalah);
        $request->validate(['kunci' => 'required|array|max:2000', 'kunci.*' => ['regex:/^[A-Za-z0-9_-]{6,40}$/']]);
        $u = $risalah->urutanPembicara;
        if ($u) {
            DB::transaction(function () use ($u, $request) {
                $posisi = array_flip(array_values($request->kunci));
                $sisa = count($posisi);
                foreach ($u->baris()->get(['id', 'kunci', 'urut']) as $b) {
                    $urut = isset($posisi[$b->kunci]) ? $posisi[$b->kunci] + 1 : ++$sisa; // baris tak dikenal ke bawah
                    if ($b->urut !== $urut) {
                        UrutanPembicaraBaris::whereKey($b->id)->update(['urut' => $urut]);
                    }
                }
            });
            $u->rapikanUrut();
            $u->forceFill(['diubah_oleh' => Auth::user()->nama])->touch();
        }

        return $this->ok('Urutan disimpan');
    }

    public function docx(Risalah $risalah)
    {
        $dok = new DokumenUrutanPembicara($risalah);
        $path = $dok->docx();

        return response()->download($path, $dok->namaFile('docx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /** PDF langsung bila dompdf terpasang; bila tidak, halaman siap-cetak (Simpan sebagai PDF) */
    public function pdf(Request $request, Risalah $risalah)
    {
        $dok = new DokumenUrutanPembicara($risalah);
        $html = $dok->html(! class_exists(\Dompdf\Dompdf::class));
        if (! class_exists(\Dompdf\Dompdf::class) || $request->boolean('cetak')) {
            return response($html);
        }
        $pdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'Helvetica']);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $dok->namaFile('pdf') . '"',
        ]);
    }

    // ===================================================================

    private function dataJson(Risalah $risalah): array
    {
        $u = $risalah->urutanPembicara()->with('baris')->first();
        $tgl = Carbon::parse($risalah->tgl)->toDateString();

        // narasumber (nama di luar master) hanya dari rapat pada hari yang sama
        $narasumber = UrutanPembicaraBaris::query()
            ->whereNull('anggota_dpd_id')
            ->whereHas('urutan.risalah', fn ($q) => $q->whereDate('tgl', $tgl))
            ->distinct()->orderBy('nama')->limit(200)->pluck('nama')->values();

        $dpd = AnggotaDpd::where('aktif', true)
            ->orWhereIn('id', collect($u?->pimpinan)->merge($u?->kehadiran ?? [])->pluck('id')->filter())
            ->orderBy('nama')->get(['id', 'nama', 'provinsi', 'keterangan']);

        return [
            'kepala' => [
                'sifat_rapat'      => $u->sifat_rapat ?? 'Terbuka',
                'waktu_mulai'      => $u?->waktu_mulai ? substr($u->waktu_mulai, 0, 5) : '',
                'waktu_selesai'    => $u?->waktu_selesai ? substr($u->waktu_selesai, 0, 5) : '',
                'sekretaris_rapat' => $u->sekretaris_rapat ?? '',
                'pimpinan'         => array_values($u->pimpinan ?? []),
                'kehadiran'        => array_values($u->kehadiran ?? []),
            ],
            'baris'      => $u ? $u->baris->map(fn ($b) => $this->barisJson($b))->values() : [],
            'dpd'        => $dpd,
            'narasumber' => $narasumber,
            'diperbarui' => $u?->updated_at?->toIso8601String(),
            'oleh'       => $u?->diubah_oleh,
        ];
    }

    private function barisJson(UrutanPembicaraBaris $b): array
    {
        return [
            'kunci'          => $b->kunci ?: 'id' . $b->id,
            'nama'           => $b->nama,
            'anggota_dpd_id' => $b->anggota_dpd_id,
            'keterangan'     => $b->keterangan,
            'jam'            => $b->jam ? substr($b->jam, 0, 5) : null,
        ];
    }

    /** ["12", "nama:SEKDA ..."] -> [{id, nama}] (ID dicocokkan ke master; teks bebas id=null) */
    private function daftarOrang(array $masukan): array
    {
        $ids = collect($masukan)->filter(fn ($v) => ctype_digit((string) $v))->map(fn ($v) => (int) $v);
        $master = AnggotaDpd::whereIn('id', $ids)->pluck('nama', 'id');
        $hasil = [];
        foreach ($masukan as $v) {
            $v = trim((string) $v);
            if (ctype_digit($v) && isset($master[(int) $v])) {
                $hasil[] = ['id' => (int) $v, 'nama' => $master[(int) $v]];
            } elseif (str_starts_with($v, 'nama:') && ($n = trim(substr($v, 5))) !== '') {
                $hasil[] = ['id' => null, 'nama' => mb_substr($n, 0, 255)];
            }
        }

        return collect($hasil)->unique(fn ($o) => $o['id'] ? 'id' . $o['id'] : 'n' . mb_strtolower($o['nama']))->values()->all();
    }

    private function jam(?string $v): ?string
    {
        return $v ? str_replace('.', ':', $v) . ':00' : null;
    }

    private function tanggal(?string $v): string
    {
        try {
            return $v ? Carbon::parse($v)->toDateString() : now()->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }

    private function wajibPencatat(Risalah $risalah): void
    {
        abort_unless($risalah->bolehCatatPembicaraOleh(Auth::user()), 403, 'Hanya perekam yang bertugas di rapat ini yang dapat mencatat urutan pembicara.');
    }
}
