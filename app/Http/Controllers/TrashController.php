<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Risalah;
use App\Models\RuangRapat;
use App\Models\UnitKerja;
use App\Models\UrutanPembicara;
use Illuminate\Support\Facades\Auth;

/**
 * Data terhapus (soft delete): lihat, pulihkan, atau hapus permanen.
 */
class TrashController extends Controller
{
    private const TIPE = [
        'risalah'     => [Risalah::class, 'Risalah'],
        'anggota'     => [Anggota::class, 'Anggota'],
        'unit-kerja'  => [UnitKerja::class, 'Unit Kerja'],
        'ruang-rapat' => [RuangRapat::class, 'Ruang Rapat'],
        'urutan-pembicara' => [UrutanPembicara::class, 'Urutan Pembicara'],
    ];

    public function index()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $data = [
            'risalah'     => Risalah::onlyTrashed()->latest('deleted_at')->get()
                ->map(fn ($r) => ['id' => $r->id, 'judul' => $r->rapat, 'ket' => trim($r->tgl . ' ' . $r->jam . ' · ' . $r->unit_kerja), 'deleted_at' => $r->deleted_at]),
            'anggota'     => Anggota::onlyTrashed()->latest('deleted_at')->get()
                ->map(fn ($r) => ['id' => $r->id, 'judul' => $r->nama, 'ket' => trim($r->nip . ' · ' . $r->jabatan), 'deleted_at' => $r->deleted_at]),
            'unit-kerja'  => UnitKerja::onlyTrashed()->latest('deleted_at')->get()
                ->map(fn ($r) => ['id' => $r->id, 'judul' => $r->nama, 'ket' => $r->deskripsi, 'deleted_at' => $r->deleted_at]),
            'ruang-rapat' => RuangRapat::onlyTrashed()->latest('deleted_at')->get()
                ->map(fn ($r) => ['id' => $r->id, 'judul' => $r->nama, 'ket' => trim('Gedung ' . $r->gedung . ' · Lantai ' . $r->lantai), 'deleted_at' => $r->deleted_at]),
            'urutan-pembicara' => UrutanPembicara::onlyTrashed()->withCount('baris')->latest('deleted_at')->get()
                ->map(fn ($r) => ['id' => $r->id, 'judul' => $r->nama_rapat ?: 'Tanpa nama rapat',
                    'ket' => trim(($r->tgl ? $r->tgl->locale('id')->isoFormat('D MMM YYYY') . ' · ' : '') . $r->baris_count . ' pembicara'),
                    'oleh' => $r->dihapus_oleh, 'deleted_at' => $r->deleted_at]),
        ];

        return view('content.trash.trash', ['data' => $data, 'label' => collect(self::TIPE)->map(fn ($t) => $t[1])]);
    }

    public function restore(string $tipe, $id)
    {
        if (! Auth::user()->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Hanya admin yang dapat memulihkan data.'], 403);
        }

        [$model] = $this->tipe($tipe);
        $item = $model::onlyTrashed()->findOrFail($id);
        $item->restore();

        return $this->ok('Data berhasil dipulihkan');
    }

    public function forceDelete(string $tipe, $id)
    {
        if (! Auth::user()->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Hanya admin yang dapat menghapus permanen.'], 403);
        }

        [$model] = $this->tipe($tipe);
        $model::onlyTrashed()->findOrFail($id)->forceDelete();

        return $this->ok('Data dihapus permanen');
    }

    private function tipe(string $tipe): array
    {
        abort_unless(isset(self::TIPE[$tipe]), 404);

        return self::TIPE[$tipe];
    }
}
