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

    public function handle(): int
    {
        $tanggal = $this->option('tanggal')
            ? Carbon::parse($this->option('tanggal'))->toDateString()
            : Carbon::tomorrow()->toDateString();

        $terkirim = 0;
        $gagalEmail = 0;

        foreach (Risalah::with('petugas')->whereDate('tgl', $tanggal)->get() as $risalah) {
            // Kelompokkan peran per pegawai: satu orang = satu pengingat per rapat
            $perOrang = [];
            foreach ($risalah->petugasEfektif()->whereIn('peran', Risalah::PERAN_TUGAS) as $p) {
                $nama = trim((string) $p->nama);
                if ($p->anggota_id || $nama !== '') {
                    $kunci = $p->anggota_id ? 'id:' . $p->anggota_id : 'nm:' . $nama;
                    $perOrang[$kunci]['id'] = $p->anggota_id;
                    $perOrang[$kunci]['nama'] = $nama;
                    $perOrang[$kunci]['peran'][] = $p->peran;
                }
            }

            foreach ($perOrang as $o) {
                $anggota = $o['id'] ? Anggota::find($o['id']) : Anggota::where('nama', $o['nama'])->first();
                $peran = $o['peran'];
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
