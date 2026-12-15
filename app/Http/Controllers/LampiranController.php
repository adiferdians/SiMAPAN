<?php

namespace App\Http\Controllers;

use App\Models\Risalah;
use App\Models\RisalahLampiran;
use App\Models\RisalahPerubahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lampiran hasil risalah: hanya file PDF atau Word (.docx).
 * File disimpan di disk privat (storage/app/lampiran-risalah) dan hanya bisa
 * diunduh oleh pengguna yang login.
 */
class LampiranController extends Controller
{
    public const MAKS_KB = 20480; // 20 MB

    public function store(Request $request, $risalahId)
    {
        $risalah = Risalah::findOrFail($risalahId);

        if ($error = $this->validateJson($request->all(), [
            'file' => [
                'required',
                'file',
                'max:' . self::MAKS_KB,
                function ($attribute, $file, $fail) {
                    $ext = strtolower($file->getClientOriginalExtension());
                    $mime = $file->getMimeType();
                    $mimeOk = [
                        'pdf'  => ['application/pdf'],
                        'docx' => [
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/zip',
                            'application/octet-stream',
                        ],
                    ];
                    if (! isset($mimeOk[$ext]) || ! in_array($mime, $mimeOk[$ext], true)) {
                        $fail('File harus berformat PDF (.pdf) atau Word (.docx).');
                    }
                },
            ],
        ])) {
            return $error;
        }

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('lampiran-risalah/' . $risalah->id, Str::uuid() . '.' . $ext, 'local');

        $lampiran = RisalahLampiran::create([
            'risalah_id'      => $risalah->id,
            'nama_asli'       => mb_substr($file->getClientOriginalName(), 0, 250),
            'path'            => $path,
            'ekstensi'        => $ext,
            'ukuran'          => $file->getSize(),
            'anggota_id'      => Auth::id(),
            'nama_pengunggah' => Auth::user()?->nama,
        ]);

        RisalahPerubahan::catat($risalah, 'lampiran', null, $lampiran->nama_asli);

        return $this->ok('Lampiran berhasil diunggah', $this->format($lampiran), 201);
    }

    public function download($id)
    {
        $lampiran = RisalahLampiran::findOrFail($id);
        abort_unless(Storage::disk('local')->exists($lampiran->path), 404);

        return Storage::disk('local')->download($lampiran->path, $lampiran->nama_asli);
    }

    public function destroy($id)
    {
        $lampiran = RisalahLampiran::findOrFail($id);
        $user = Auth::user();

        if (! $user->isAdmin() && (int) $lampiran->anggota_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Hanya admin atau pengunggah yang dapat menghapus lampiran.'], 403);
        }

        Storage::disk('local')->delete($lampiran->path);
        $lampiran->delete();
        if ($risalah = Risalah::withTrashed()->find($lampiran->risalah_id)) {
            RisalahPerubahan::catat($risalah, 'lampiran', $lampiran->nama_asli, null);
        }

        return $this->ok('Lampiran dihapus');
    }

    private function format(RisalahLampiran $l): array
    {
        return [
            'id'        => $l->id,
            'nama'      => $l->nama_asli,
            'ekstensi'  => $l->ekstensi,
            'ukuran'    => $l->ukuranTerbaca(),
            'pengunggah'=> $l->nama_pengunggah,
            'waktu'     => $l->created_at->locale('id')->isoFormat('D MMM YYYY, HH:mm'),
            'url'       => url('/risalah/lampiran/' . $l->id . '/unduh'),
        ];
    }
}
