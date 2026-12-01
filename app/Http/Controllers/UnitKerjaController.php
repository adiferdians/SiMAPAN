<?php

namespace App\Http\Controllers;

use App\Models\UnitKerja;
use Illuminate\Http\Request;

class UnitKerjaController extends Controller
{
    public function index()
    {
        return view('content.unitKerja.unitKerja', [
            'unit' => UnitKerja::orderBy('id')->paginate(10),
        ]);
    }

    public function createUnitKerja()
    {
        return view('content.unitKerja.createUnitKerja');
    }

    public function storeUnitKerja(Request $request)
    {
        if ($error = $this->validateJson($request->all(), [
            'nama'      => 'required',
            'deskripsi' => 'required',
        ])) {
            return $error;
        }

        $data = $request->only(['nama', 'deskripsi']);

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
            'unit' => UnitKerja::findOrFail($id),
        ]);
    }

    public function destroyUnitKerja($id)
    {
        return $this->deleteById(UnitKerja::class, $id);
    }
}
