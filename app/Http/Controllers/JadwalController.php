<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Risalah;
use App\Models\MasaSidang;
use Illuminate\Support\Facades\DB;


class JadwalController extends Controller
{
    public function viewAllData(Request $request)
    {
        return view('content.dataTable.allData');
    }


    public function viewMS()
    {
        $dataSidang = MasaSidang::all()->keyBy('id');

        return view('content.dataTable.masaSidang', compact('dataSidang'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'masa_sidang' => 'required|array',
            'masa_sidang.*.id' => 'required|integer',
            'masa_sidang.*.tanggal_mulai' => 'nullable|date',
            'masa_sidang.*.tanggal_selesai' => 'nullable|date',
        ]);

        $romawi = [
            1 => 'MS I',
            2 => 'MS II',
            3 => 'MS III',
            4 => 'MS IV',
            5 => 'MS V'
        ];

        $data = $request->masa_sidang;
        $prevEndDate = null;
        $prevNama = null;

        // Validasi Alur Antar Masa Sidang
        foreach ($data as $index => $item) {
            $id = (int) $item['id'];
            $namaSidang = $romawi[$id] ?? "MS {$id}";
            $startDate = !empty($item['tanggal_mulai']) ? Carbon::parse($item['tanggal_mulai']) : null;
            $endDate = !empty($item['tanggal_selesai']) ? Carbon::parse($item['tanggal_selesai']) : null;

            if ($startDate && $endDate && $endDate->lt($startDate)) {
                return response()->json([
                    'message' => "{$namaSidang}: Tanggal selesai tidak boleh sebelum tanggal mulai."
                ], 422);
            }

            if ($startDate) {
                if ($index > 0 && empty($prevEndDate)) {
                    return response()->json([
                        'message' => "{$namaSidang} belum dapat dimulai karena {$prevNama} belum memiliki tanggal selesai."
                    ], 422);
                }

                if ($prevEndDate && $startDate->lte($prevEndDate)) {
                    return response()->json([
                        'message' => "{$namaSidang} harus dimulai setelah {$prevNama} selesai (" . $prevEndDate->format('d/m/Y') . ")."
                    ], 422);
                }
            }

            if ($startDate) {
                $prevEndDate = $endDate;
                $prevNama = $namaSidang;
            }
        }

        // Eksekusi Update / Create ke Database (satu transaksi: semua tersimpan atau tidak sama sekali)
        DB::transaction(function () use ($data, $romawi) {
            foreach ($data as $item) {
                $id = (int) $item['id'];
                $startDate = $item['tanggal_mulai'] ?? null ?: null;
                $endDate = $item['tanggal_selesai'] ?? null ?: null;
                $tahun = $startDate ? (int) Carbon::parse($startDate)->format('Y') : null;

                MasaSidang::updateOrCreate(
                    ['id' => $id],
                    [
                        'nama' => $romawi[$id] ?? "MS {$id}",
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'tahun_sidang' => $tahun ? $tahun . '/' . ($tahun + 1) : null,
                    ]
                );
            }

            // Label masa sidang / masa reses di risalah mengikuti periode yang baru
            \App\Models\Risalah::sinkronMasaSidang();
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Data masa sidang berhasil diperbarui.'
        ], 200);
    }

    // Mengambil daftar tahun unik dari kolom tgl (format Y-m-d).
    // SUBSTR dipakai agar portabel (MySQL/MariaDB/SQLite) dan cukup satu query ringan.
    public function getListTahun()
    {
        $years = Risalah::query()
            ->whereNotNull('tgl')
            ->selectRaw('DISTINCT SUBSTR(tgl, 1, 4) AS tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun)
            ->filter()
            ->values();

        return response()->json($years);
    }

    public function getMasaSidangList()
    {
        $list = MasaSidang::orderBy('id', 'asc')->get();
        $defaultActiveId = 1;

        $tglJadwal = Risalah::max('tgl');

        if ($tglJadwal) {

            foreach ($list as $ms) {
                if ($ms->start_date) {
                    $start = $ms->start_date;
                    $end = $ms->end_date ?: Carbon::now()->toDateString();

                    if ($tglJadwal >= $start && $tglJadwal <= $end) {
                        $defaultActiveId = $ms->id;
                        break;
                    }
                }
            }
        } else {
            $lastConfigured = $list->whereNotNull('start_date')->last();
            if ($lastConfigured) {
                $defaultActiveId = $lastConfigured->id;
            }
        }

        return response()->json([
            'data' => $list,
            'default_active_id' => $defaultActiveId
        ]);
    }

    // Mengambil data jadwal berdasarkan masa sidang atau filter per tahun
    public function dataJadwal(Request $request)
    {
        $query = Risalah::query();
        $msId = $request->get('masa_sidang_id');
        $tahun = $request->get('tahun');

        if ($tahun) {
            // Filter semua data berdasarkan tahun
            $query->whereYear('tgl', $tahun);
        } elseif ($msId) {
            // Filter berdasarkan masa sidang
            $ms = MasaSidang::find($msId);

            if (!$ms || empty($ms->start_date)) {
                return response()->json([]);
            }

            // termasuk masa reses sesudahnya
            $ms->terapkanRentang($query);
        }

        $data = $query->orderBy('tgl', 'asc')->get();

        return response()->json($data);
    }
}
