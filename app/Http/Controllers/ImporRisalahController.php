<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Services\ImporRisalahExcel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Impor jadwal risalah dari rekap Excel lewat web (khusus admin):
 * unggah -> pratinjau (+ pemetaan nama) -> simpan. Logika sama dengan perintah risalah:impor.
 */
class ImporRisalahController extends Controller
{
    private const FOLDER = 'impor-risalah';

    public function form()
    {
        $this->wajibAdmin();

        return view('content.risalah.imporRisalah');
    }

    /** Unggah file baru, atau baca ulang file yang sudah diunggah (token) dengan pemetaan nama terbaru */
    public function pratinjau(Request $request): JsonResponse
    {
        $this->wajibAdmin();
        $request->validate([
            'file'   => 'required_without:token|file|max:5120',
            'token'  => ['required_without:file', 'nullable', 'regex:/^[A-Za-z0-9]{40}$/'],
            'peta'   => 'nullable|array',
            'peta.*' => 'nullable|integer',
        ], [
            'file.max'              => 'Ukuran file maksimal 5 MB.',
            'file.required_without' => 'Pilih file Excel terlebih dahulu.',
        ]);

        if ($request->hasFile('file')) {
            if (strtolower($request->file('file')->getClientOriginalExtension()) !== 'xlsx') {
                return response()->json(['message' => 'File harus berformat .xlsx.'], 422);
            }
            $this->bersihkanFileLama();
            $token = Str::random(40);
            $request->file('file')->storeAs(self::FOLDER, $token . '.xlsx', 'local');
        } else {
            $token = $request->input('token');
        }

        $path = $this->pathToken($token);
        if (! $path) {
            return response()->json(['message' => 'File unggahan sudah tidak tersedia. Unggah ulang.'], 422);
        }

        try {
            $impor = new ImporRisalahExcel(null, $request->input('peta', []));
            ['baris' => $baris, 'lewat' => $lewat] = $impor->baca($path);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => $this->pesanGagalBaca($e)], 422);
        }

        if (! $baris) {
            return response()->json(['message' => 'Tidak ada baris jadwal yang terbaca. Pastikan baris pertama berisi judul kolom (Unit kerja, Tanggal, Waktu, ...).'], 422);
        }

        $master = $impor->masterBaru($baris);
        $teks = fn ($p) => $p ? ['teks' => $p['teks'], 'cocok' => collect($p['orang'])->every(fn ($o) => $o['id'])] : null;
        $rows = collect($baris)->map(fn ($b, $no) => [
            'no'        => $no,
            'tgl'       => $b['tgl'],
            'jam'       => $b['jam'],
            'unit'      => $b['unit_kerja'],
            'unit_baru' => in_array($b['unit_kerja'], $master['unit'], true),
            'tempat'    => $b['tempat'],
            'ruang_teks' => in_array($b['tempat'], $master['ruang'], true),
            'rapat'     => $b['rapat'],
            'status'    => $b['status'],
            'perekam'   => $teks($this->gabungPerekam($b)),
            'transkrip' => $teks($b['transkrip']),
            'editor'    => $teks($b['editor']),
            'validator' => $teks($b['validator']),
            'durasi'    => $b['durasi_menit'],
            'catatan'   => $b['catatan'],
            'duplikat'  => $impor->sudahAda($b),
        ])->values();

        return response()->json([
            'token'   => $token,
            'nama'    => collect($impor->nama)->sortBy('panggilan', SORT_NATURAL | SORT_FLAG_CASE)->map(fn ($n) => [
                'panggilan' => $n['panggilan'],
                'id'        => $n['id'],
                'anggota'   => $n['anggota'],
                'ambigu'    => $n['ambigu'],
                'sumber'    => $n['sumber'],
            ])->values(),
            'anggota' => Anggota::orderBy('nama')->get(['id', 'nama', 'status']),
            'baris'   => $rows,
            'lewat'   => count($lewat),
            'master'  => $master,
        ]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $this->wajibAdmin();
        $request->validate([
            'token'  => ['required', 'regex:/^[A-Za-z0-9]{40}$/'],
            'peta'   => 'nullable|array',
            'peta.*' => 'nullable|integer',
        ]);

        $path = $this->pathToken($request->input('token'));
        if (! $path) {
            return response()->json(['message' => 'File unggahan sudah tidak tersedia. Unggah ulang.'], 422);
        }

        try {
            $impor = new ImporRisalahExcel(null, $request->input('peta', []));
            ['baris' => $baris] = $impor->baca($path);
            $hasil = $impor->simpan($baris, Auth::user());
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal menyimpan, tidak ada data yang masuk. ' . $this->pesanGagalBaca($e)], 422);
        }

        Storage::disk('local')->delete(self::FOLDER . '/' . $request->input('token') . '.xlsx');

        return response()->json($hasil);
    }

    // ===================================================================

    private function wajibAdmin(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Hanya admin yang dapat mengimpor data.');
    }

    private function pathToken(string $token): ?string
    {
        $relatif = self::FOLDER . '/' . $token . '.xlsx';

        return Storage::disk('local')->exists($relatif) ? Storage::disk('local')->path($relatif) : null;
    }

    /** File unggahan yang tidak dilanjutkan dihapus setelah 1 hari */
    private function bersihkanFileLama(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files(self::FOLDER) as $f) {
            if ($disk->lastModified($f) < now()->subDay()->getTimestamp()) {
                $disk->delete($f);
            }
        }
    }

    private function gabungPerekam(array $b): ?array
    {
        $p = array_values(array_filter([$b['perekam_1'], $b['perekam_2']]));
        if (! $p) {
            return null;
        }

        return [
            'teks'  => collect($p)->pluck('teks')->implode(', '),
            'orang' => collect($p)->pluck('orang')->flatten(1)->all(),
        ];
    }

    private function pesanGagalBaca(\Throwable $e): string
    {
        if (! class_exists(\ZipArchive::class)) {
            return 'Ekstensi PHP "zip" belum aktif di server.';
        }

        return 'File tidak dapat dibaca: ' . Str::limit($e->getMessage(), 150);
    }
}
