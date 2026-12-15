<?php

namespace App\Notifications;

use App\Models\Risalah;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Pengingat untuk pegawai yang bertugas pada suatu rapat:
 * - H-1 (sehari sebelum, dikirim pukul 15.00)
 * - 1 jam sebelum rapat dimulai
 * Selalu disimpan di aplikasi (ikon lonceng); dikirim juga lewat email
 * bila PENGINGAT_EMAIL=true dan mail server di .env sudah benar.
 */
class PengingatTugasRisalah extends Notification
{
    use Queueable;

    public const JENIS_H1 = 'h1';
    public const JENIS_SEJAM = 'sejam';

    public function __construct(public Risalah $risalah, public array $peran, public string $jenis = self::JENIS_H1)
    {
    }

    /** Notifikasi aplikasi selalu; email dikirim terpisah oleh command (lihat bolehEmail). */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** Email hanya bila diaktifkan (PENGINGAT_EMAIL=true di .env) dan alamat valid. */
    public static function bolehEmail(object $notifiable): bool
    {
        return (bool) config('services.pengingat.email')
            && filter_var($notifiable->email, FILTER_VALIDATE_EMAIL);
    }

    private function tanggal(): string
    {
        return Carbon::parse($this->risalah->tgl)->locale('id')->isoFormat('dddd, D MMMM YYYY');
    }

    private function judul(): string
    {
        return ($this->jenis === self::JENIS_SEJAM ? 'Tugas 1 jam lagi: ' : 'Tugas besok: ') . $this->risalah->rapat;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat tugas: ' . $this->risalah->rapat . ($this->jenis === self::JENIS_SEJAM ? ' (1 jam lagi)' : ''))
            ->greeting('Halo ' . $notifiable->nama . ',')
            ->line('Anda bertugas sebagai ' . implode(', ', $this->peran) . ' pada:')
            ->line('Rapat: ' . $this->risalah->rapat)
            ->line('Hari/Tanggal: ' . $this->tanggal())
            ->line('Pukul: ' . $this->risalah->jam . ' WIB')
            ->line('Tempat: ' . $this->risalah->tempat)
            ->action('Buka SIMAPAN', url('/risalah'));
    }

    public function toArray(object $notifiable): array
    {
        // risalah_id harus tetap di urutan pertama (dipakai untuk mencegah kiriman ganda)
        return [
            'risalah_id' => $this->risalah->id,
            'tgl'        => $this->risalah->tgl,
            'jam'        => $this->risalah->jam,
            'jenis'      => $this->jenis,
            'judul'      => $this->judul(),
            'pesan'      => ucfirst(implode(', ', $this->peran)) . ' · ' . $this->tanggal() . ' pukul ' . $this->risalah->jam . ' · ' . $this->risalah->tempat,
        ];
    }
}
