<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return response()->json([
            'belum_dibaca' => $user->unreadNotifications()->count(),
            'data' => $user->notifications()->latest()->limit(8)->get()->map(fn ($n) => [
                'id'      => $n->id,
                'judul'   => $n->data['judul'] ?? 'Notifikasi',
                'pesan'   => $n->data['pesan'] ?? '',
                'tgl'     => $n->data['tgl'] ?? null,
                'url'     => isset($n->data['url']) ? url($n->data['url'])
                    : (isset($n->data['tgl']) ? url('/risalah?dari=' . $n->data['tgl'] . '&sampai=' . $n->data['tgl']) : null),
                'dibaca'  => (bool) $n->read_at,
                'waktu'   => $n->created_at->locale('id')->diffForHumans(),
            ]),
        ]);
    }

    public function bacaSemua()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return $this->ok('Semua notifikasi ditandai sudah dibaca');
    }
}
