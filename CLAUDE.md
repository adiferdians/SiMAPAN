# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Tentang aplikasi

SIMAPAN (nama lama: SIPMT, masih dipakai di nama tes) adalah aplikasi Laravel 10 / PHP 8.1+ untuk Setjen DPD RI: jadwal perekaman rapat, penugasan pegawai, alur transkripsi sampai validasi risalah, dan daftar urut pembicara (DOCX/PDF). `README.md` hanya bawaan Laravel.

Teks UI, komentar, pesan error, nama tes, dan sebagian besar nama method/variabel memakai Bahasa Indonesia. Ikuti kebiasaan ini.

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
