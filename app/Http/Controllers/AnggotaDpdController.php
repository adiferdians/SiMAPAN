<?php

namespace App\Http\Controllers;

use App\Models\AnggotaDpd;
use App\Services\ImporRisalahExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Master Anggota DPD RI (senator). Semua pengguna bisa melihat; ubah/hapus/impor khusus admin.
 * Nama disimpan persis (beserta gelar) seperti dipakai di dokumen urutan pembicara.
 */
class AnggotaDpdController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('cari', ''));

        return view('content.anggotaDpd.anggotaDpd', [
            'data' => AnggotaDpd::query()
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%{$q}%")
                    ->orWhere('provinsi', 'like', "%{$q}%")->orWhere('keterangan', 'like', "%{$q}%")))
                ->orderByDesc('aktif')->orderBy('nama')
                ->paginate(15)->withQueryString(),
            'cari' => $q,
            'total' => AnggotaDpd::count(),
        ]);
    }

    public function create()
    {
        $this->wajibAdmin();

        return view('content.anggotaDpd._form', ['a' => null]);
    }

    public function edit($id)
    {
        $this->wajibAdmin();

        return view('content.anggotaDpd._form', ['a' => AnggotaDpd::findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $this->wajibAdmin();
        if ($error = $this->validateJson($request->all(), [
            'id'         => 'nullable|integer|exists:anggota_dpds,id',
            'nama'       => 'required|string|max:255',
            'provinsi'   => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'aktif'      => 'nullable|boolean',
        ], ['nama.required' => 'Nama anggota wajib diisi.'])) {
            return $error;
        }

        $data = [
            'nama'       => preg_replace('/\s+/u', ' ', trim($request->nama)),
            'provinsi'   => trim((string) $request->provinsi) ?: null,
            'keterangan' => trim((string) $request->keterangan) ?: null,
            'aktif'      => $request->has('aktif') ? $request->boolean('aktif') : true,
        ];
        $ganda = AnggotaDpd::where('nama', $data['nama'])->when($request->id, fn ($q) => $q->whereKeyNot($request->id))->exists();
        if ($ganda) {
            return response()->json(['success' => false, 'messages' => 'Nama ini sudah ada di data Anggota DPD.'], 422);
        }

        $request->id ? AnggotaDpd::findOrFail($request->id)->update($data) : AnggotaDpd::create($data);

        return $this->ok('Data Anggota DPD disimpan', $data, 201);
    }

    public function destroy($id)
    {
        $this->wajibAdmin();

        return $this->deleteById(AnggotaDpd::class, $id);
    }

    public function formImpor()
    {
        $this->wajibAdmin();

        return view('content.anggotaDpd._impor');
    }

    /**
     * Impor dari Excel: baris pertama judul kolom (Nama wajib; Provinsi, Keterangan opsional).
     * Nama yang sudah ada dilewati (data lama tidak ditimpa).
     */
    public function impor(Request $request)
    {
        $this->wajibAdmin();
        if ($error = $this->validateJson($request->all(), ['file' => 'required|file|max:5120'], [
            'file.required' => 'Pilih file Excel terlebih dahulu.', 'file.max' => 'Ukuran file maksimal 5 MB.',
        ])) {
            return $error;
        }
        if (! in_array(strtolower($request->file('file')->getClientOriginalExtension()), ['xlsx', 'xls', 'csv'], true)) {
            return response()->json(['success' => false, 'messages' => 'File harus berformat .xlsx, .xls, atau .csv.'], 422);
        }

        try {
            $baris = ImporRisalahExcel::muatTanpaPeringatanBasedir($request->file('file')->getRealPath())
                ->getSheet(0)->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'messages' => 'File tidak dapat dibaca.'], 422);
        }

        // cari baris judul (mengandung "nama") pada 10 baris pertama
        $kolom = null;
        foreach (array_slice($baris, 0, 10, true) as $i => $r) {
            $kunci = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $r);
            $n = array_search('nama', $kunci, true);
            if ($n === false) {
                $n = collect($kunci)->search(fn ($v) => str_starts_with($v, 'nama'));
            }
            if ($n !== false) {
                $cari = fn (string $awal) => collect($kunci)->search(fn ($v) => str_starts_with($v, $awal));
                $kolom = ['baris' => $i, 'nama' => $n, 'provinsi' => $cari('prov'), 'keterangan' => $cari('ket') ?: $cari('alat')];
                break;
            }
        }
        if (! $kolom) {
            return response()->json(['success' => false, 'messages' => 'Kolom "Nama" tidak ditemukan pada baris judul.'], 422);
        }

        $ada = AnggotaDpd::pluck('nama')->map(fn ($n) => mb_strtolower($n))->flip();
        $dibuat = 0;
        $lewat = 0;
        foreach (array_slice($baris, $kolom['baris'] + 1) as $r) {
            $nama = preg_replace('/\s+/u', ' ', trim((string) ($r[$kolom['nama']] ?? '')));
            if ($nama === '' || ctype_digit($nama)) {
                continue;
            }
            if (isset($ada[mb_strtolower($nama)])) {
                $lewat++;
                continue;
            }
            AnggotaDpd::create([
                'nama'       => mb_substr($nama, 0, 255),
                'provinsi'   => $kolom['provinsi'] !== false ? (trim((string) ($r[$kolom['provinsi']] ?? '')) ?: null) : null,
                'keterangan' => $kolom['keterangan'] !== false ? (trim((string) ($r[$kolom['keterangan']] ?? '')) ?: null) : null,
                'aktif'      => true,
            ]);
            $ada[mb_strtolower($nama)] = true;
            $dibuat++;
        }

        return $this->ok("{$dibuat} anggota ditambahkan" . ($lewat ? ", {$lewat} sudah ada (dilewati)" : '') . '.', ['dibuat' => $dibuat, 'lewat' => $lewat]);
    }

    private function wajibAdmin(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Hanya admin yang dapat mengubah data Anggota DPD.');
    }
}
