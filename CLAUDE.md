# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Ringkasan projek

**Tujuan dan pengguna**
- SIMAPAN (nama lama: SIPMT, masih muncul di komentar, tes, dan kaki file ekspor) mengelola jadwal perekaman rapat, penugasan, dan penyelesaian risalah DPD RI, dari rapat dijadwalkan sampai risalah tervalidasi.
- Dipakai pegawai unit risalah Setjen DPD RI dengan dua role: `anggota` (petugas) dan `admin`.

**Stack** (versi terkunci di `composer.lock` / URL CDN)
- PHP 8.1+, Laravel 10.49, MySQL/MariaDB.
- maatwebsite/excel 3.1 dengan PhpSpreadsheet 1.30 (impor/ekspor), dompdf 3.1 (PDF), PHPUnit 10.5.
- FullCalendar 6.1, Tabulator 6.7, Quill 1.3, flatpickr 4.6; axios dan SweetAlert2 dimuat tanpa versi terkunci penuh.

**Folder penting**
- `app/Http/Controllers`: satu controller per menu.
- `app/Models`: relasi dan aturan bisnis.
- `app/Services`: pembaca Excel risalah dan pembuat dokumen urutan pembicara.
- `app/Support`: pembersih HTML.
- `app/Exports`: format Excel ekspor risalah.
- `app/Console/Commands`, `app/Notifications`: impor lewat CLI, pengingat, dan notifikasi.
- `database/migrations`: skema sekaligus pemindahan data lama (petugas, tanggal, masa sidang) dan isi awal alat kelengkapan.
- `resources/views/content/<menu>`: halaman dan potongan modal; `_form*.blade.php` dipakai bersama oleh tambah dan ubah.
- `tests/Feature`: tes per fitur; `SipmtSmokeTest` mencakup alur utama semua menu.

**Fitur**
- Dashboard: statistik harian, kalender rapat, dan widget Kinerja (beban tugas per pegawai per masa sidang).
- Risalah: tambah/ubah, filter, panel detail, cek bentrok ruang/perekam/cuti, bagikan ke WhatsApp.
- Penyelesaian: durasi, tanggal selesai, validator, lampiran PDF/DOCX, riwayat status dan perubahan.
- Impor Excel dengan pratinjau dan pemetaan nama (admin); ekspor Excel per rentang tanggal.
- Jadwal: tabel baca-saja per masa sidang atau tahun; admin mengatur periode masa sidang.
- Urutan Pembicara: pencatatan giliran bicara, ketua rapat, keterangan, unduh DOCX/PDF.
- Data pendukung: Anggota Risalah, Anggota DPD (dengan impor Excel), Unit Kerja, Ruang Rapat.
- Cuti dan dinas luar per periode; tampil di form jadwal dan dashboard.
- Notifikasi lonceng: pengingat H-1 dan 1 jam sebelum rapat (email opsional), peringatan password masih NIP.
- Profil, ganti password, dan Data Terhapus (admin).

**Alur data utama**
- Risalah: form modal atau file Excel -> validasi dan pencocokan nama ke master -> cek bentrok (hanya form; HTTP 409, dapat dikonfirmasi) -> simpan risalah + petugas + riwayat dalam satu transaksi -> tampil di Risalah, Jadwal, Dashboard, dan ekspor.
- Penyelesaian: status dinaikkan bertahap -> tanggal dan validator terisi otomatis -> hasil diunggah sebagai lampiran.
- Urutan pembicara: ketik atau "Ambil dari risalah" -> antrean browser -> simpan per perubahan -> DOCX/PDF.

**Menjalankan, build, dan tes**
- Lihat "Perintah" di bawah. Tidak ada langkah build frontend, dan repo tidak memiliki CI, jadi tes dijalankan manual.
- Ekstensi PHP `zip` wajib untuk Excel dan DOCX. Email pengingat aktif dengan `PENGINGAT_EMAIL=true` (belum ada di `.env.example`) dan `MAIL_*` yang benar.

**Konvensi**
- Teks UI, komentar, pesan error, dan nama method/variabel domain memakai Bahasa Indonesia; ikuti ini. Istilah Laravel (`index`, `store`, `destroy`) tetap.
- Validasi ditulis di controller, tanpa Form Request, Policy, atau repository. Semua perubahan data lewat `POST`, termasuk hapus.
- Bentuk URL campuran: camelCase di menu lama (`/storeRisalah`), kebab-case di menu baru (`/urutan-pembicara`).
- UI: hijau `#548f12`, ikon `mdi`, form `agf-*`, dialog dan toast lewat `Swal.fire`, detail dibuka dengan klik baris (`baris-detail` + `partials/detail.blade.php`), pilihan banyak petugas dengan `agf-multi`.
- Prefiks CSS per fitur: `up-` urutan pembicara, `rdp-`/`rs-` risalah, `bk-` kinerja, `imp-` impor.

