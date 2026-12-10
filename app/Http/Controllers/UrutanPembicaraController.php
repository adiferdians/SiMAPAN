<?php

namespace App\Http\Controllers;

use App\Models\AlatKelengkapan;
use App\Models\Anggota;
use App\Models\AnggotaDpd;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\UrutanPembicara;
use App\Models\UrutanPembicaraBaris;
use App\Services\DokumenUrutanPembicara;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Daftar urut pembicara sebagai dokumen mandiri. Menu langsung membuka dokumen baru yang kosong;
 * kepala rapat bisa diambil dari risalah (opsional, untuk rapat dadakan boleh diketik sendiri).
 * Dokumen dikenali dari "kunci" buatan browser, sehingga dokumen baru tersimpan walau sempat offline.
 * Ubah: pembuat, perekam rapat yang ditautkan, atau admin. Lainnya hanya melihat & mengunduh.
 */
class UrutanPembicaraController extends Controller
{
    private const POLA_KUNCI = '/^[A-Za-z0-9_-]{8,40}$/';

    /** Dokumen baru (kosong) */
    public function baru()
    {
        return $this->editor(new UrutanPembicara(['kunci' => 'd' . Str::lower(Str::random(20)), 'sifat_rapat' => 'Terbuka']));
    }

    public function show(string $kunci)
    {
        // dokumen yang belum sempat tersimpan (antrean masih di browser) dibuka sebagai dokumen baru berkunci sama
        $u = UrutanPembicara::where('kunci', $kunci)->first();
        if (! $u && UrutanPembicara::onlyTrashed()->where('kunci', $kunci)->exists()) {
            return redirect('/urutan-pembicara/dokumen')->with('up_pesan', 'Dokumen itu sudah dihapus (lihat Data Terhapus).');
        }
        $u ??= new UrutanPembicara(['kunci' => $kunci, 'sifat_rapat' => 'Terbuka']);

        return $this->editor($u);
    }

    /** Daftar dokumen sebelumnya */
    public function daftar(Request $request)
    {
        $saya = Auth::user();
        $cari = trim((string) $request->query('cari', ''));
        $tgl = $request->query('tgl');

        $dok = UrutanPembicara::query()->with(['pembuat:id,nama', 'risalah.petugas'])->withCount('baris')
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama_rapat', 'like', "%{$cari}%")->orWhere('tempat', 'like', "%{$cari}%")->orWhere('acara', 'like', "%{$cari}%")))
            ->when($tgl, fn ($q) => $q->whereDate('tgl', $tgl))
            ->when($request->boolean('saya'), fn ($q) => $q->where(fn ($w) => $w->where('dibuat_oleh_id', $saya->id)
                ->orWhereHas('risalah.petugas', fn ($p) => $p->where('peran', 'perekam')->where('anggota_id', $saya->id))
                ->orWhereJsonContains('perekam_list', ['id' => $saya->id])))
            ->orderByDesc('tgl')->orderByDesc('updated_at')
            ->paginate(20)->withQueryString();

        return view('content.urutanPembicara.daftar', ['dok' => $dok, 'cari' => $cari, 'tgl' => $tgl, 'hanyaSaya' => $request->boolean('saya'), 'saya' => $saya]);
    }

    /** Pilihan rapat untuk "Ambil dari risalah" */
    public function rapat(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $tgl = $this->tanggal($request->query('tgl'));

        // tanpa kata kunci: rapat pada tanggal terpilih; dengan kata kunci: semua tanggal, terbaru dulu
        $rapat = Risalah::with(['petugas', 'urutanPembicara:id,risalah_id,kunci'])
            ->when($q === '', fn ($w) => $w->whereDate('tgl', $tgl)->orderBy('jam'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('rapat', 'like', "%{$q}%")->orWhere('unit_kerja', 'like', "%{$q}%")->orWhere('tempat', 'like', "%{$q}%"))
                ->orderByDesc('tgl')->orderBy('jam'))
            ->limit(30)->get();

        return response()->json($rapat->map(fn ($r) => [
            'id'       => $r->id,
            'tgl'      => Carbon::parse($r->tgl)->locale('id')->isoFormat('ddd, D MMM YYYY'),
            'jam'      => substr((string) $r->jam, 0, 5),
            'rapat'    => $r->rapat,
            'unit'     => $r->unit_kerja,
            'tempat'   => $r->tempat,
            'perekam'  => $r->petugasPeran('perekam')->pluck('nama')->implode(', '),
            'dokumen'  => $r->urutanPembicara?->kunci,
        ])->values());
    }

