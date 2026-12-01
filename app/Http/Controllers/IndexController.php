<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\CutiAnggota;
use App\Models\MasaSidang;
use App\Models\Risalah;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class IndexController extends Controller
{
    public function index()
    {
        return view('index', [
            'cuti'        => Anggota::where('status', 'cuti')
                ->orWhereIn('id', CutiAnggota::padaTanggal(Carbon::today())->pluck('anggota_id'))
                ->count(),
            'anggota'     => Anggota::count(),
            'akanDatang'  => Risalah::whereDate('tgl', Carbon::today())->count(),
            'dalamProses' => Risalah::whereIn('status', Risalah::STATUS_PROSES)->count(),
            'selesai'     => Risalah::where('status', Risalah::STATUS_VALIDASI)
                ->whereDate('tgl', '>=', Carbon::today()->subDays(30))
                ->count(),
        ]);
    }

    public function getAgenda(Request $request)
    {
        // FullCalendar mengirim ISO8601 (mis. 2026-11-30T00:00:00+07:00); kolom tgl berformat Y-m-d
        // Ambil bagian tanggal saja (10 karakter pertama) agar tahan terhadap zona waktu / encoding '+'.
        $start = $this->dateOnly($request->start) ?? Carbon::today()->startOfMonth()->toDateString();
        $end   = $this->dateOnly($request->end) ?? Carbon::today()->endOfMonth()->toDateString();

        $events = Risalah::whereBetween('tgl', [$start, $end])
            ->orderBy('tgl')
            ->orderBy('jam')
            ->get(['id', 'rapat', 'tgl', 'jam', 'status'])
            ->map(function (Risalah $risalah) {
                [$color, $textColor] = match (true) {
                    $risalah->status === Risalah::STATUS_BELUM            => ['#0d6efd', '#fff'],
                    in_array($risalah->status, Risalah::STATUS_PROSES)    => ['#ffc107', '#000'],
                    $risalah->status === Risalah::STATUS_VALIDASI         => ['#198754', '#fff'],
                    default                                               => ['#777777', '#fff'],
                };

                return [
                    'id'              => $risalah->id,
                    'title'           => $risalah->rapat,
                    'start'           => Carbon::parse(Carbon::parse($risalah->tgl)->toDateString() . ' ' . $risalah->jam)->toIso8601String(),
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'textColor'       => $textColor,
                ];
            });

        return response()->json($events);
    }

    private function dateOnly($value): ?string
    {
        $date = substr((string) $value, 0, 10);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
    }

    /**
     * Beban kerja pegawai dalam satu masa sidang (atau rentang tanggal):
     * jumlah tugas sebagai perekam, transkrip, dan editor.
     */
    public function bebanKerja(Request $request)
    {
        // Opsi: hanya masa sidang yang masih punya risalah belum tervalidasi
        $opsi = MasaSidang::masihAdaRisalahBelumValidasi()
            ->orderByDesc('start_date')
            ->get(['id', 'nama', 'tahun_sidang', 'start_date', 'end_date']);

        if ($request->filled('masa_sidang_id')) {
            $ms = MasaSidang::find($request->masa_sidang_id);
        } else {
            $aktif = $this->masaSidangAktifId();
            $ms = $opsi->firstWhere('id', $aktif) ?? $opsi->first();
        }

        $formatOpsi = $opsi->map(fn ($m) => [
            'id'      => $m->id,
            'label'   => $m->label,
            'rentang' => Carbon::parse($m->start_date)->locale('id')->isoFormat('D MMM YYYY') . ' – '
                . ($m->end_date ? Carbon::parse($m->end_date)->locale('id')->isoFormat('D MMM YYYY') : 'sekarang'),
        ])->values();

        if (! $ms) {
            return response()->json(['masa_sidang' => null, 'terpilih' => null, 'opsi' => $formatOpsi, 'maks' => 0, 'data' => []]);
        }

        $query = Risalah::query();
        if ($ms->start_date) {
            $ms->end_date
                ? $query->whereBetween('tgl', [$ms->start_date, $ms->end_date])
                : $query->whereDate('tgl', '>=', $ms->start_date);
        } else {
            $query->whereYear('tgl', Carbon::today()->year);
        }

        $hasil = [];
        $tambah = function ($nama, $peran) use (&$hasil) {
            $nama = trim((string) $nama);
            if ($nama === '') {
                return;
            }
            $hasil[$nama] ??= ['nama' => $nama, 'perekam' => 0, 'transkrip' => 0, 'editor' => 0, 'total' => 0];
            $hasil[$nama][$peran]++;
            $hasil[$nama]['total']++;
        };

        $query->get(Risalah::KOLOM_PETUGAS)->each(function ($r) use ($tambah) {
            $tambah($r->perekam_1, 'perekam');
            $tambah($r->perekam_2, 'perekam');
            $tambah($r->transkrip, 'transkrip');
            $tambah($r->editor, 'editor');
        });

        $data = collect($hasil)->sortByDesc('total')->values();

        return response()->json([
            'masa_sidang' => $ms->label,
            'terpilih'    => $ms->id,
            'opsi'        => $formatOpsi,
            'maks'        => (int) ($data->max('total') ?? 0),
            'data'        => $data,
        ]);
    }

    private function masaSidangAktifId(): ?int
    {
        $hariIni = Carbon::today()->toDateString();

        $aktif = MasaSidang::whereNotNull('start_date')
            ->whereDate('start_date', '<=', $hariIni)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $hariIni))
            ->orderByDesc('start_date')
            ->value('id');

        return $aktif ?: MasaSidang::whereNotNull('start_date')->orderByDesc('start_date')->value('id');
    }
}
