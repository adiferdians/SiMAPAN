<?php

namespace App\Http\Controllers;

use App\Models\AlatKelengkapan;
use App\Models\Risalah;
use App\Models\UnitKerja;
use Illuminate\Http\Request;

class UnitKerjaController extends Controller
{
    public function index()
    {
        return view('content.unitKerja.unitKerja', [
            'unit' => UnitKerja::with('alatKelengkapan')->orderBy('id')->paginate(10),
        ]);
    }

    /** Detail ringkas: alkel terhubung + jumlah & rapat terakhir/berikutnya */
    public function showUnitKerja($id)
    {
        $u = UnitKerja::with('alatKelengkapan')->findOrFail($id);
        $rapat = Risalah::where(fn ($q) => $q->where('unit_kerja_id', $u->id)->orWhere('unit_kerja', $u->nama));
        $hari = now()->toDateString();
        $lalu = (clone $rapat)->whereDate('tgl', '<=', $hari)->orderByDesc('tgl')->orderByDesc('jam')->limit(5)->get(['rapat', 'tgl', 'jam', 'status']);
        $nanti = (clone $rapat)->whereDate('tgl', '>', $hari)->orderBy('tgl')->orderBy('jam')->first(['rapat', 'tgl', 'jam']);
        $tgl = fn ($r) => $r ? \Carbon\Carbon::parse($r->tgl)->locale('id')->isoFormat('ddd, D MMM YYYY') . ($r->jam ? ' · ' . substr($r->jam, 0, 5) : '') : null;

        return view('content.partials.detail', [
            'ikon'   => 'mdi-domain',
            'judul'  => $u->nama,
            'sub'    => $u->deskripsi,
            'badges' => $u->alatKelengkapan ? [[$u->alatKelengkapan->label, 'role', 'mdi-sitemap-outline']] : [],
            'info'   => [
                ['mdi-sitemap-outline', 'Alat kelengkapan', $u->alatKelengkapan?->nama],
                ['mdi-file-document-multiple-outline', 'Jumlah rapat tercatat', (clone $rapat)->count() . ' rapat'],
                ['mdi-calendar-check-outline', 'Rapat terakhir', $tgl($lalu->first())],
                ['mdi-calendar-arrow-right', 'Rapat berikutnya', $tgl($nanti)],
            ],
            'daftar' => [
                'judul'  => '5 rapat terakhir',
                'isi'    => $lalu->map(fn ($r) => [$r->rapat ?: 'Rapat', $tgl($r) . ' · ' . $r->status])->all(),
                'kosong' => 'Belum ada rapat tercatat untuk unit ini.',
            ],
        ]);
    }

    public function createUnitKerja()
    {
        return view('content.unitKerja.createUnitKerja', ['alkel' => AlatKelengkapan::orderBy('urut')->get()]);
    }

    public function storeUnitKerja(Request $request)
    {
        if ($error = $this->validateJson($request->all(), [
            'nama'      => 'required',
            'deskripsi' => 'required',
            'alat_kelengkapan_id' => 'nullable|integer|exists:alat_kelengkapans,id',
        ])) {
            return $error;
        }

        $data = $request->only(['nama', 'deskripsi']) + ['alat_kelengkapan_id' => $request->alat_kelengkapan_id ?: null];

        try {
            $request->id
                ? UnitKerja::findOrFail($request->id)->update($data)
                : UnitKerja::create($data);
        } catch (\Throwable $e) {
            return $this->serverError($e);
        }

        return $this->ok('Data berhasil diinputkan', $data, 201);
    }

    public function editUnitKerja($id)
    {
        return view('content.unitKerja.updateUnitKerja', [
            'unit'  => UnitKerja::findOrFail($id),
            'alkel' => AlatKelengkapan::orderBy('urut')->get(),
        ]);
    }

    public function destroyUnitKerja($id)
    {
        return $this->deleteById(UnitKerja::class, $id);
    }
}