    public function data(string $kunci): JsonResponse
    {
        return response()->json($this->dataJson($this->dokumen($kunci)));
    }

    /** Saran narasumber (nama di luar master) dari dokumen lain pada tanggal yang sama */
    public function narasumber(Request $request): JsonResponse
    {
        return response()->json($this->saranNarasumber($request->query('tgl')));
    }

    public function simpanKepala(Request $request, string $kunci): JsonResponse
    {
        $u = $this->dokumenUntukUbah($kunci);
        if ($error = $this->validateJson($request->all(), [
            'nama_rapat'       => 'nullable|string|max:255',
            'tahun_sidang'     => 'nullable|string|max:20',
            'masa_persidangan' => 'nullable|string|max:60',
            'jenis_rapat'      => 'nullable|string|max:255',
            'sifat_rapat'      => 'nullable|in:' . implode(',', UrutanPembicara::SIFAT),
            'tgl'              => 'nullable|date',
            'tempat'           => 'nullable|string|max:255',
            'waktu_mulai'      => ['nullable', 'regex:/^\d{1,2}[:.]\d{2}$/'],
            'waktu_selesai'    => ['nullable', 'regex:/^\d{1,2}[:.]\d{2}$/'],
            'acara'            => 'nullable|string|max:5000',
            'sekretaris_rapat' => 'nullable|string|max:255',
            'perekam'          => 'nullable|array|max:10',
            'ketua_rapat'      => 'nullable|array',
            'keterangan_tetap' => 'nullable|array|max:300',
            'pimpinan'         => 'nullable|array|max:30',
            'kehadiran'        => 'nullable|array|max:200',
        ])) {
            return $error;
        }

        $teks = fn ($k) => trim((string) $request->input($k)) ?: null;
        $isi = [
            'nama_rapat'       => $teks('nama_rapat'),
            'tahun_sidang'     => $teks('tahun_sidang'),
            'masa_persidangan' => $teks('masa_persidangan'),
            'jenis_rapat'      => $teks('jenis_rapat'),
            'sifat_rapat'      => $request->sifat_rapat ?: 'Terbuka',
            'tgl'              => $request->tgl ?: null,
            'tempat'           => $teks('tempat'),
            'waktu_mulai'      => $this->jam($request->waktu_mulai),
            'waktu_selesai'    => $this->jam($request->waktu_selesai),
            'acara'            => $teks('acara'),
            'sekretaris_rapat' => $teks('sekretaris_rapat'),
            'pimpinan'         => $this->daftarOrang((array) $request->input('pimpinan', [])),
            'kehadiran'        => $this->daftarOrang((array) $request->input('kehadiran', []), true),
        ];
        if ($request->has('ketua_rapat')) {
            $isi['ketua_rapat'] = $this->daftarOrang(array_filter([(array) $request->input('ketua_rapat')], fn ($v) => ! empty($v['nama']) || ! empty($v['id'])))[0] ?? null;
        }
        if ($request->has('keterangan_tetap')) {
            $isi['keterangan_tetap'] = collect((array) $request->input('keterangan_tetap'))
                ->map(fn ($t) => is_array($t) ? ['id' => isset($t['id']) && ctype_digit((string) $t['id']) ? (int) $t['id'] : null,
                    'nama' => mb_substr(trim((string) ($t['nama'] ?? '')), 0, 255), 'keterangan' => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($t['keterangan'] ?? ''))), 0, 255)] : null)
                ->filter(fn ($t) => $t && $t['keterangan'] !== '' && ($t['id'] || $t['nama'] !== ''))
                ->unique(fn ($t) => UrutanPembicara::kunciOrang($t['id'], $t['nama']))->values()->all();
        }
        if ($request->has('perekam')) {
            $perekam = $this->daftarPegawai((array) $request->input('perekam', []));
            $isi['perekam_list'] = $perekam;
            $isi['perekam'] = collect($perekam)->pluck('nama')->implode(', ') ?: null;
            $request->merge(['perekam_list' => true]);
        }
        // hanya kolom yang dikirim yang diubah
        $u->fill(array_intersect_key($isi, $request->all()) + ['diubah_oleh' => Auth::user()->nama])->save();

        return $this->ok('Kepala rapat disimpan', ['diperbarui' => $u->updated_at->toIso8601String()]);
    }

    /** Tautkan ke risalah & salin kepala rapatnya (pimpinan, kehadiran, sekretaris, sifat, jam selesai tetap) */
    public function ambilRisalah(Request $request, string $kunci): JsonResponse
    {
        $request->validate(['risalah_id' => 'required|integer|exists:risalahs,id']);
        $u = $this->dokumenUntukUbah($kunci);
        $r = Risalah::findOrFail($request->risalah_id);
        $lain = UrutanPembicara::where('risalah_id', $r->id)->where('kunci', '!=', $u->kunci)->value('kunci');
        if ($lain) {
            return response()->json(['success' => false, 'dokumen' => $lain, 'messages' => 'Rapat ini sudah punya daftar urut pembicara.'], 409);
        }

        $salin = DokumenUrutanPembicara::dariRisalah($r);
        if (! $salin['perekam_list']) {
            unset($salin['perekam_list'], $salin['perekam']); // risalah belum punya perekam: perekam dokumen tetap
        }
        $u->fill($salin + ['risalah_id' => $r->id, 'diubah_oleh' => Auth::user()->nama]);
        $u->waktu_mulai = $this->jam($u->waktu_mulai);
        // pimpinan masih kosong → isi Ketua & Wakil alkel penyelenggara (otomatis tercatat hadir)
        if (! $u->pimpinan && ($alkel = $this->alkelRisalah($r))) {
            $pimpinan = collect($alkel->susunan($u->tahun_sidang)['anggota'])->where('jabatan', '!=', 'Anggota')
                ->map(fn ($a) => ['id' => $a['id'], 'nama' => $a['nama']])->values();
            if ($pimpinan->isNotEmpty()) {
                $u->pimpinan = $pimpinan->all();
                $u->kehadiran = collect($u->kehadiran ?? [])->concat($pimpinan)->unique(fn ($o) => $o['id'] ?? 'nama:' . mb_strtolower($o['nama']))->values()->all();
            }
        }
        $u->save();

        return response()->json($this->dataJson($u->fresh()));
    }

    /**
     * Tambah atau ubah satu baris (dikenali dari kunci). Baris baru diletakkan setelah
     * baris "setelah" (kunci), atau di akhir bila kosong; "awal" = di posisi pertama.
     */
    public function simpanBaris(Request $request, string $kunci): JsonResponse
    {
        $u = $this->dokumenUntukUbah($kunci);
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

        $baris = DB::transaction(function () use ($request, $u) {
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
                $b = $u->baris()->create($data + ['kunci' => $request->kunci, 'urut' => $urut, 'jam' => $request->jam ?: now()->format('H:i:s')]);
            }
            $u->forceFill(['diubah_oleh' => Auth::user()->nama])->touch();

            return $b->fresh();
        });

        return $this->ok('Baris disimpan', $this->barisJson($baris));
    }

    public function hapusBaris(Request $request, string $kunci): JsonResponse
    {
        $u = $this->dokumenUntukUbah($kunci);
        $request->validate(['kunci' => ['required', 'regex:/^[A-Za-z0-9_-]{6,40}$/']]);
        $u->baris()->where('kunci', $request->kunci)->delete(); // sudah terhapus = tetap sukses
        $u->rapikanUrut();
        $u->forceFill(['diubah_oleh' => Auth::user()->nama])->touch();

        return $this->ok('Baris dihapus');
    }

    /** Urutan baru (daftar kunci lengkap dari atas ke bawah) */
    public function urutkan(Request $request, string $kunci): JsonResponse
    {
        $u = $this->dokumenUntukUbah($kunci);
        $request->validate(['kunci' => 'required|array|max:2000', 'kunci.*' => ['regex:/^[A-Za-z0-9_-]{6,40}$/']]);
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

        return $this->ok('Urutan disimpan');
    }

    public function hapus(string $kunci): JsonResponse
    {
        $u = $this->dokumen($kunci);
        abort_unless($u->bolehUbahOleh(Auth::user()), 403, 'Anda tidak dapat menghapus dokumen ini.');
        $u->hapusOleh(Auth::user()->nama);

        return $this->ok('Dokumen dipindah ke Data Terhapus');
    }

    public function docx(string $kunci)
    {
        $dok = new DokumenUrutanPembicara($this->dokumen($kunci));

        return response()->download($dok->docx(), $dok->namaFile('docx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /** PDF langsung bila dompdf terpasang; bila tidak, halaman siap-cetak (Simpan sebagai PDF) */
    public function pdf(Request $request, string $kunci)
    {
        $dok = new DokumenUrutanPembicara($this->dokumen($kunci));
        $adaDompdf = class_exists(\Dompdf\Dompdf::class);
        $html = $dok->html(! $adaDompdf || $request->boolean('cetak'));
        if (! $adaDompdf || $request->boolean('cetak')) {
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

    private function editor(UrutanPembicara $u)
    {
        return view('content.urutanPembicara.catat', [
            'u'     => $u,
            'data'  => $this->dataJson($u),
            'boleh' => $u->bolehUbahOleh(Auth::user()),
        ]);
    }

    private function dokumen(string $kunci): UrutanPembicara
    {
        abort_unless(preg_match(self::POLA_KUNCI, $kunci), 404);

        return UrutanPembicara::where('kunci', $kunci)->firstOrFail();
    }

    /** Dokumen untuk diubah; belum ada = dibuat (pemiliknya pengguna ini) */
    private function dokumenUntukUbah(string $kunci): UrutanPembicara
    {
        abort_unless(preg_match(self::POLA_KUNCI, $kunci), 404);
        $u = UrutanPembicara::where('kunci', $kunci)->first();
        abort_if(! $u && UrutanPembicara::onlyTrashed()->where('kunci', $kunci)->exists(), 410, 'Dokumen ini sudah dihapus.');
        if (! $u) {
            $u = UrutanPembicara::create(['kunci' => $kunci, 'dibuat_oleh_id' => Auth::id(), 'sifat_rapat' => 'Terbuka', 'perekam' => Auth::user()->nama,
                'perekam_list' => [['id' => Auth::id(), 'nama' => Auth::user()->nama]], 'diubah_oleh' => Auth::user()->nama]);
        }
        abort_unless($u->bolehUbahOleh(Auth::user()), 403, 'Hanya pembuat dokumen, perekam rapat ini, atau admin yang dapat mengubah.');

        return $u;
    }

    private function dataJson(UrutanPembicara $u): array
    {
        $u->loadMissing(['baris', 'risalah', 'pembuat:id,nama']);
        // tahun sidang dokumen (bila ada datanya), selain itu tahun terbaru — untuk label alkel tiap anggota
        $ts = AlatKelengkapan::normalTahun($u->tahun_sidang);
        $ts = $ts && DB::table('anggota_alkel')->where('tahun_sidang', $ts)->exists() ? $ts : AlatKelengkapan::tahunTerbaru();
        $dpd = AnggotaDpd::where('aktif', true)
            ->orWhereIn('id', collect($u->pimpinan)->merge($u->kehadiran ?? [])->pluck('id')->filter())
            ->with(['alkel' => fn ($q) => $q->where('anggota_alkel.tahun_sidang', $ts)])
            ->orderBy('nama')->get(['id', 'no_anggota', 'nama', 'provinsi', 'keterangan'])
            ->map(fn ($a) => [
                'id' => $a->id, 'no_anggota' => $a->no_anggota, 'nama' => $a->nama, 'provinsi' => $a->provinsi,
                'alkel' => $a->alkel->sortBy('urut')->map(fn ($k) => ['id' => $k->id, 'label' => $k->label, 'jabatan' => $k->pivot->jabatan])->values(),
            ]);

        return [
            'kunci'     => $u->kunci,
            'tersimpan' => $u->exists,
            'kepala'    => [
                'nama_rapat'       => $u->nama_rapat ?? '',
                'tahun_sidang'     => $u->tahun_sidang ?? '',
                'masa_persidangan' => $u->masa_persidangan ?? '',
                'jenis_rapat'      => $u->jenis_rapat ?? '',
                'sifat_rapat'      => $u->sifat_rapat ?: 'Terbuka',
                'tgl'              => $u->tgl?->toDateString() ?? '',
                'tempat'           => $u->tempat ?? '',
                'waktu_mulai'      => $u->waktu_mulai ? substr($u->waktu_mulai, 0, 5) : '',
                'waktu_selesai'    => $u->waktu_selesai ? substr($u->waktu_selesai, 0, 5) : '',
                'acara'            => $u->acara ?? '',
                'sekretaris_rapat' => $u->sekretaris_rapat ?? '',
                'perekam'          => $u->exists ? $this->perekamJson($u) : [['id' => Auth::id(), 'nama' => Auth::user()->nama]],
                'pimpinan'         => array_values($u->pimpinan ?? []),
                'ketua_rapat'      => $u->ketua_rapat ?: null,
                'keterangan_tetap' => array_values($u->keterangan_tetap ?? []),
                'kehadiran'        => array_values($u->kehadiran ?? []),
            ],
            'risalah'    => $u->risalah ? [
                'id'    => $u->risalah->id,
                'label' => trim($u->risalah->rapat . ' ' . $u->risalah->unit_kerja) . ' · ' . Carbon::parse($u->risalah->tgl)->locale('id')->isoFormat('D MMM YYYY') . ' ' . substr((string) $u->risalah->jam, 0, 5),
            ] : null,
            'baris'      => $u->exists ? $u->baris->map(fn ($b) => $this->barisJson($b))->values() : [],
            'dpd'        => $dpd,
            'pegawai'    => Anggota::where('status', 'aktif')->orderBy('nama')->get(['id', 'nama'])->map(fn ($a) => ['id' => $a->id, 'nama' => $a->nama])->values(),
            'peran'      => UrutanPembicara::PERAN,
            'alkel'      => $this->alkelJson($u),
            'narasumber' => $this->saranNarasumber($u->tgl?->toDateString()),
            'diperbarui' => $u->updated_at?->toIso8601String(),
            'oleh'       => $u->diubah_oleh,
            'pembuat'    => $u->pembuat?->nama,
        ];
    }

    /** Alkel penyelenggara rapat: dari unit kerja risalah (tautan master, lalu kecocokan nama) */
    private function alkelRisalah(?Risalah $r): ?AlatKelengkapan
    {
        if (! $r) {
            return null;
        }

        return $r->unitKerja?->alatKelengkapan ?? AlatKelengkapan::untukNamaUnit($r->unit_kerja);
    }

    private function alkelJson(UrutanPembicara $u): ?array
    {
        $a = $this->alkelRisalah($u->risalah);
        if (! $a) {
            return null;
        }
        $s = $a->susunan($u->tahun_sidang);

        return $s['anggota'] ? ['id' => $a->id, 'nama' => $a->nama, 'label' => $a->label] + $s : null;
    }

    private function saranNarasumber(?string $tgl): array
    {
        if (! $tgl) {
            return [];
        }

        return UrutanPembicaraBaris::query()
            ->whereNull('anggota_dpd_id')
            ->whereHas('urutan', fn ($q) => $q->whereDate('tgl', $this->tanggal($tgl)))
            ->distinct()->orderBy('nama')->limit(200)->pluck('nama')->values()->all();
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
    /**
     * Daftar orang dari isian: "12" (id Anggota DPD), "nama:Teks", atau {id, nama, peran}.
     * $denganPeran: orang di luar master Anggota DPD diberi peran (bawaan Narasumber).
     */
    private function daftarOrang(array $masukan, bool $denganPeran = false): array
    {
        $baku = collect($masukan)->map(function ($v) {
            if (is_array($v)) {
                return ['id' => isset($v['id']) && ctype_digit((string) $v['id']) ? (int) $v['id'] : null, 'nama' => trim((string) ($v['nama'] ?? '')), 'peran' => trim((string) ($v['peran'] ?? ''))];
            }
            $v = trim((string) $v);
            if (ctype_digit($v)) {
                return ['id' => (int) $v, 'nama' => '', 'peran' => ''];
            }

            return str_starts_with($v, 'nama:') ? ['id' => null, 'nama' => trim(substr($v, 5)), 'peran' => ''] : null;
        })->filter();
        $master = AnggotaDpd::whereIn('id', $baku->pluck('id')->filter())->pluck('nama', 'id');
        $hasil = [];
        foreach ($baku as $o) {
            if ($o['id'] && isset($master[$o['id']])) {
                $hasil[] = ['id' => $o['id'], 'nama' => $master[$o['id']]];
            } elseif ($o['nama'] !== '') {
                $orang = ['id' => null, 'nama' => mb_substr($o['nama'], 0, 255)];
                if ($denganPeran) {
                    $orang['peran'] = mb_substr($o['peran'] !== '' ? preg_replace('/\s+/u', ' ', $o['peran']) : 'Narasumber', 0, 60);
                }
                $hasil[] = $orang;
            }
        }

        return collect($hasil)->unique(fn ($o) => $o['id'] ? 'id' . $o['id'] : 'n' . mb_strtolower($o['nama']))->values()->all();
    }

    /** Perekam: "12" (id pegawai), "nama:Teks", atau {id, nama} */
    private function daftarPegawai(array $masukan): array
    {
        $pegawai = Anggota::pluck('nama', 'id');
        $hasil = [];
        foreach ($masukan as $v) {
            $id = is_array($v) ? ($v['id'] ?? null) : (ctype_digit(trim((string) $v)) ? trim((string) $v) : null);
            $nama = is_array($v) ? trim((string) ($v['nama'] ?? '')) : (str_starts_with(trim((string) $v), 'nama:') ? trim(substr(trim((string) $v), 5)) : '');
            if ($id && isset($pegawai[(int) $id])) {
                $hasil[] = ['id' => (int) $id, 'nama' => $pegawai[(int) $id]];
            } elseif ($nama !== '') {
                $hasil[] = ['id' => null, 'nama' => mb_substr(preg_replace('/\s+/u', ' ', $nama), 0, 255)];
            }
        }

        return collect($hasil)->unique(fn ($o) => $o['id'] ? 'id' . $o['id'] : 'n' . mb_strtolower($o['nama']))->values()->all();
    }

    private function perekamJson(UrutanPembicara $u): array
    {
        if ($u->perekam_list) {
            return array_values($u->perekam_list);
        }

        return collect($u->namaPerekam())->map(fn ($n) => ['id' => null, 'nama' => $n])->all();
    }

    /** Masa & tahun sidang yang aktif pada tanggal rapat (reses / tidak ada = kosong) */
    public function masa(Request $request): JsonResponse
    {
        $tgl = $request->query('tgl');
        if (! $tgl || ! strtotime($tgl)) {
            return response()->json(['masa' => null, 'tahun' => null]);
        }
        $t = Carbon::parse($tgl)->toDateString();
        $m = MasaSidang::daftarBertanggal()->filter(fn ($m) => Carbon::parse($m->start_date)->toDateString() <= $t
            && (! $m->end_date || Carbon::parse($m->end_date)->toDateString() >= $t))->last();

        return response()->json($m ? [
            'masa'  => trim(preg_replace('/^\s*MS\b\.?\s*/i', 'Masa Sidang ', trim((string) $m->nama))),
            'tahun' => $m->tahun_sidang,
        ] : ['masa' => null, 'tahun' => null]);
    }

    private function jam(?string $v): ?string
    {
        if (! $v) {
            return null;
        }
        $v = str_replace('.', ':', $v);

        return strlen($v) <= 5 ? $v . ':00' : $v;
    }

    private function tanggal(?string $v): string
    {
        try {
            return $v ? Carbon::parse($v)->toDateString() : now()->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }
}
