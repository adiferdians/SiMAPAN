<?php

namespace App\Http\Controllers;

use App\Models\Risalah;
use App\Models\RuangRapat;
use Illuminate\Http\Request;

class RuangRapatController extends Controller
{
    public function index()
    {
        return view('content.ruangRapat.ruangRapat', [
            'ruang' => RuangRapat::orderBy('id')->paginate(10),
        ]);
    }

    /** Detail ringkas: lokasi + pemakaian (jumlah rapat, terakhir & berikutnya) */
    public function showRuangRapat($id)
    {
        $r = RuangRapat::findOrFail($id);
        $rapat = Risalah::where(fn ($q) => $q->where('ruang_rapat_id', $r->id)->orWhere('tempat', $r->nama));
        $hari = now()->toDateString();
        $nanti = (clone $rapat)->whereDate('tgl', '>=', $hari)->orderBy('tgl')->orderBy('jam')->limit(5)->get(['rapat', 'unit_kerja', 'tgl', 'jam']);
        $lalu = (clone $rapat)->whereDate('tgl', '<', $hari)->orderByDesc('tgl')->first(['tgl', 'jam']);
        $tgl = fn ($x) => $x ? \Carbon\Carbon::parse($x->tgl)->locale('id')->isoFormat('ddd, D MMM YYYY') . ($x->jam ? ' · ' . substr($x->jam, 0, 5) : '') : null;

        return view('content.partials.detail', [
            'ikon'   => 'mdi-door-open',
            'judul'  => $r->nama,
            'sub'    => collect(['Gedung ' . $r->gedung, $r->lantai !== null && $r->lantai !== '' ? 'Lantai ' . $r->lantai : null])->filter()->implode(' · '),
            'badges' => [],
            'info'   => [
                ['mdi-office-building-outline', 'Gedung', $r->gedung],
                ['mdi-stairs', 'Lantai', $r->lantai],
                ['mdi-file-document-multiple-outline', 'Rapat tercatat', (clone $rapat)->count() . ' rapat'],
                ['mdi-calendar-check-outline', 'Terakhir dipakai', $tgl($lalu)],
            ],
            'daftar' => [
                'judul'  => 'Jadwal berikutnya di ruang ini',
                'isi'    => $nanti->map(fn ($x) => [trim(($x->rapat ?: 'Rapat') . ' ' . $x->unit_kerja), $tgl($x)])->all(),
                'kosong' => 'Belum ada jadwal mendatang.',
            ],
        ]);
    }

    public function createRuangRapat()
    {
        return view('content.ruangRapat.createRuangRapat');
    }

    public function storeRuangRapat(Request $request)
    {
        if ($error = $this->validateJson($request->all(), [
            'nama'   => 'required',
            'gedung' => 'required',
        ])) {
            return $error;
        }

        $data = $request->only(['nama', 'gedung', 'lantai']);

        try {
            $request->id
                ? RuangRapat::findOrFail($request->id)->update($data)
                : RuangRapat::create($data);
        } catch (\Throwable $e) {
            return $this->serverError($e);
        }

        return $this->ok('Data berhasil diinputkan', $data, 201);
    }

    public function editRuangRapat($id)
    {
        return view('content.ruangRapat.updateRuangRapat', [
            'ruang' => RuangRapat::findOrFail($id),
        ]);
    }

    public function destroyRuangRapat($id)
    {
        return $this->deleteById(RuangRapat::class, $id);
    }
}
