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
    protected $signature = 'risalah:kirim-pengingat
        {--tanggal= : Tanggal rapat (Y-m-d), default besok}
        {--sejam : Pengingat 1 jam sebelum: rapat hari ini yang mulai dalam 60 menit ke depan}';

    protected $description = 'Kirim pengingat H-1 atau 1 jam sebelum rapat kepada pegawai yang bertugas';

    /** Jendela pengingat 1 jam sebelum (menit) */
    public const MENIT_SEJAM = 60;

    public function handle(): int
    {
        $sejam = (bool) $this->option('sejam');
        $jenis = $sejam ? PengingatTugasRisalah::JENIS_SEJAM : PengingatTugasRisalah::JENIS_H1;

        if ($sejam) {
            $tanggal = Carbon::today()->toDateString();
            $sekarang = Carbon::now();
            $batas = $sekarang->copy()->addMinutes(self::MENIT_SEJAM);
            // Rapat hari ini yang mulainya > sekarang dan <= 60 menit lagi
            $daftar = Risalah::with('petugas')->whereDate('tgl', $tanggal)->whereNotNull('jam')->get()
                ->filter(function (Risalah $r) use ($tanggal, $sekarang, $batas) {
                    $mulai = Carbon::parse($tanggal . ' ' . $r->jam);

                    return $mulai->gt($sekarang) && $mulai->lte($batas);
                });
        } else {
            $tanggal = $this->option('tanggal')
                ? Carbon::parse($this->option('tanggal'))->toDateString()
                : Carbon::tomorrow()->toDateString();
            $daftar = Risalah::with('petugas')->whereDate('tgl', $tanggal)->get();
        }

        $terkirim = 0;
        $gagalEmail = 0;

        foreach ($daftar as $risalah) {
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

                // Jangan kirim dua kali untuk rapat (dan jenis pengingat) yang sama
                if ($this->sudahDikirim($anggota, $risalah, $jenis)) {
                    continue;
                }

                $notif = new PengingatTugasRisalah($risalah, array_values(array_unique($peran)), $jenis);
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

        $this->info('Pengingat ' . ($sejam ? '1 jam sebelum' : 'H-1') . " terkirim: {$terkirim} (rapat tanggal {$tanggal})");
        if ($gagalEmail) {
            $this->warn("Email gagal dikirim: {$gagalEmail} (cek pengaturan MAIL_* di .env)");
        }

        return self::SUCCESS;
    }

    /**
     * Pengingat lama (sebelum ada kolom jenis) dianggap H-1.
     * Pengingat 1 jam dicocokkan juga dengan tanggal & jam, jadi rapat yang dijadwal ulang tetap diingatkan.
     */
    private function sudahDikirim(Anggota $anggota, Risalah $risalah, string $jenis): bool
    {
        return DB::table('notifications')
            ->where('notifiable_type', Anggota::class)
            ->where('notifiable_id', $anggota->id)
            ->where('type', PengingatTugasRisalah::class)
            ->where('data', 'like', '%"risalah_id":' . $risalah->id . ',%')
            ->pluck('data')
            ->map(fn ($d) => json_decode($d, true) ?: [])
            ->contains(function (array $d) use ($risalah, $jenis) {
                if (($d['jenis'] ?? PengingatTugasRisalah::JENIS_H1) !== $jenis) {
                    return false;
                }

                return $jenis !== PengingatTugasRisalah::JENIS_SEJAM
                    || (($d['tgl'] ?? null) === $risalah->tgl && ($d['jam'] ?? null) === $risalah->jam);
            });
    }
}
