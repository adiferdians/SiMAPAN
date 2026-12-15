<?php

namespace App\Http\Controllers;

use App\Models\AlatKelengkapan;
use App\Models\AnggotaDpd;
use App\Services\ImporRisalahExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Master Anggota DPD RI (senator) + keanggotaan alat kelengkapan per tahun sidang.
 * Semua pengguna bisa melihat; ubah/hapus/impor khusus admin.
 * Nama disimpan persis (beserta gelar) seperti dipakai di dokumen urutan pembicara.
 */
class AnggotaDpdController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('cari', ''));
        $daftarTahun = AlatKelengkapan::daftarTahun();
        $tahun = AlatKelengkapan::normalTahun($request->query('ts')) ?? ($daftarTahun[0] ?? null);
        $alkel = AlatKelengkapan::orderBy('urut')->get();
        $pilihAlkel = $alkel->firstWhere('id', (int) $request->query('alkel'));

        $data = AnggotaDpd::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%{$q}%")->orWhere('no_anggota', 'like', "%{$q}%")
                ->orWhere('provinsi', 'like', "%{$q}%")->orWhere('keterangan', 'like', "%{$q}%")))
            ->when($pilihAlkel && $tahun, fn ($w) => $w->whereHas('alkel', fn ($x) => $x->where('alat_kelengkapans.id', $pilihAlkel->id)->where('anggota_alkel.tahun_sidang', $tahun)))
            ->with(['alkel' => fn ($x) => $x->where('anggota_alkel.tahun_sidang', $tahun)])
            ->orderByDesc('aktif')->urutNomor()
            ->paginate(20)->withQueryString();

        return view('content.anggotaDpd.anggotaDpd', [
            'data'        => $data,
            'cari'        => $q,
            'total'       => AnggotaDpd::count(),
            'alkel'       => $alkel,
            'pilihAlkel'  => $pilihAlkel,
            'tahun'       => $tahun,
            'daftarTahun' => $daftarTahun,
        ]);
    }

    /** Detail ringkas: identitas, alat kelengkapan (tahun sidang terbaru), keaktifan bicara */
    public function show($id)
    {
        $a = AnggotaDpd::findOrFail($id);
        $tahun = AlatKelengkapan::tahunTerbaru();
        $alkel = $tahun ? $a->alkel()->wherePivot('tahun_sidang', $tahun)->get()
            ->sortBy(fn ($k) => [AlatKelengkapan::peringkatJabatan($k->pivot->jabatan), $k->urut]) : collect();
        $bicara = DB::table('urutan_pembicara_baris as b')->join('urutan_pembicaras as u', 'u.id', '=', 'b.urutan_pembicara_id')
            ->whereNull('u.deleted_at')->where('b.anggota_dpd_id', $a->id);
        $terakhir = (clone $bicara)->max('u.tgl');

        return view('content.partials.detail', [
            'ikon'   => 'mdi-account-tie',
            'judul'  => $a->nama,
            'sub'    => collect([$a->no_anggota, $a->provinsi])->filter()->implode(' · '),
            'badges' => [[$a->aktif ? 'Aktif' : 'Nonaktif', $a->aktif ? 'ok' : 'off', 'mdi-circle-medium']],
            'info'   => [
                ['mdi-pound', 'No anggota', $a->no_anggota],
                ['mdi-map-marker-outline', 'Provinsi', $a->provinsi],
                ['mdi-microphone-outline', 'Tercatat berbicara', (clone $bicara)->count() . ' kali · ' . (clone $bicara)->distinct()->count('u.id') . ' rapat'],
                ['mdi-calendar-clock-outline', 'Terakhir berbicara', $terakhir ? \Carbon\Carbon::parse($terakhir)->locale('id')->isoFormat('D MMM YYYY') : null],
                ['mdi-note-text-outline', 'Keterangan', $a->keterangan, true],
            ],
            'daftar' => [
                'judul'  => 'Alat kelengkapan' . ($tahun ? ' · TS ' . $tahun : ''),
                'isi'    => $alkel->map(fn ($k) => [$k->nama . ($k->singkatan ? ' (' . $k->singkatan . ')' : ''), $k->pivot->jabatan, $k->pivot->jabatan !== 'Anggota'])->values()->all(),
                'kosong' => 'Belum tercatat di alat kelengkapan mana pun.',
            ],
        ]);
    }

    public function create()
    {
        $this->wajibAdmin();

        return view('content.anggotaDpd._form', $this->dataForm(null));
    }

    public function edit($id)
    {
        $this->wajibAdmin();

        return view('content.anggotaDpd._form', $this->dataForm(AnggotaDpd::findOrFail($id)));
    }

    private function dataForm(?AnggotaDpd $a): array
    {
        $tahun = AlatKelengkapan::tahunTerbaru() ?? $this->tahunBerjalan();

        return [
            'a'      => $a,
            'tahun'  => $tahun,
            'alkel'  => AlatKelengkapan::orderBy('urut')->get(),
            'jabat'  => $a ? $a->alkel()->wherePivot('tahun_sidang', $tahun)->get()->mapWithKeys(fn ($x) => [$x->id => $x->pivot->jabatan])->all() : [],
        ];
    }

    public function store(Request $request)
    {
        $this->wajibAdmin();
        if ($error = $this->validateJson($request->all(), [
            'id'                => 'nullable|integer|exists:anggota_dpds,id',
            'no_anggota'        => 'nullable|string|max:10',
            'nama'              => 'required|string|max:255',
            'provinsi'          => 'nullable|string|max:100',
            'keterangan'        => 'nullable|string|max:255',
            'aktif'             => 'nullable|boolean',
            'tahun_sidang'      => 'nullable|string|max:20',
            'alkel'             => 'nullable|array',
            'alkel.*.id'        => 'required|integer|exists:alat_kelengkapans,id',
            'alkel.*.jabatan'   => 'nullable|string|max:30',
        ], ['nama.required' => 'Nama anggota wajib diisi.'])) {
            return $error;
        }

        $no = null;
        if (trim((string) $request->no_anggota) !== '' && ! ($no = AnggotaDpd::normalNo($request->no_anggota))) {
            return response()->json(['success' => false, 'messages' => 'No anggota tidak dikenali. Contoh: B-27.'], 422);
        }
        $data = [
            'no_anggota' => $no,
            'nama'       => preg_replace('/\s+/u', ' ', trim($request->nama)),
            'provinsi'   => trim((string) $request->provinsi) ?: null,
            'keterangan' => trim((string) $request->keterangan) ?: null,
            'aktif'      => $request->has('aktif') ? $request->boolean('aktif') : true,
        ];
        $lain = fn ($q) => $q->when($request->id, fn ($x) => $x->whereKeyNot($request->id));
        if ($lain(AnggotaDpd::where('nama', $data['nama']))->exists()) {
            return response()->json(['success' => false, 'messages' => 'Nama ini sudah ada di data Anggota DPD.'], 422);
        }
        if ($no && $lain(AnggotaDpd::where('no_anggota', $no))->exists()) {
            return response()->json(['success' => false, 'messages' => "No anggota {$no} sudah dipakai anggota lain."], 422);
        }

        $tahun = null;
        if ($request->has('alkel')) {
            if (! ($tahun = AlatKelengkapan::normalTahun($request->tahun_sidang))) {
                return response()->json(['success' => false, 'messages' => 'Tahun sidang tidak valid. Contoh: 2026/2027.'], 422);
            }
            foreach ((array) $request->alkel as $x) {
                if (! AlatKelengkapan::normalJabatan($x['jabatan'] ?? '')) {
                    return response()->json(['success' => false, 'messages' => 'Jabatan "' . ($x['jabatan'] ?? '') . '" tidak dikenali.'], 422);
                }
            }
        }

        DB::transaction(function () use ($request, $data, $tahun) {
            $a = $request->id ? tap(AnggotaDpd::findOrFail($request->id))->update($data) : AnggotaDpd::create($data);
            if ($tahun !== null) {
                $a->alkel()->wherePivot('tahun_sidang', $tahun)->detach();
                foreach ((array) $request->alkel as $x) {
                    $jab = AlatKelengkapan::normalJabatan($x['jabatan'] ?? '');
                    $a->alkel()->attach($x['id'], ['tahun_sidang' => $tahun, 'jabatan' => $jab, 'urut' => AlatKelengkapan::peringkatJabatan($jab) * 1000 + 999]);
                }
            }
        });

        return $this->ok('Data Anggota DPD disimpan', $data, 201);
    }

    public function destroy($id)
    {
        $this->wajibAdmin();

        return $this->deleteById(AnggotaDpd::class, $id);
    }

    public function formImpor()
    {
        $this->wajibAdmin();

        return view('content.anggotaDpd._impor');
    }

    /**
     * Impor dari Excel. Baris judul dicari di 10 baris teratas (kolom Nama wajib).
     * - Ada kolom "Alat Kelengkapan": 1 baris = 1 anggota pada 1 alkel (No Anggota, Nama, Provinsi,
     *   Alat Kelengkapan, Jabatan, Tahun Sidang). Susunan alkel × tahun sidang di file menggantikan yang lama.
     * - Tanpa kolom itu: daftar anggota saja (No Anggota/Provinsi/Keterangan opsional).
     * Anggota dicocokkan lewat No Anggota, lalu nama. Semua baris dicek dulu; ada kesalahan = tidak ada yang disimpan.
     */
    public function impor(Request $request)
    {
        $this->wajibAdmin();
        if ($error = $this->validateJson($request->all(), ['file' => 'required|file|max:5120'], [
            'file.required' => 'Pilih file Excel terlebih dahulu.', 'file.max' => 'Ukuran file maksimal 5 MB.',
        ])) {
            return $error;
        }
        if (! in_array(strtolower($request->file('file')->getClientOriginalExtension()), ['xlsx', 'xls', 'csv'], true)) {
            return response()->json(['success' => false, 'messages' => 'File harus berformat .xlsx, .xls, atau .csv.'], 422);
        }

        try {
            $baris = ImporRisalahExcel::muatTanpaPeringatanBasedir($request->file('file')->getRealPath())
                ->getSheet(0)->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'messages' => 'File tidak dapat dibaca.'], 422);
        }

        $kolom = $this->cariKolom($baris);
        if (! $kolom) {
            return response()->json(['success' => false, 'messages' => 'Kolom "Nama" tidak ditemukan pada baris judul.'], 422);
        }

        // ---- baca & periksa semua baris ----
        $sel = fn (array $r, string $k) => $kolom[$k] === false ? '' : preg_replace('/\s+/u', ' ', trim((string) ($r[$kolom[$k]] ?? '')));
        $modeAlkel = $kolom['alkel'] !== false;
        $isi = [];
        $salah = [];
        $namaPerNo = [];
        foreach (array_slice($baris, $kolom['baris'] + 1, null, true) as $i => $r) {
            $nama = $sel($r, 'nama');
            $noMentah = $sel($r, 'no');
            if ($nama === '' && $noMentah === '' || ctype_digit($nama)) {
                continue;
            }
            $ke = 'Baris ' . ($i + 1);
            if ($nama === '') {
                $salah[] = "{$ke}: nama kosong.";
                continue;
            }
            $no = null;
            if ($noMentah !== '' && $noMentah !== '-' && ! ($no = AnggotaDpd::normalNo($noMentah))) {
                $salah[] = "{$ke}: no anggota \"{$noMentah}\" tidak dikenali (contoh B-27).";
            }
            if ($no) {
                $kecil = mb_strtolower($nama);
                if (isset($namaPerNo[$no]) && $namaPerNo[$no] !== $kecil) {
                    $salah[] = "{$ke}: {$no} dipakai untuk dua nama berbeda.";
                }
                $namaPerNo[$no] = $kecil;
            }
            $item = ['no' => $no, 'nama' => mb_substr($nama, 0, 255), 'provinsi' => $sel($r, 'provinsi') ?: null, 'keterangan' => $sel($r, 'keterangan') ?: null];
            if ($modeAlkel) {
                $item['alkel'] = AlatKelengkapan::cari($sel($r, 'alkel'));
                $item['jabatan'] = AlatKelengkapan::normalJabatan($sel($r, 'jabatan'));
                $item['tahun'] = AlatKelengkapan::normalTahun($sel($r, 'tahun'));
                if (! $item['alkel']) {
                    $salah[] = "{$ke}: alat kelengkapan \"" . $sel($r, 'alkel') . '" tidak dikenal.';
                }
                if (! $item['jabatan']) {
                    $salah[] = "{$ke}: jabatan \"" . $sel($r, 'jabatan') . '" tidak dikenal.';
                }
                if (! $item['tahun']) {
                    $salah[] = "{$ke}: tahun sidang \"" . $sel($r, 'tahun') . '" tidak valid (contoh 2026-2027).';
                }
            }
            $isi[] = $item;
        }
        if ($salah) {
            $lebih = count($salah) > 8 ? ' (+' . (count($salah) - 8) . ' lainnya)' : '';

            return response()->json(['success' => false, 'messages' => 'Tidak ada data yang disimpan. ' . implode(' ', array_slice($salah, 0, 8)) . $lebih], 422);
        }
        if (! $isi) {
            return response()->json(['success' => false, 'messages' => 'Tidak ada baris data di bawah judul kolom.'], 422);
        }

        // ---- simpan ----
        $hasil = DB::transaction(function () use ($isi, $modeAlkel) {
            $dibuat = 0;
            $diperbarui = 0;
            $lewat = 0;
            $anggotaId = [];
            foreach ($isi as $x) {
                $kunci = $x['no'] ?? 'nama:' . mb_strtolower($x['nama']);
                if (isset($anggotaId[$kunci])) {
                    continue;
                }
                $a = ($x['no'] ? AnggotaDpd::where('no_anggota', $x['no'])->first() : null)
                    ?? AnggotaDpd::whereRaw('lower(nama) = ?', [mb_strtolower($x['nama'])])->first();
                if (! $a) {
                    $a = AnggotaDpd::create(['no_anggota' => $x['no'], 'nama' => $x['nama'], 'provinsi' => $x['provinsi'], 'keterangan' => $x['keterangan'], 'aktif' => true]);
                    $dibuat++;
                } elseif ($x['no']) {
                    // file resmi bernomor anggota: nama/provinsi ikut diperbarui
                    $a->fill(array_filter(['no_anggota' => $x['no'], 'nama' => $x['nama'], 'provinsi' => $x['provinsi'], 'keterangan' => $x['keterangan']]) + ['aktif' => true]);
                    $a->isDirty() ? ($a->save() && $diperbarui++) : $lewat++;
                } else {
                    $lewat++;
                }
                $anggotaId[$kunci] = $a->id;
            }

            $susunan = 0;
            if ($modeAlkel) {
                $per = [];
                foreach ($isi as $urut => $x) {
                    $per[$x['alkel']->id . '|' . $x['tahun']][$anggotaId[$x['no'] ?? 'nama:' . mb_strtolower($x['nama'])]] = ['jabatan' => $x['jabatan'], 'urut' => $urut + 1];
                }
                foreach ($per as $k => $daftar) {
                    [$alkelId, $tahun] = explode('|', $k);
                    DB::table('anggota_alkel')->where('alat_kelengkapan_id', $alkelId)->where('tahun_sidang', $tahun)->delete();
                    $kini = now();
                    DB::table('anggota_alkel')->insert(collect($daftar)->map(fn ($v, $aid) => [
                        'anggota_dpd_id' => $aid, 'alat_kelengkapan_id' => (int) $alkelId, 'tahun_sidang' => $tahun,
                        'jabatan' => $v['jabatan'], 'urut' => $v['urut'], 'created_at' => $kini, 'updated_at' => $kini,
                    ])->values()->all());
                    $susunan += count($daftar);
                }
                AlatKelengkapan::hubungkanUnitKerja();
            }

            return compact('dibuat', 'diperbarui', 'lewat', 'susunan') + ['alkel' => $modeAlkel ? count($per) : 0];
        });

        $pesan = "{$hasil['dibuat']} anggota baru, {$hasil['diperbarui']} diperbarui" . ($hasil['lewat'] ? ", {$hasil['lewat']} tidak berubah" : '') . '.';
        if ($modeAlkel) {
            $pesan .= " Keanggotaan: {$hasil['susunan']} baris pada {$hasil['alkel']} alat kelengkapan.";
        }

        return $this->ok($pesan, $hasil);
    }

    /** Baris judul (10 baris teratas) yang memuat kolom "Nama" + posisi kolom lain */
    private function cariKolom(array $baris): ?array
    {
        foreach (array_slice($baris, 0, 10, true) as $i => $r) {
            $k = array_map(fn ($v) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $v))), $r);
            $cari = fn (callable $f) => collect($k)->search(fn ($v) => $v !== '' && $f($v));
            $nama = $cari(fn ($v) => $v === 'nama' || str_starts_with($v, 'nama'));
            if ($nama === false) {
                continue;
            }

            return [
                'baris'      => $i,
                'nama'       => $nama,
                'no'         => $cari(fn ($v) => (bool) preg_match('/^(no\.?|nomor)\s*anggota/', $v)),
                'provinsi'   => $cari(fn ($v) => str_starts_with($v, 'prov')),
                'keterangan' => $cari(fn ($v) => str_starts_with($v, 'ket')),
                'alkel'      => $cari(fn ($v) => str_starts_with($v, 'alat kelengkapan') || $v === 'alkel'),
                'jabatan'    => $cari(fn ($v) => str_starts_with($v, 'jabatan')),
                'tahun'      => $cari(fn ($v) => str_starts_with($v, 'tahun sidang') || $v === 'ts'),
            ];
        }

        return null;
    }

    /** Tahun sidang DPD dimulai pertengahan Agustus: Des 2026 → 2026/2027 */
    private function tahunBerjalan(): string
    {
        $y = (int) now()->format('Y');

        return now()->month >= 8 ? "{$y}/" . ($y + 1) : ($y - 1) . "/{$y}";
    }

    private function wajibAdmin(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Hanya admin yang dapat mengubah data Anggota DPD.');
    }
}
