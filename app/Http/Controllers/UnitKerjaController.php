<?php

namespace App\Http\Controllers;

use App\Models\AlatKelengkapan;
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
