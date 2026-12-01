<?php

namespace App\Http\Controllers;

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
