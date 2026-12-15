<?php

namespace App\Http\Controllers;

use App\Exports\RisalahExport;
use App\Models\Anggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use App\Models\CutiAnggota;
use App\Models\RisalahStatusLog;
use App\Models\RuangRapat;
use App\Models\UnitKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class RisalahController extends Controller
{
    /** Kolom yang boleh dipakai untuk mengurutkan daftar risalah */
    private const SORTABLE = ['tgl', 'jam', 'rapat', 'unit_kerja', 'status', 'perekam_1'];

    public function index(Request $request)
    {
        $sort = in_array($request->sort, self::SORTABLE, true) ? $request->sort : 'tgl';
        $dir = $request->dir === 'asc' ? 'asc' : 'desc';

        $masaSidang = $request->filled('masa_sidang_id') ? MasaSidang::find($request->masa_sidang_id) : null;

        $risalah = Risalah::query()
            ->withCount('lampirans')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(fn ($q) => $q->where('rapat', 'like', "%{$search}%")
                    ->orWhere('perekam_1', 'like', "%{$search}%")
                    ->orWhere('perekam_2', 'like', "%{$search}%")
                    ->orWhere('tgl', 'like', "%{$search}%"));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('unit_kerja'), fn ($q) => $q->where('unit_kerja', $request->unit_kerja))
            // Masa sidang termasuk masa reses sesudahnya
            ->when($masaSidang && $masaSidang->start_date, fn ($q) => $masaSidang->terapkanRentang($q))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tgl', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tgl', '<=', $request->sampai))
            ->orderBy($sort, $dir)
            ->when($sort !== 'tgl', fn ($q) => $q->orderByDesc('tgl'))
            ->orderBy('jam', $sort === 'tgl' ? $dir : 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('content.risalah.risalah', [
            'risalah'        => $risalah,
            'unitList'       => UnitKerja::orderBy('nama')->pluck('nama'),
            'masaSidangList' => MasaSidang::whereNotNull('start_date')->orderBy('id')->get(['id', 'nama', 'tahun_sidang']),
            'sort'           => $sort,
            'dir'            => $dir,
        ]);
    }

    public function createRisalah(Request $request, $date = null)
    {
        return view('content.risalah.createRisalah', $this->formOptions() + [
            'tanggal' => $request->tgl_agenda ?? $date,
        ]);
    }

    public function store(Request $request)
    {
        if ($error = $this->validateJson($request->all(), [
            'unit_kerja'     => 'required_without:unit_kerja_id',
            'unit_kerja_id'  => 'nullable|integer|exists:unit_kerjas,id',
            'tgl'            => 'required|date',
            'jam'            => ['required', 'regex:/^\\s*\\d{1,2}[:.]\\d{2}([:.]\\d{2})?\\s*$/'],
            'tempat'         => 'required_without:ruang_rapat_id',
            'ruang_rapat_id' => 'nullable|integer|exists:ruang_rapats,id',
            // Petugas: array ID per peran (form baru) atau teks/kolom lama perekam_1/_id dst. (klien lama)
            'perekam.*'      => ['nullable', 'string', 'regex:/^(\d+|nama:.+)$/'],
            'transkrip.*'    => ['nullable', 'string', 'regex:/^(\d+|nama:.+)$/'],
            'editor.*'       => ['nullable', 'string', 'regex:/^(\d+|nama:.+)$/'],
            'perekam_1_id'   => 'nullable|integer|exists:anggotas,id',
            'perekam_2_id'   => 'nullable|integer|exists:anggotas,id',
            'transkrip_id'   => 'nullable|integer|exists:anggotas,id',
            'editor_id'      => 'nullable|integer|exists:anggotas,id',
            'rapat'          => 'required',
            'agenda'         => 'required',
        ])) {
            return $error;
        }

        $relasi = $this->relasi($request);
        $petugas = $this->petugasDariRequest($request, $relasi);
        if (! $petugas) {
            return response()->json(['success' => false, 'messages' => 'Pegawai yang dipilih tidak ditemukan.'], 422);
        }
        // Perekam boleh menyusul selama status masih Belum Terlaksana; tahap berikutnya wajib ada perekam.
        if (empty($petugas['perekam']) && Risalah::wajibPerekam($request->status)) {
            return response()->json(['success' => false, 'messages' => 'Perekam wajib diisi minimal 1 orang bila status sudah ' . $request->status . '.'], 422);
        }

        $data = $request->only(['tgl', 'jam', 'rapat', 'agenda']) + $relasi;
        // Kolom petugas lama diisi ulang sebagai ringkasan setelah petugas disimpan
        foreach (Risalah::KOLOM_PETUGAS as $k) {
            unset($data[$k], $data["{$k}_id"]);
        }
        $data['status'] = $request->status ?: Risalah::STATUS_BELUM;

        // Cek bentrok jadwal (perekam / ruang / cuti). Bisa diabaikan bila user sudah konfirmasi.
        if (! $request->boolean('abaikan_bentrok')) {
            $bentrok = $this->cekBentrok($data, $petugas, $request->id ? (int) $request->id : null);
            if ($bentrok) {
                return response()->json([
                    'success'  => false,
                    'bentrok'  => true,
                    'message'  => 'Ditemukan potensi bentrok jadwal.',
                    'messages' => implode(' ', $bentrok),
                    'details'  => $bentrok,
                ], 409);
            }
        }

        try {
            DB::transaction(function () use ($request, $data, $petugas) {
                if ($request->id) {
                    $risalah = Risalah::findOrFail($request->id);
                    $statusLama = $risalah->status;
                    $risalah->update($data);
                    RisalahStatusLog::catat($risalah, $statusLama, $risalah->status);
                } else {
                    $risalah = Risalah::create($data + ['perekam_1' => $petugas['perekam'][0]['nama'] ?? '-']);
                    RisalahStatusLog::catat($risalah, null, $risalah->status);
                }
                foreach ($petugas as $peran => $orang) {
                    $risalah->aturPetugas($peran, $orang);
                }
            });
        } catch (\Throwable $e) {
            return $this->serverError($e);
        }

        return $this->ok('Data berhasil diinputkan', $data + ['petugas' => $petugas], 201);
    }

    public function showRisalah($id)
    {
        $r = Risalah::with(['statusLogs', 'lampirans', 'petugas'])->findOrFail($id);

        // Panel detail: lihat + ubah per bagian (info rapat, petugas, penyelesaian)
        return view('content.risalah.viewRisalah', $this->formOptions($r) + [
            'risalah' => $r,
            // pilihan validator (pegawai aktif + validator saat ini walau nonaktif)
            'pegawai' => Anggota::where('status', Anggota::STATUS_AKTIF)
                ->orWhereIn('id', $r->petugasPeran('validator')->pluck('anggota_id')->filter())
                ->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function editRisalah($id)
    {
        $risalah = Risalah::findOrFail($id);

        return view('content.risalah.editRisalah', $this->formOptions($risalah) + [
            'risalah' => $risalah,
        ]);
    }

    public function changeStatus(Request $request, $id)
    {
        if ($error = $this->validateJson($request->all(), ['status' => ['required', 'in:' . implode(',', Risalah::STATUS_SEMUA)]])) {
            return $error;
        }

        $risalah = Risalah::findOrFail($id);
        // Validasi (dan membatalkannya) hanya boleh dilakukan admin
        $libatkanValidasi = $request->status === Risalah::STATUS_VALIDASI || $risalah->status === Risalah::STATUS_VALIDASI;
        if ($libatkanValidasi && $request->status !== $risalah->status && ! Auth::user()?->isAdmin()) {
            $pesan = 'Hanya admin yang dapat memvalidasi risalah atau membatalkan validasinya.';

            return response()->json(['success' => false, 'message' => $pesan, 'messages' => $pesan], 403);
        }
        if (Risalah::wajibPerekam($request->status) && $risalah->petugasPeran('perekam')->isEmpty()) {
            $pesan = 'Isi perekam terlebih dahulu (menu Ubah) sebelum status diubah ke ' . $request->status . '.';

            return response()->json(['success' => false, 'message' => $pesan, 'messages' => $pesan], 422);
        }
        $statusLama = $risalah->status;
        $risalah->update(['status' => $request->status]);
        RisalahStatusLog::catat($risalah, $statusLama, $risalah->status);

        return $this->ok('Status berhasil diubah', ['status' => $risalah->status], 201);
    }

    /** Simpan tanggal selesai, tanggal validasi, dan durasi rapat (dari detail risalah) */
    public function simpanPenyelesaian(Request $request, $id)
    {
        $risalah = Risalah::findOrFail($id);
        if (! $risalah->bolehIsiPenyelesaianOleh(Auth::user())) {
            return response()->json(['success' => false, 'messages' => 'Hanya admin atau petugas risalah ini yang dapat mengubah data penyelesaian.'], 403);
        }

        if ($error = $this->validateJson($request->all(), [
            'tgl_selesai'  => 'nullable|date|after_or_equal:' . $risalah->tgl,
            'validator_id' => 'nullable|integer|exists:anggotas,id',
            'validator'    => 'nullable|array',
            'validator.*'  => ['nullable', 'string', 'regex:/^(\d+|nama:.+)$/'],
            'durasi_menit' => 'nullable|integer|min:1|max:1440',
        ], [
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal rapat.',
            'validator_id.exists'        => 'Pegawai validator tidak ditemukan.',
            'durasi_menit.max'           => 'Durasi maksimal 1440 menit (24 jam).',
        ])) {
            return $error;
        }

        $risalah->fill([
            'tgl_selesai'  => $request->tgl_selesai ?: null,
            'durasi_menit' => $request->filled('durasi_menit') ? (int) $request->durasi_menit : null,
        ]);

        // Validator diganti manual (hanya bila status sudah Risalah Validasi). Klien lama: validator_id tunggal.
        $kirimValidator = $request->has('validator') || $request->has('validator_id');
        if ($kirimValidator) {
            $masukan = $request->has('validator') ? (array) $request->input('validator', []) : array_filter([(string) $request->validator_id]);
            $orang = [];
            foreach ($masukan as $v) {
                $v = trim((string) $v);
                if (ctype_digit($v) && ($a = Anggota::withTrashed()->find((int) $v))) {
                    $orang[] = ['id' => $a->id, 'nama' => $a->nama];
                } elseif (str_starts_with($v, 'nama:') && ($n = trim(substr($v, 5))) !== '') {
                    $orang[] = ['id' => null, 'nama' => $n];
                } elseif ($v !== '') {
                    return response()->json(['success' => false, 'messages' => 'Pegawai validator tidak ditemukan.'], 422);
                }
            }
            $orang = Risalah::unikOrang($orang);
            if ($orang && $risalah->status !== Risalah::STATUS_VALIDASI) {
                return response()->json(['success' => false, 'messages' => 'Validator hanya dapat diisi bila status risalah sudah Risalah Validasi.'], 422);
            }
            $kunci = fn ($list) => collect($list)->map(fn ($o) => $o['id'] ? 'id:' . $o['id'] : 'nm:' . mb_strtolower($o['nama']))->sort()->values()->all();
            $lama = $risalah->petugasPeran('validator')->map(fn ($p) => ['id' => $p->anggota_id, 'nama' => $p->nama])->all();
            if ($kunci($lama) !== $kunci($orang)) {
                $risalah->aturPetugas('validator', $orang);
                $risalah->tgl_validasi = $orang ? now()->toDateString() : null;
            }
        }
        $risalah->save();

        return $this->ok('Data penyelesaian disimpan', $risalah->only(['tgl_selesai', 'tgl_validasi', 'validator_id', 'validator', 'durasi_menit']) + [
            'validator_list' => $risalah->petugasPeran('validator')->pluck('nama')->all(),
        ]);
    }

    public function destroyRisalah($id)
    {
        return $this->deleteById(Risalah::class, $id);
    }

    public function export()
    {
        return view('content.risalah.exportRisalah');
    }

    public function exportExcel(Request $request)
    {
        $request->validate([
            'start' => 'required|date',
            'end'   => 'required|date|after_or_equal:start',
        ]);

        $fileName = "risalah_{$request->start}_sampai_{$request->end}.xlsx";

        return Excel::download(new RisalahExport($request->start, $request->end), $fileName);
    }

    /** Jarak waktu (menit) yang dianggap bentrok pada tanggal yang sama */
    public const JEDA_BENTROK_MENIT = 120;

    /**
     * Cari potensi bentrok untuk jadwal baru/ubahan:
     * - ruang yang sama dipakai di waktu berdekatan,
     * - perekam yang sama bertugas di waktu berdekatan,
     * - petugas yang sedang cuti pada tanggal tersebut.
     *
     * @return string[] daftar pesan (kosong bila aman)
     */
    private function cekBentrok(array $data, array $petugas, ?int $abaikanId = null): array
    {
        $pesan = [];
        $tgl = Carbon::parse($data['tgl'])->toDateString();
        $menit = fn ($jam) => preg_match('/^(\d{1,2}):(\d{2})/', (string) $jam, $m) ? ((int) $m[1]) * 60 + (int) $m[2] : null;
        $jamBaru = $menit($data['jam'] ?? null);

        // Sama bila ID sama; bila salah satu belum punya ID (data lama), bandingkan nama
        $sama = fn ($idA, $nmA, $idB, $nmB) => ($idA && $idB)
            ? (int) $idA === (int) $idB
            : (trim((string) $nmA) !== '' && mb_strtolower(trim((string) $nmA)) === mb_strtolower(trim((string) $nmB)));

        $lain = Risalah::with('petugas')->whereDate('tgl', $tgl)
            ->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId))
            ->get();

        foreach ($lain as $r) {
            $jamLain = $menit($r->jam);
            if ($jamBaru === null || $jamLain === null || abs($jamBaru - $jamLain) >= self::JEDA_BENTROK_MENIT) {
                continue;
            }

            if ($sama($data['ruang_rapat_id'] ?? null, $data['tempat'] ?? null, $r->ruang_rapat_id, $r->tempat)) {
                $pesan[] = "Ruang {$r->tempat} sudah dipakai untuk \"{$r->rapat}\" pukul {$r->jam}.";
            }

            foreach ($r->petugasPeran('perekam') as $p) {
                foreach ($petugas['perekam'] ?? [] as $o) {
                    if ($sama($p->anggota_id, $p->nama, $o['id'], $o['nama'])) {
                        $pesan[] = "{$p->nama} sudah bertugas merekam \"{$r->rapat}\" pukul {$r->jam}.";
                    }
                }
            }
        }

        $tidakHadir = CutiAnggota::padaTanggal($tgl)->get(['anggota_id', 'jenis'])
            ->mapWithKeys(fn ($c) => [(int) $c->anggota_id => strtolower(CutiAnggota::JENIS[$c->jenis]['label'] ?? 'cuti')]);
        foreach ($petugas as $orang) {
            foreach ($orang as $o) {
                if ($o['id'] && isset($tidakHadir[(int) $o['id']])) {
                    $pesan[] = "{$o['nama']} sedang {$tidakHadir[(int) $o['id']]} pada tanggal tersebut.";
                }
            }
        }

        return array_values(array_unique($pesan));
    }

    /**
     * Data dropdown untuk form create/edit risalah.
     */
    /**
     * Ubah input form menjadi ID + nama tampilan.
     * Menerima *_id (form baru) atau nama (data/klien lama); nama dicocokkan ke data master.
     */
    private function relasi(Request $request): array
    {
        $cari = function (string $model, $id, $nama): array {
            if ($id && ($m = $model::find($id))) {
                return [$m->id, $m->nama];
            }
            $nama = trim((string) $nama);
            if ($nama === '') {
                return [null, null];
            }
            $m = $model::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])->first();

            return [$m?->id, $m?->nama ?? $nama];
        };

        $out = [];
        foreach (Risalah::KOLOM_PETUGAS as $k) {
            // "transkrip"/"editor" berupa array = format baru (diproses di petugasDariRequest)
            $nama = $request->input($k);
            [$out["{$k}_id"], $out[$k]] = $cari(Anggota::class, $request->input("{$k}_id"), is_array($nama) ? null : $nama);
        }
        [$out['unit_kerja_id'], $out['unit_kerja']] = $cari(UnitKerja::class, $request->input('unit_kerja_id'), $request->input('unit_kerja'));
        [$out['ruang_rapat_id'], $out['tempat']] = $cari(RuangRapat::class, $request->input('ruang_rapat_id'), $request->input('tempat'));

        return $out;
    }

    /**
     * Petugas per peran dari request: array ID / "nama:Teks" (form baru) atau kolom lama (klien lama).
     * Mengembalikan null bila ada ID yang tidak ditemukan.
     *
     * @return array<string, array<int, array{id: ?int, nama: string}>>|null
     */
    private function petugasDariRequest(Request $request, array $relasi): ?array
    {
        $hasil = [];
        foreach (Risalah::PERAN_TUGAS as $peran) {
            $orang = [];
            if (is_array($request->input($peran))) {
                foreach ($request->input($peran, []) as $v) {
                    $v = trim((string) $v);
                    if ($v === '') {
                        continue;
                    }
                    if (ctype_digit($v)) {
                        $a = Anggota::withTrashed()->find((int) $v);
                        if (! $a) {
                            return null;
                        }
                        $orang[] = ['id' => $a->id, 'nama' => $a->nama];
                    } elseif (str_starts_with($v, 'nama:') && ($n = trim(substr($v, 5))) !== '') {
                        $orang[] = ['id' => null, 'nama' => $n]; // nama teks dari data lama
                    }
                }
            } else {
                foreach (Risalah::PETA_KOLOM_LAMA[$peran] as $k) {
                    if (($relasi["{$k}_id"] ?? null) || trim((string) ($relasi[$k] ?? '')) !== '') {
                        $orang[] = ['id' => $relasi["{$k}_id"] ?? null, 'nama' => (string) $relasi[$k]];
                    }
                }
            }
            $hasil[$peran] = Risalah::unikOrang($orang);
        }

        return $hasil;
    }

    private function formOptions(?Risalah $risalah = null): array
    {
        return [
            // Pegawai nonaktif (pensiun/mutasi) disembunyikan; yang cuti tetap muncul dan ditandai per tanggal rapat.
            // Pegawai nonaktif yang sudah tercatat di risalah tetap muncul agar tidak hilang saat disimpan.
            'anggota' => Anggota::where('status', Anggota::STATUS_AKTIF)
                ->when($risalah, fn ($q) => $q->orWhereIn('id', $risalah->idPetugas()))
                ->orderBy('nama')->get(['id', 'nama']),
            'unit'    => UnitKerja::orderBy('nama')->get(['id', 'nama']),
            'ruang'   => RuangRapat::orderBy('nama')->get(['id', 'nama']),
        ];
    }
}
