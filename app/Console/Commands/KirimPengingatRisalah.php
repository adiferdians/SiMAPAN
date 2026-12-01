<?php

namespace App\Console\Commands;

use App\Models\Anggota;
use App\Models\Risalah;
use App\Notifications\PengingatTugasRisalah;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KirimPengingatRisalah extends Command
{
    protected $signature = 'risalah:kirim-pengingat {--tanggal= : Tanggal rapat (Y-m-d), default besok}';

    protected $description = 'Kirim pengingat H-1 kepada pegawai yang bertugas pada rapat';

    private const PERAN = [
        'perekam_1' => 'perekam',
        'perekam_2' => 'perekam',
        'transkrip' => 'transkrip',
        'editor'    => 'editor',
    ];

    public function handle(): int
    {
        $tanggal = $this->option('tanggal')
            ? Carbon::parse($this->option('tanggal'))->toDateString()
            : Carbon::tomorrow()->toDateString();

        $terkirim = 0;
        $gagalEmail = 0;

        foreach (Risalah::whereDate('tgl', $tanggal)->get() as $risalah) {
            // Kelompokkan peran per nama: satu orang = satu pengingat per rapat
            $perNama = [];
            foreach (self::PERAN as $kolom => $peran) {
                $nama = trim((string) $risalah->{$kolom});
                if ($nama !== '') {
                    $perNama[$nama][] = $peran;
                }
            }

            foreach ($perNama as $nama => $peran) {
                $anggota = Anggota::where('nama', $nama)->first();
                if (! $anggota) {
                    continue;
                }

                // Jangan kirim dua kali untuk rapat yang sama
                $sudah = DB::table('notifications')
                    ->where('notifiable_type', Anggota::class)
                    ->where('notifiable_id', $anggota->id)
                    ->where('type', PengingatTugasRisalah::class)
                    ->where('data', 'like', '%"risalah_id":' . $risalah->id . ',%')
                    ->exists();
                if ($sudah) {
                    continue;
                }

                $notif = new PengingatTugasRisalah($risalah, array_values(array_unique($peran)));
                $anggota->notify($notif);
                $terkirim++;

                // Email bersifat opsional: kegagalan mail server tidak menggagalkan pengingat lain
                if (PengingatTugasRisalah::bolehEmail($anggota)) {
                    try {
                        $anggota->notifyNow($notif, ['mail']);
                    } catch (\Throwable $e) {
                        $gagalEmail++;
                        report($e);
                    }
                }
            }
        }

        $this->info("Pengingat terkirim: {$terkirim} (rapat tanggal {$tanggal})");
        if ($gagalEmail) {
            $this->warn("Email gagal dikirim: {$gagalEmail} (cek pengaturan MAIL_* di .env)");
        }

        return self::SUCCESS;
    }
}