**Belum selesai / perlu dirapikan**
- Tidak ada penanda `TODO`/`FIXME` di kode; daftar ini hasil membaca kode.
- Masa sidang hanya menyimpan satu tahun sidang. Mengisi periode tahun berikutnya menimpa yang lama, dan label semua risalah tahun sebelumnya ikut berubah menjadi "Masa Reses".
- Login tidak memeriksa `status`, sehingga pegawai `nonaktif` masih bisa masuk.
- `storeRisalah` tidak membatasi siapa yang boleh mengubah: semua pengguna yang login bisa mengubah risalah mana pun.
- Tombol "Input Data" di Anggota Risalah tampil untuk non-admin, padahal server menolak penyimpanannya.
- Dialog hapus Unit Kerja dan Ruang Rapat menyebut data tidak dapat dipulihkan, padahal masuk Data Terhapus.
- Menu Unit Kerja tidak tersorot saat aktif: view memakai `@section('unit')`, layout menunggu `Unit`.
- Kode sisa: view `anggota/ubahPassword` dan `urutanPembicara/index`, model/factory `User`, JS `#upCepat` di `catat.blade.php` (elemennya sudah tidak ada), dan belasan JS bawaan template di `public/assets/js`.

## Perintah

```bash
composer install
cp .env.example .env && php artisan key:generate   # wajib juga untuk tes; tanpa APP_KEY sebagian besar tes gagal
php artisan migrate
php artisan storage:link                           # foto profil dilayani dari public/storage
php artisan serve

php artisan test                                   # semua tes (SQLite in-memory, tidak menyentuh MySQL)
php artisan test tests/Feature/PetugasMultiTest.php
php artisan test --filter=nama_method_tes

php artisan risalah:impor file.xlsx                # pratinjau; tambah --simpan untuk menyimpan, --peta=peta.csv untuk pemetaan nama
php artisan risalah:kirim-pengingat                # pengingat H-1; --sejam untuk 1 jam sebelum rapat
```

- `DatabaseSeeder` kosong. Jalankan seeder satu per satu, mis. `php artisan db:seed --class=AnggotaSeeder`. Akun `admin@gmail.com` dari seeder itu tidak diberi `role`, jadi belum menjadi admin sampai `role` diisi `admin`.
- Pint tersedia (`vendor/bin/pint`) tetapi kode yang ada belum mengikuti aturan bawaannya. Jangan jalankan ke seluruh repo; diff-nya akan sangat besar.
- Pengingat memerlukan scheduler (`schedule:run` tiap menit), lihat `app/Console/Kernel.php`.

## Arsitektur

### Frontend: Blade + aset statis, tanpa build
Vite ada di repo tetapi tidak dipakai view mana pun (`@vite` tidak ada). CSS/JS milik aplikasi berada langsung di `public/assets/{css,js}` (`style-custom.css`, `swal-app.css`, `swal-app.js`, `pilih-petugas.js`), dan JS per halaman ditulis inline di Blade. Pustaka lain (axios, SweetAlert2, Quill, flatpickr, Tabulator) dimuat dari CDN; jQuery dan Bootstrap 5 sudah ada di `vendor.bundle.base.js`, jangan dimuat lagi.

`resources/views/layout/master.blade.php` memuat perilaku global: CSRF axios, progress bar, modal bersama `#myModal`, serta pengganti `input[type=date]` dan input jam. Form dan detail adalah potongan Blade yang diambil lewat axios ke dalam `#myModal`. Saat menambah route form/detail baru, tambahkan juga ke regex `MODAL_URL` (dan `SMALL_URL` untuk modal kecil) agar kerangka loading muncul.

Muat aset sendiri dengan `?v={{ @filemtime(...) }}` seperti di layout, supaya browser pengguna tidak memakai versi lama. Untuk alasan yang sama middleware `NoCacheHalaman` melarang cache HTML/JSON.

### Respons JSON
Controller mewarisi helper di `app/Http/Controllers/Controller.php`: `validateJson()`, `ok()`, `serverError()`, `deleteById()`. View lama membaca pesan dari `messages` (bukan hanya `message`) dan `error.details`, jadi pertahankan kunci itu. Login/logout memakai format lain (`OUT_STAT`, `MESSAGE`).

