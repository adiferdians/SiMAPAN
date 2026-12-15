<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Peringatan di aplikasi (ikon lonceng) bahwa password akun masih sama dengan NIP.
 * Dibuat ulang setiap login selama password belum diganti, dan dihapus saat password diganti.
 */
class PasswordMasihNip extends Notification
{
    public const JUDUL = 'Segera ganti password Anda';
    public const PESAN = 'Password Anda masih sama dengan NIP sehingga mudah ditebak. Ganti di menu Profil, bagian Keamanan.';

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'judul' => self::JUDUL,
            'pesan' => self::PESAN,
            'url'   => '/profil#keamanan',
        ];
    }
}
