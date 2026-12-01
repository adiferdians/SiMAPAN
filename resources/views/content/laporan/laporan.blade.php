 @extends('layout.master')
 @section('content')
 @section('Laporan', 'active')
 @section('title', 'Laporan Harian')

 <div class="content-wrapper">
     <div class="row">
         <div class="col-md-12 grid-margin stretch-card">
             <div class="card">
                 <div class="card-body table-title">
                     <div class="judul">
                         <h3 class="font-weight-bold">Laporan Harian</h3>
                         <h5 class="font-weight-normal text-muted mb-0">Catatan kegiatan harian pegawai</h5>
                     </div>
                     <div>
                         <button type="button" id="exportRisalah" class="btn btn-outline-success"><i class="mdi mdi-file-excel"></i> Export Data</button>
                         <button type="button" id="addRisalah" class="btn btn-info export"><i class="mdi mdi-account-plus"></i> Input Data</button>
                     </div>
                 </div>
             </div>
         </div>
     </div>
     <div class="row">
         <div class="col-md-12 grid-margin stretch-card">
             <div class="card">
                 <div class="card-body py-3 px-4">
                     <form method="GET" action="{{ route('laporan.index') }}" class="mb-0 d-flex flex-wrap gap-2 align-items-center">
                         <input type="text" name="search" value="{{ request('search') }}"
                             class="form-control input-filter" placeholder="Cari nama, tugas, atau deskripsi..." style="flex: 1 1 280px;" aria-label="Cari laporan">
                         <div style="flex: 0 0 200px;">
                             <input type="date" name="tanggal" value="{{ request('tanggal') }}"
                                 class="form-control input-filter" aria-label="Filter tanggal">
                         </div>
                         <button type="submit" class="btn btn-outline-info btn-filter">
                             <i class="mdi mdi-filter-outline"></i> Filter
                         </button>
                         <a href="{{ route('laporan.index') }}" class="btn btn-outline-primary btn-filter">
                             <i class="mdi mdi-undo-variant"></i> Reset
                         </a>
                     </form>
                 </div>
             </div>
         </div>
     </div>
     <div class="row">
         <div class="col-md-12 grid-margin stretch-card">
             <div class="card">
                 <div class="card-body">
                     <div class="table-responsive">
                         <table class="table table-striped table-borderless">
                             <thead>
                                 <tr>
                                     <th>
                                         <h5 class="th-text">Nama</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Tugas Harian</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Tanggal</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Deskripsi</h5>
                                     </th>
                                     <th class="text-end">Aksi</th>
                                 </tr>
                             </thead>
                             <tbody>
                                 @forelse($laporan as $item)
                                 <tr>
                                     <td class="font-weight-bold">{{$item->nama}}</td>
                                     <td class="font-weight-bold tugas">{{$item->tugas}}</td>
                                     <td>
                                         {{ \Carbon\Carbon::parse($item->tgl)->locale('id')->dayName }},
                                         {{ \Carbon\Carbon::parse($item->tgl)->locale('id')->isoFormat('DD MMM') }}
                                     </td>
                                     <td class="tugas">{{$item->deskripsi}}</td>
                                     <td style="display: flex; justify-content: center;">
                                         @if (session('role') === 'admin')
                                         <button type="button" class="btn btn-action btn-outline-info" onclick="editlaporan({{$item->id}})" title="Ubah" aria-label="Ubah"><i class="mdi mdi-pencil"></i></button>
                                         @endif
                                         <button type="button" class="btn btn-action btn-outline-secondary" onclick="viewKegiatan({{$item->id}})" title="Lihat detail" aria-label="Lihat detail"><i class="mdi mdi-book-open-variant"></i></button>
                                         @if (session('role') === 'admin')
                                         <button type="button" class="btn btn-action btn-outline-danger" onclick="deleteKegiatan({{$item->id}})" title="Hapus" aria-label="Hapus"><i class="mdi mdi-delete-forever"></i></button>
                                         @endif
                                     </td>
                                 </tr>
                                 @empty
                                 <tr class="table-empty-row">
                                     <td colspan="5">
                                         <div class="table-empty">
                                             <i class="mdi mdi-database-off-outline"></i>
                                             <p>Belum ada laporan untuk filter ini.</p>
                                         </div>
                                     </td>
                                 </tr>
                                 @endforelse
                             </tbody>
                         </table>
                         {{ $laporan->links() }}
                     </div>
                 </div>
             </div>
         </div>
     </div>
 </div>
 @endsection