### Akun dan hak akses
- Model autentikasi adalah `Anggota` (pegawai), bukan `User`. `AnggotaDpd` adalah data senator, bukan akun login.
- Admin berarti `role === 'admin'` (`isAdmin()`). Pengecekan server ada di dua tempat: middleware `admin` (`EnsureAdmin`) pada grup di `routes/web.php`, dan pengecekan di dalam controller (sampah, impor risalah, Anggota DPD, data anggota). Aturan per dokumen ada di model: `Risalah::bolehIsiPenyelesaianOleh()`, `UrutanPembicara::bolehUbahOleh()`, `Anggota::bolehAturCutiOleh()`.
- `changeStatus` risalah, termasuk ke Risalah Validasi, sengaja terbuka untuk semua anggota di server walau UI menyembunyikan opsi Validasi dari non-admin. Jangan dikunci tanpa diminta.
- Password awal anggota adalah NIP; login memberi peringatan selama belum diganti.

### Risalah
`app/Models/Risalah.php` memegang sebagian besar aturan bisnis lewat event model, jadi `toBase()->update()` atau `DB::table()` akan melewatinya:
- Tahap status: Belum Terlaksana, Perekaman, Transkripsi, Risalah Sementara, Risalah Validasi. Naik/turun status mengisi atau mengosongkan `tgl_selesai`, `tgl_validasi`, dan validator. Selain Belum Terlaksana, minimal satu perekam wajib ada.
- **Petugas** (perekam, transkrip, editor, validator) disimpan di tabel `risalah_petugas`, boleh banyak orang per peran. Kolom lama `perekam_1`, `perekam_2`, `transkrip`, `editor`, `validator` beserta `*_id` hanya ringkasan untuk tampilan, pencarian, dan ekspor. Ubah lewat `aturPetugas()` / `tambahPetugas()`, baca lewat `petugasEfektif()` / `petugasPeran()` yang juga menangani data lama. `anggota_id` null berarti nama teks saja.
- Unit kerja, ruang, dan petugas disimpan ganda sebagai ID + nama. Perubahan nama di data master disalin ke risalah oleh event model master.
- Riwayat ada dua: status di `RisalahStatusLog` (dicatat eksplisit dengan `catat()` setelah status diubah) dan isi di `RisalahPerubahan` (otomatis untuk `KOLOM_RIWAYAT` dan petugas).
- `agenda` adalah HTML Quill yang dibersihkan `App\Support\HtmlAman` saat disimpan dan dibaca.

### Masa sidang
Tabel `masa_sidang` memakai ID tetap 1 sampai 5 (MS I sampai MS V). `risalahs.masa_sidang` adalah label turunan dari `tgl`; tanggal di antara dua masa sidang menjadi "Masa Reses ...". Filter per masa sidang mencakup reses sesudahnya (`terapkanRentang()`). Setelah periode berubah, `Risalah::sinkronMasaSidang()` menghitung ulang semua label.

### Urutan pembicara
Dokumen mandiri; tautan ke risalah opsional. Dokumen dan barisnya dikenali dari `kunci` buatan klien, bukan ID. Editor (`catat.blade.php`) menaruh perubahan di antrean `localStorage` dan mengirimnya satu per satu agar tahan offline, jadi endpoint simpan/hapus harus aman bila dikirim ulang. Dokumen baru dibuat di database pada simpan pertama. `App\Services\DokumenUrutanPembicara` membuat DOCX langsung dengan ZipArchive, dan HTML untuk PDF (dompdf). Data alat kelengkapan (`AlatKelengkapan`, pivot `anggota_alkel` per tahun sidang) mengisi pimpinan dan kehadiran.

### Penghapusan
Model utama memakai soft delete dan dipulihkan atau dihapus permanen lewat `TrashController` (`/sampah`, admin). Pakai `withTrashed()` bila memperbarui data turunan secara massal. Lampiran risalah berada di disk privat dan hanya diunduh lewat `LampiranController`.

## Basis data
Produksi memakai MySQL sedangkan tes memakai SQLite, jadi migrasi dan query mentah harus jalan di keduanya (contoh: `SUBSTR`, bukan fungsi khusus MySQL). Zona waktu aplikasi `Asia/Jakarta`; locale bawaan `en`, sehingga tanggal untuk tampilan perlu `->locale('id')`.
