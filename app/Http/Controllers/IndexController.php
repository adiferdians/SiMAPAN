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
        $hari = Carbon::today();
        $batas30 = $hari->copy()->subDays(30)->toDateString();

        // Pegawai aktif yang sedang cuti / dinas luar hari ini (nama + jenis + sampai kapan)
        $cutiList = CutiAnggota::padaTanggal($hari)
            ->whereHas('anggota', fn ($q) => $q->where('status', Anggota::STATUS_AKTIF))
            ->with('anggota:id,nama')
            ->orderBy('selesai')
            ->get()
            ->unique('anggota_id')
            ->values();

        // Rapat hari ini & rapat berikutnya
        $rapatHariIni = Risalah::whereDate('tgl', $hari)->orderBy('jam')->get(['id', 'jam', 'unit_kerja', 'rapat']);
        $sekarang = now()->format('H:i');
        $rapatBerikut = $rapatHariIni->first(fn ($r) => $r->jam >= $sekarang);

        // Rincian risalah dalam proses per tahap (urut alur kerja)
        $perTahap = Risalah::whereIn('status', Risalah::STATUS_PROSES)
            ->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $rincianProses = collect(['Perekaman', 'Transkripsi', 'Risalah Sementara'])
            ->map(fn ($st) => ['status' => $st, 'jumlah' => (int) ($perTahap[$st] ?? 0)]);

        return view('index', [
            'cuti'          => $cutiList->count(),
            'cutiList'      => $cutiList,
            'anggota'       => Anggota::where('status', Anggota::STATUS_AKTIF)->count(),
            'akanDatang'    => $rapatHariIni->count(),
            'rapatBerikut'  => $rapatBerikut,
            'rapatTerakhir' => $rapatHariIni->last(),
            'dalamProses'   => $rincianProses->sum('jumlah'),
            'rincianProses' => $rincianProses,
            // Tervalidasi dalam 30 hari terakhir menurut tanggal validasi
            // (data lama tanpa tanggal validasi memakai tanggal rapat)
            'selesai'       => Risalah::where('status', Risalah::STATUS_VALIDASI)
                ->where(fn ($q) => $q->whereDate('tgl_validasi', '>=', $batas30)
                    ->orWhere(fn ($w) => $w->whereNull('tgl_validasi')->whereDate('tgl', '>=', $batas30)))
                ->count(),
            'hariIni'       => $hari->toDateString(),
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
        $daftar = MasaSidang::daftarBertanggal();
        $opsi = MasaSidang::masihAdaRisalahBelumValidasi()->sortByDesc('start_date')->values();

        if ($request->filled('masa_sidang_id')) {
            $ms = MasaSidang::find($request->masa_sidang_id);
        } else {
            $aktif = $this->masaSidangAktifId();
            $ms = $opsi->firstWhere('id', $aktif) ?? $opsi->first();
        }

        $formatOpsi = $opsi->map(function ($m) use ($daftar) {
            [$mulai, $akhir] = $m->rentangDenganReses($daftar);

            return [
                'id'      => $m->id,
                'label'   => $m->label,
                // rentang termasuk masa reses sesudahnya
                'rentang' => Carbon::parse($mulai)->locale('id')->isoFormat('D MMM YYYY') . ' – '
                    . ($akhir ? Carbon::parse($akhir)->locale('id')->isoFormat('D MMM YYYY') : 'sekarang') . ' (termasuk reses)',
            ];
        })->values();

        if (! $ms) {
            return response()->json(['masa_sidang' => null, 'terpilih' => null, 'opsi' => $formatOpsi, 'maks' => 0, 'data' => []]);
        }

        $query = Risalah::query();
        if ($ms->start_date) {
            $ms->terapkanRentang($query, $daftar);
        } else {
            $query->whereYear('tgl', Carbon::today()->year);
        }

        // Dihitung per ID pegawai (nama lama tanpa ID dihitung per nama)
        $namaKini = Anggota::withTrashed()->pluck('nama', 'id');
        $hasil = [];
        $tambah = function ($id, $nama, $peran, float $menit = 0) use (&$hasil, $namaKini) {
            $nama = trim((string) ($id ? ($namaKini[$id] ?? $nama) : $nama));
            if ($nama === '' || $nama === '-') {
                return;
            }
            $kunci = $id ? 'id:' . $id : 'nm:' . mb_strtolower($nama);
            $hasil[$kunci] ??= ['nama' => $nama, 'perekam' => 0, 'transkrip' => 0, 'editor' => 0, 'total' => 0, 'menit_transkrip' => 0];
            $hasil[$kunci][$peran]++;
            $hasil[$kunci]['menit_transkrip'] += $menit;
            $hasil[$kunci]['total']++;
        };

        $query->with('petugas')->get()->each(function (Risalah $r) use ($tambah) {
            $p = $r->petugasEfektif();
            $transkrip = $p->where('peran', 'transkrip');
            // Durasi rapat untuk peran transkrip, dibagi rata bila transkrip lebih dari satu orang
            $bagian = $transkrip->count() ? (int) $r->durasi_menit / $transkrip->count() : 0;
            foreach ($p as $o) {
                if (in_array($o->peran, Risalah::PERAN_TUGAS, true)) {
                    $tambah($o->anggota_id, $o->nama, $o->peran, $o->peran === 'transkrip' ? $bagian : 0);
                }
            }
        });

        foreach ($hasil as &$h) {
            $h['menit_transkrip'] = (int) round($h['menit_transkrip']);
        }
        unset($h);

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
