<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kolom tgl/jam (risalahs) dari teks menjadi DATE / TIME.
 * Data lama dinormalkan dulu (mis. "20/11/2026" -> 2026-11-20, "9.30" -> 09:30:00).
 * Jika ada nilai yang tidak bisa dibaca, migrasi berhenti dan menyebutkan ID-nya.
 */
return new class extends Migration
{
    private const TABEL = ['risalahs'];

    public function up(): void
    {
        $gagal = [];
        foreach (self::TABEL as $tabel) {
            DB::table($tabel)->orderBy('id')->chunkById(500, function ($rows) use ($tabel, &$gagal) {
                foreach ($rows as $r) {
                    $tgl = self::normalTanggal($r->tgl);
                    $jam = self::normalJam($r->jam);
                    if ($tgl === null || $jam === null) {
                        $gagal[] = "{$tabel}#{$r->id} (tgl=\"{$r->tgl}\", jam=\"{$r->jam}\")";
                        continue;
                    }
                    if ($tgl !== $r->tgl || $jam !== $r->jam) {
                        DB::table($tabel)->where('id', $r->id)->update(['tgl' => $tgl, 'jam' => $jam]);
                    }
                }
            });
        }

        if ($gagal) {
            throw new RuntimeException(
                "Format tanggal/jam tidak dikenali, perbaiki dulu datanya lalu jalankan migrate lagi:\n- "
                . implode("\n- ", array_slice($gagal, 0, 50))
            );
        }

        // SQLite tidak punya tipe kolom ketat; cukup data yang dinormalkan.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (self::TABEL as $tabel) {
                DB::statement("ALTER TABLE `{$tabel}` MODIFY `tgl` DATE NOT NULL, MODIFY `jam` TIME NOT NULL");
            }
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (self::TABEL as $tabel) {
                DB::statement("ALTER TABLE `{$tabel}` MODIFY `tgl` VARCHAR(255) NOT NULL, MODIFY `jam` VARCHAR(255) NOT NULL");
            }
        }
    }

    public static function normalTanggal($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        foreach (['Y-m-d', 'Y-m-d H:i:s', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $f) {
            try {
                $d = Carbon::createFromFormat('!' . $f, $v);
                if ($d !== false && $d->format($f) === $v) {
                    return $d->toDateString();
                }
            } catch (\Throwable) {
                // coba format berikutnya
            }
        }
        try {
            return Carbon::parse($v)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function normalJam($v): ?string
    {
        if (preg_match('/^\s*(\d{1,2})[:.](\d{2})(?:[:.](\d{2}))?/', (string) $v, $m) && (int) $m[1] < 24 && (int) $m[2] < 60) {
            return sprintf('%02d:%02d:%02d', $m[1], $m[2], $m[3] ?? 0);
        }

        return null;
    }
};
