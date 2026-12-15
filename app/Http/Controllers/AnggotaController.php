<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\CutiAnggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AnggotaController extends Controller
{
    public function index()
    {
        return view('content.anggota.anggota', [
            'anggota' => Anggota::with('cutiBerjalan')->orderBy('nama')->paginate(10),
        ]);
    }

    public function createAnggota()
    {
        return view('content.anggota.createAnggota');
    }

    public function store(Request $request)
    {
        // Non-admin hanya boleh mengubah datanya sendiri; role & status diabaikan.
        $admin = Auth::user()?->role === 'admin';
        $diriSendiri = $request->id && (int) $request->id === (int) Auth::id();
        $aturAkses = $admin && ! $diriSendiri; // boleh mengubah role & status
        if (! $admin && (! $request->id || (int) $request->id !== (int) Auth::id())) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak mengubah data ini'], 403);
        }

        if ($error = $this->validateJson($request->all(), [
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048|dimensions:max_width=4000,max_height=4000',
            'nama'        => 'required',
            'nip'         => 'required',
            'telepon'     => 'required',
            'status'      => $aturAkses ? 'required|in:aktif,nonaktif' : 'nullable',
            'role'        => $aturAkses ? 'required' : 'nullable',
            'pangkat'     => 'required',
            'jk'          => 'required',
            'jabatan'     => 'required',
            'email'       => ['required', 'email', Rule::unique('anggotas', 'email')->ignore($request->id)],
        ])) {
            return $error;
        }

        $anggota = $request->id ? Anggota::findOrFail($request->id) : new Anggota();

        $kolom = ['nama', 'nip', 'telepon', 'jk', 'email', 'jabatan'];
        // Role & status hanya diubah admin, dan tidak untuk akunnya sendiri (cegah admin terkunci)
        if ($aturAkses) {
            $kolom = [...$kolom, 'status', 'role'];
        }
        $anggota->fill($request->only($kolom));
        $anggota->pangkat_golongan = $request->pangkat;

        if (! $anggota->exists) {
            // Password awal = NIP (wajib diganti lewat menu Ubah Password)
            $anggota->password = Hash::make($request->nip);
        }

        $oldFoto = $anggota->foto_profil;

        try {
            if ($request->hasFile('foto_profil')) {
                $file = $request->file('foto_profil');
                // Nama acak + ekstensi dari isi file (bukan nama/ekstensi kiriman pengguna)
                $filename = $file->hashName();
                $file->storeAs('profile', $filename, 'public');
                $anggota->foto_profil = $filename;
            }

            $anggota->save();
        } catch (\Throwable $e) {
            return $this->serverError($e);
        }

        // Hapus foto lama hanya setelah data baru tersimpan
        if ($oldFoto && $oldFoto !== $anggota->foto_profil) {
            Storage::disk('public')->delete('profile/' . $oldFoto);
        }

        return $this->ok('Data berhasil diinputkan', $anggota->only(['id', 'nama', 'email', 'foto_profil']));
    }

    public function showAnggota($id)
    {
        return view('content.anggota.viewAnggota', [
            'anggota' => Anggota::findOrFail($id),
        ]);
    }

    public function editAnggota($id)
    {
        return view('content.anggota.updateAnggota', [
            'anggota' => Anggota::findOrFail($id),
        ]);
    }


    /** Ubah password kini ada di halaman Profil (bagian Keamanan); alamat lama tetap diarahkan ke sana */
    public function ubahPassword()
    {
        return redirect('/profil#keamanan');
    }

    public function kirimPassword(Request $request)
    {
        $anggota = Auth::user();

        if ($error = $this->validateJson($request->all(), [
            'passwordLama' => [
                'required',
                function ($attribute, $value, $fail) use ($anggota) {
                    if (! Hash::check($value, $anggota->password)) {
                        $fail('Password lama tidak sesuai.');
                    }
                },
            ],
            'passwordBaru'       => 'required|min:6',
            'passwordKonfirmasi' => 'required|min:6|same:passwordBaru',
        ])) {
            return $error;
        }

        $anggota->update(['password' => Hash::make($request->passwordBaru)]);
        // Peringatan "password masih NIP" tidak berlaku lagi
        $anggota->notifications()->where('type', \App\Notifications\PasswordMasihNip::class)->delete();

        return $this->ok('Password anda berhasil diubah', null, 201);
    }

    public function destroyAnggota($id)
    {
        if ((int) $id === (int) Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Tidak bisa menghapus akun sendiri'], 422);
        }

        return $this->deleteById(Anggota::class, $id);
    }

    /* ===================== Jadwal cuti & dinas luar ===================== */
    // Rute: /anggota/{id}/cuti dan /anggota/{id}/dinas-luar memakai fitur yang sama (kolom jenis).

    private function jenis(string $slug): string
    {
        $j = CutiAnggota::jenisDariSlug($slug);
        abort_unless($j, 404);

        return $j;
    }

    public function cuti($id, string $slug = 'cuti')
    {
        $jenis = $this->jenis($slug);
        $anggota = Anggota::findOrFail($id);
        abort_unless($anggota->bolehAturCutiOleh(Auth::user()), 403);

        $hari = now()->startOfDay();
        [$berjalan, $riwayat] = $anggota->ketidakhadiran()->where('jenis', $jenis)->get()->partition(fn ($c) => $c->selesai->gte($hari));

        return view('content.anggota.cuti', [
            'anggota'  => $anggota,
            'jenis'    => $jenis,
            'info'     => CutiAnggota::JENIS[$jenis],
            'berjalan' => $berjalan->sortBy('mulai')->values(),   // sedang & akan datang
            'riwayat'  => $riwayat->sortByDesc('mulai')->values(), // sudah lewat
            'hari'     => $hari,
        ]);
    }

    public function storeCuti(Request $request, $id, string $slug = 'cuti')
    {
        $jenis = $this->jenis($slug);
        $label = CutiAnggota::JENIS[$jenis]['label'];
        $anggota = Anggota::findOrFail($id);
        if (! $anggota->bolehAturCutiOleh(Auth::user())) {
            return response()->json(['success' => false, 'messages' => 'Anda hanya dapat mengatur ' . strtolower($label) . ' Anda sendiri.'], 403);
        }

        if ($error = $this->validateJson($request->all(), [
            'mulai'      => 'required|date',
            'selesai'    => 'required|date|after_or_equal:mulai',
            'keterangan' => 'nullable|string|max:255',
        ])) {
            return $error;
        }

        // pegawai tidak bisa cuti dan dinas luar pada hari yang sama
        $tumpang = $anggota->ketidakhadiran()
            ->whereDate('mulai', '<=', $request->selesai)
            ->whereDate('selesai', '>=', $request->mulai)
            ->first();
        if ($tumpang) {
            $pesan = "Rentang {$label} bertumpuk dengan " . strtolower($tumpang->label) . ' '
                . $tumpang->mulai->locale('id')->isoFormat('D MMM') . '–' . $tumpang->selesai->locale('id')->isoFormat('D MMM YYYY') . ' yang sudah tercatat.';

            return response()->json([
                'success' => false,
                'messages' => $pesan,
                'error' => ['message' => 'Validasi gagal!', 'details' => [$pesan]],
            ], 422);
        }

        $cuti = $anggota->ketidakhadiran()->create($request->only(['mulai', 'selesai', 'keterangan']) + ['jenis' => $jenis]);

        return $this->ok("Jadwal {$label} disimpan", $cuti, 201);
    }

    public function destroyCuti($cutiId)
    {
        $cuti = CutiAnggota::with('anggota')->findOrFail($cutiId);
        if (! $cuti->anggota?->bolehAturCutiOleh(Auth::user()) && ! Auth::user()?->isAdmin()) {
            return response()->json(['success' => false, 'messages' => 'Anda hanya dapat mengatur jadwal Anda sendiri.'], 403);
        }

        return $this->deleteById(CutiAnggota::class, $cutiId);
    }

    /** Pegawai yang cuti / dinas luar pada tanggal tertentu (untuk menandai pilihan di form risalah) */
    public function tidakTersedia(Request $request)
    {
        $daftar = $request->tgl ? CutiAnggota::padaTanggal($request->tgl)->get(['anggota_id', 'jenis']) : collect();

        return response()->json([
            'tgl'   => $request->tgl,
            'nama'  => CutiAnggota::namaCutiPada($request->tgl),
            'id'    => $daftar->pluck('anggota_id')->map(fn ($i) => (string) $i)->unique()->values(),
            // id => "cuti" / "dinas luar" (label penanda di pilihan petugas)
            'jenis' => $daftar->mapWithKeys(fn ($c) => [(string) $c->anggota_id => strtolower(CutiAnggota::JENIS[$c->jenis]['label'] ?? 'cuti')]),
        ]);
    }
}
