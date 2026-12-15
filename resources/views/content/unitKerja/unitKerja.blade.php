 @extends('layout.master')
 @section('Pendukung', 'active')
 @section('unit', 'active')
 @section('title', 'Unit Kerja')
 @section('content')

 <div class="content-wrapper">
     <div class="row">
         <div class="col-md-12 grid-margin stretch-card">
             <div class="card">
                 <div class="card-body table-title">
                     <div class="judul">
                         <h3 class="font-weight-bold">Data Unit Kerja</h3>
                     </div>
                     <div>
                         @if (auth()->user()?->role === 'admin')
                         <button type="button" id="addAnggota" class="btn btn-info"><i class="mdi mdi-account-plus"></i btn-action> Input Data</button>
                         @endif
                     </div>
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
                                         <h5 class="th-text">No</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Nama</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Deskripsi</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Alat kelengkapan</h5>
                                     </th>
                                     @if (auth()->user()?->role === 'admin')<th class="text-end">Aksi</th>@endif
                                 </tr>
                             </thead>
                             <tbody>
                                 @forelse($unit as $item)
                                 <tr class="baris-detail" data-detail="/view-unit-kerja/{{$item->id}}" data-judul="Data Unit Kerja" tabindex="0" title="Klik untuk melihat detail">
                                     <td class="font-weight-bold">{{ $unit->firstItem() + $loop->index }}</td>
                                     <td class="font-weight-bold">{{$item->nama}}</td>
                                     <td class="font-weight-bold">{{$item->deskripsi}}</td>
                                     <td>@if ($item->alatKelengkapan)<span class="dpd-alkel-tag">{{ $item->alatKelengkapan->label }}</span>@else<span class="text-muted">–</span>@endif</td>
                                     @if (auth()->user()?->role === 'admin')
                                     <td style="display: flex; justify-content: center;">
                                         <button type="button" class="btn btn-action btn-outline-info" onclick="editRuangRapat({{$item->id}})" title="Ubah" aria-label="Ubah"><i class="mdi mdi-pencil"></i></button>
                                         <button type="button" class="btn btn-action btn-outline-danger" onclick="deleteAnggota({{$item->id}})" title="Hapus" aria-label="Hapus"><i class="mdi mdi-delete-forever"></i></button>
                                     </td>
                                     @endif
                                 </tr>
                                 @empty
                                 <tr class="table-empty-row">
                                     <td colspan="5">
                                         <div class="table-empty">
                                             <i class="mdi mdi-database-off-outline"></i>
                                             <p>Belum ada data unit kerja.</p>
                                         </div>
                                     </td>
                                 </tr>
                                 @endforelse
                             </tbody>
                         </table>
                         {{ $unit->links() }}
                     </div>
                 </div>
             </div>
         </div>
     </div>
 </div>

 @endsection
 @push('scripts')
 <script>
     $('#addAnggota').click(function() {
         axios.get('/create-unit-kerja')
             .then(function(response) {
                 $('.modal-title').html("Tambahkan Unit Kerja");
                 $(".modal-dialog").removeClass('modal-xl');
                 $('.modal-body').html(response.data);
                 $('#myModal').modal('show');
             })
             .catch(function(error) {
                 console.log(error);
             });
     })

     function editRuangRapat(id) {
         axios.get('/edit-unit-kerja/' + id)
             .then(function(response) {
                 $('.modal-title').html("Ubah Unit Kerja");
                 $(".modal-dialog").removeClass('modal-xl');
                 $('.modal-body').html(response.data);
                 $('#myModal').modal('show');
             })
             .catch(function(error) {
                 console.log(error);
             });
     }

     function deleteAnggota(id) {
         Swal.fire({
             title: 'Apakah Anda Yakin?',
             text: "Data Yang Dihapus Tidak Dapat di Pulihkan!",
             icon: 'warning',
             showCancelButton: true,
             confirmButtonText: 'Hapus',
             cancelButtonText: 'Batal',
             reverseButtons: true
         }).then((result) => {
             if (result.isConfirmed) {
                 axios.post('delete-unit-kerja/' + id)
                     .then(() => {
                         Swal.fire({
                             title: 'Berhasil',
                             position: 'top-end',
                             icon: 'success',
                             text: 'Data berhasil dihapus!',
                             showConfirmButton: false,
                             width: '400px',
                             timer: 3000
                         });
                         setTimeout(() => {
                             location.reload();
                         }, 1600);
                     })
                     .catch((err) => {
                         Swal.fire({
                             title: 'Error',
                             position: 'top-end',
                             icon: 'error',
                             text: err,
                             showConfirmButton: false,
                             width: '400px',
                             timer: 3000
                         });
                     });
             }
         });
     }
 </script>
 @endpush