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
            ->when($masaSidang && $masaSidang->start_date, function ($q) use ($masaSidang) {
                $q->whereBetween('tgl', [$masaSidang->start_date, $masaSidang->end_date ?: Carbon::today()->toDateString()]);
            })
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
            'unit_kerja' => 'required',
            'tgl'        => 'required|date',
            'jam'        => 'required',
            'tempat'     => 'required',
            'perekam_1'  => 'required',
            'rapat'      => 'required',
            'agenda'     => 'required',
        ])) {
            return $error;
        }

        $data = $request->only([
            'unit_kerja', 'tgl', 'jam', 'tempat', 'perekam_1', 'perekam_2',
            'transkrip', 'editor', 'rapat', 'agenda',
        ]);
        $data['status'] = $request->status ?: Risalah::STATUS_BELUM;
        $data['masa_sidang'] = MasaSidang::namaUntukTanggal($request->tgl);

        // Cek bentrok jadwal (perekam / ruang / cuti). Bisa diabaikan bila user sudah konfirmasi.
        if (! $request->boolean('abaikan_bentrok')) {
            $bentrok = $this->cekBentrok($data, $request->id ? (int) $request->id : null);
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
            if ($request->id) {
                $risalah = Risalah::findOrFail($request->id);
                $statusLama = $risalah->status;
                $risalah->update($data);
                RisalahStatusLog::catat($risalah, $statusLama, $risalah->status);
            } else {
                $risalah = Risalah::create($data);
                RisalahStatusLog::catat($risalah, null, $risalah->status);
            }
        } catch (\Throwable $e) {
            return $this->serverError($e);
        }

        return $this->ok('Data berhasil diinputkan', $data, 201);
    }

    public function showRisalah($id)
    {
        return view('content.risalah.viewRisalah', [
            'risalah' => Risalah::with(['statusLogs', 'lampirans'])->findOrFail($id),
        ]);
    }

    public function editRisalah($id)
    {
        return view('content.risalah.editRisalah', $this->formOptions() + [
            'risalah' => Risalah::findOrFail($id),
        ]);
    }

    public function changeStatus(Request $request, $id)
    {
        if ($error = $this->validateJson($request->all(), ['status' => 'required'])) {
            return $error;
        }

        $risalah = Risalah::findOrFail($id);
        $statusLama = $risalah->status;
        $risalah->update(['status' => $request->status]);
        RisalahStatusLog::catat($risalah, $statusLama, $risalah->status);

        return $this->ok('Status berhasil diubah', ['status' => $risalah->status], 201);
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
    private function cekBentrok(array $data, ?int $abaikanId = null): array
    {
        $pesan = [];
        $tgl = Carbon::parse($data['tgl'])->toDateString();
        $menit = fn ($jam) => preg_match('/^(\d{1,2}):(\d{2})/', (string) $jam, $m) ? ((int) $m[1]) * 60 + (int) $m[2] : null;
        $jamBaru = $menit($data['jam'] ?? null);

        $perekamBaru = collect([$data['perekam_1'] ?? null, $data['perekam_2'] ?? null])
            ->map(fn ($n) => mb_strtolower(trim((string) $n)))->filter()->values();
        $tempatBaru = mb_strtolower(trim((string) ($data['tempat'] ?? '')));

        $lain = Risalah::whereDate('tgl', $tgl)
            ->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId))
            ->get(['id', 'rapat', 'jam', 'tempat', 'perekam_1', 'perekam_2']);

        foreach ($lain as $r) {
            $jamLain = $menit($r->jam);
            if ($jamBaru === null || $jamLain === null || abs($jamBaru - $jamLain) >= self::JEDA_BENTROK_MENIT) {
                continue;
            }

            if ($tempatBaru !== '' && mb_strtolower(trim((string) $r->tempat)) === $tempatBaru) {
                $pesan[] = "Ruang {$r->tempat} sudah dipakai untuk \"{$r->rapat}\" pukul {$r->jam}.";
            }

            $sama = collect([$r->perekam_1, $r->perekam_2])
                ->filter()
                ->filter(fn ($n) => $perekamBaru->contains(mb_strtolower(trim($n))));
            foreach ($sama as $nama) {
                $pesan[] = "{$nama} sudah bertugas merekam \"{$r->rapat}\" pukul {$r->jam}.";
            }
        }

        $petugas = collect(Risalah::KOLOM_PETUGAS)->map(fn ($k) => trim((string) ($data[$k] ?? '')))->filter()->unique();
        $cuti = collect(CutiAnggota::namaCutiPada($tgl))->map(fn ($n) => mb_strtolower($n));
        foreach ($petugas as $nama) {
            if ($cuti->contains(mb_strtolower($nama))) {
                $pesan[] = "{$nama} sedang cuti pada tanggal tersebut.";
            }
        }

        return array_values(array_unique($pesan));
    }

    /**
     * Data dropdown untuk form create/edit risalah.
     */
    private function formOptions(): array
    {
        return [
            'anggota' => Anggota::where('status', 'aktif')->orderBy('nama')->get(['id', 'nama']),
            'unit'    => UnitKerja::orderBy('nama')->get(['id', 'nama']),
            'ruang'   => RuangRapat::orderBy('nama')->get(['id', 'nama']),
        ];
    }
}
