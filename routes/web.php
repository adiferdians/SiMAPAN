<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\ImporRisalahController;
use App\Http\Controllers\RisalahController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AnggotaDpdController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\RuangRapatController;
use App\Http\Controllers\UnitKerjaController;
use App\Http\Controllers\UrutanPembicaraController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\NotifikasiController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/



Route::get('/{path?}', [AuthController::class, 'index'])
    ->where('path', 'l051n|')
    ->name('login');
Route::post('/auth', [AuthController::class, 'auth'])->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout']);

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [IndexController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/agenda', [IndexController::class, 'getAgenda'])->name('kalender.agenda');
    Route::get('/dashboard/beban-kerja', [IndexController::class, 'bebanKerja'])->name('dashboard.beban');

    Route::get('/notifikasi', [NotifikasiController::class, 'index']);
    Route::post('/notifikasi/baca', [NotifikasiController::class, 'bacaSemua']);

    Route::get('/sampah', [TrashController::class, 'index'])->name('sampah.index');
    Route::post('/sampah/{tipe}/{id}/pulihkan', [TrashController::class, 'restore']);
    Route::post('/sampah/{tipe}/{id}/hapus-permanen', [TrashController::class, 'forceDelete']);

    Route::get('/profil', [ProfilController::class, 'index'])->name('profile.index');

    Route::get('/anggota', [AnggotaController::class, 'index']);
    Route::get('/createAnggota', [AnggotaController::class, 'createAnggota']);
    Route::post('/storeAnggota', [AnggotaController::class, 'store']);
    Route::post('/storeAnggota/{id}', [AnggotaController::class, 'store']);
    Route::get('/viewAnggota/{id}', [AnggotaController::class, 'showAnggota']);
    Route::get('/editAnggota/{id}', [AnggotaController::class, 'editAnggota']);

    Route::get('/anggota/{id}/{slug}', [AnggotaController::class, 'cuti'])->whereNumber('id')->whereIn('slug', ['cuti', 'dinas-luar']);
    Route::post('/anggota/{id}/{slug}', [AnggotaController::class, 'storeCuti'])->whereNumber('id')->whereIn('slug', ['cuti', 'dinas-luar']);
    Route::post('/cuti/{id}/hapus', [AnggotaController::class, 'destroyCuti'])->whereNumber('id');
    Route::get('/anggota/tidak-tersedia', [AnggotaController::class, 'tidakTersedia']);

    Route::get('/ubahPassword', [AnggotaController::class, 'ubahPassword']);
    Route::post('/kirimPassword', [AnggotaController::class, 'kirimPassword']);

    Route::get('/risalah', [RisalahController::class, 'index'])->name('risalah.index');
    Route::post('/risalah/changeStatus/{id}', [RisalahController::class, 'changeStatus']);
    Route::get('/createRisalah', [RisalahController::class, 'createRisalah']);
    Route::get('/createRisalah/{date}', [RisalahController::class, 'createRisalah']);
    Route::post('/storeRisalah', [RisalahController::class, 'store']);
    Route::post('/storeRisalah/{id}', [RisalahController::class, 'store']);
    Route::get('/viewRisalah/{id}', [RisalahController::class, 'showRisalah']);
    Route::get('/editRisalah/{id}', [RisalahController::class, 'editRisalah']);
    Route::get('/exportRisalah', [RisalahController::class, 'export']);
    Route::post('/getExport', [RisalahController::class, 'exportExcel'])->name('risalah.export');
    Route::get('/imporRisalah', [ImporRisalahController::class, 'form']);
    Route::post('/risalah/impor/pratinjau', [ImporRisalahController::class, 'pratinjau']);
    Route::post('/risalah/impor/simpan', [ImporRisalahController::class, 'simpan']);
    Route::post('/risalah/{id}/penyelesaian', [RisalahController::class, 'simpanPenyelesaian'])->whereNumber('id');
    Route::post('/risalah/{id}/lampiran', [LampiranController::class, 'store'])->whereNumber('id');
    Route::get('/risalah/lampiran/{id}/unduh', [LampiranController::class, 'download'])->whereNumber('id');
    Route::post('/risalah/lampiran/{id}/hapus', [LampiranController::class, 'destroy'])->whereNumber('id');

    Route::get('/allData', [JadwalController::class, 'viewAllData']);
    Route::get('/viewMasaSidang', [JadwalController::class, 'viewMS']);
    Route::get('/getMasaSidangList', [JadwalController::class, 'getMasaSidangList']);
    Route::get('/dataJadwal', [JadwalController::class, 'dataJadwal']);
    Route::get('/getListTahun', [JadwalController::class, 'getListTahun']);


    Route::get('/ruang-rapat', [RuangRapatController::class, 'index']);
    Route::get('/view-ruang-rapat/{id}', [RuangRapatController::class, 'showRuangRapat'])->whereNumber('id');

    Route::get('/unit-kerja', [UnitKerjaController::class, 'index']);
    Route::get('/view-unit-kerja/{id}', [UnitKerjaController::class, 'showUnitKerja'])->whereNumber('id');

    // Hanya admin (dicek di server, bukan hanya disembunyikan di tampilan)
    Route::middleware('admin')->group(function () {
        Route::post('deleteAnggota/{id}', [AnggotaController::class, 'destroyAnggota']);
        Route::post('/deleteRisalah/{id}', [RisalahController::class, 'destroyRisalah']);
        Route::post('/simpanMasaSidang', [JadwalController::class, 'send'])->name('masaSidang.simpan');
        Route::get('/create-ruang-rapat', [RuangRapatController::class, 'createRuangRapat']);
        Route::post('/store-ruang-rapat', [RuangRapatController::class, 'storeRuangRapat']);
        Route::get('/edit-ruang-rapat/{id}', [RuangRapatController::class, 'editRuangRapat']);
        Route::post('/delete-ruang-rapat/{id}', [RuangRapatController::class, 'destroyRuangRapat']);
        Route::get('/create-unit-kerja', [UnitKerjaController::class, 'createUnitKerja']);
        Route::post('/store-unit-kerja', [UnitKerjaController::class, 'storeUnitKerja']);
        Route::get('/edit-unit-kerja/{id}', [UnitKerjaController::class, 'editUnitKerja']);
        Route::post('/delete-unit-kerja/{id}', [UnitKerjaController::class, 'destroyUnitKerja']);
    });

    // Master Anggota DPD RI (senator)
    Route::get('/anggota-dpd', [AnggotaDpdController::class, 'index']);
    Route::get('/create-anggota-dpd', [AnggotaDpdController::class, 'create']);
    Route::get('/view-anggota-dpd/{id}', [AnggotaDpdController::class, 'show'])->whereNumber('id');
    Route::get('/edit-anggota-dpd/{id}', [AnggotaDpdController::class, 'edit'])->whereNumber('id');
    Route::post('/store-anggota-dpd', [AnggotaDpdController::class, 'store']);
    Route::post('/delete-anggota-dpd/{id}', [AnggotaDpdController::class, 'destroy'])->whereNumber('id');
    Route::get('/impor-anggota-dpd', [AnggotaDpdController::class, 'formImpor']);
    Route::post('/anggota-dpd/impor', [AnggotaDpdController::class, 'impor']);

    // Daftar urut pembicara: dokumen mandiri (risalah opsional), dikenali dari kunci
    Route::get('/urutan-pembicara', [UrutanPembicaraController::class, 'baru']);
    Route::get('/urutan-pembicara/dokumen', [UrutanPembicaraController::class, 'daftar']);
    Route::get('/urutan-pembicara/rapat', [UrutanPembicaraController::class, 'rapat']);
    Route::get('/urutan-pembicara/narasumber', [UrutanPembicaraController::class, 'narasumber']);
    Route::get('/urutan-pembicara/masa', [UrutanPembicaraController::class, 'masa']);
    Route::prefix('/urutan-pembicara/{kunci}')->where(['kunci' => '[A-Za-z0-9_-]{8,40}'])->group(function () {
        Route::get('/', [UrutanPembicaraController::class, 'show']);
        Route::get('/data', [UrutanPembicaraController::class, 'data']);
        Route::post('/kepala', [UrutanPembicaraController::class, 'simpanKepala']);
        Route::post('/ambil-risalah', [UrutanPembicaraController::class, 'ambilRisalah']);
        Route::post('/baris', [UrutanPembicaraController::class, 'simpanBaris']);
        Route::post('/baris/hapus', [UrutanPembicaraController::class, 'hapusBaris']);
        Route::post('/urutkan', [UrutanPembicaraController::class, 'urutkan']);
        Route::post('/hapus', [UrutanPembicaraController::class, 'hapus']);
        Route::get('/docx', [UrutanPembicaraController::class, 'docx']);
        Route::get('/pdf', [UrutanPembicaraController::class, 'pdf']);
    });
});
