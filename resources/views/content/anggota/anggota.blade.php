 @extends('layout.master')
 @section('Pendukung', 'active')
 @section('Anggota', 'active')
 @section('title', 'Anggota Risalah')
 @section('content')

 <div class="content-wrapper">
     <div class="row">
         <div class="col-md-12 grid-margin stretch-card">
             <div class="card">
                 <div class="card-body table-title">
                     <div class="judul">
                         <h3 class="font-weight-bold">Data Anggota Risalah</h3>
                     </div>
                     <div>
                         <button type="button" id="addAnggota" class="btn btn-info"><i class="mdi mdi-account-plus"></i> Input Data</button>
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
                                         <h5 class="th-text">NIP</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Jabatan</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Telepon</h5>
                                     </th>
                                     <th>
                                         <h5 class="th-text">Status</h5>
                                     </th>
                                     <th class="text-end">Aksi</th>
                                 </tr>
                             </thead>
                             <tbody>
                                 @forelse($anggota as $item)
                                 <tr>
                                     <td class="font-weight-bold">{{ $anggota->firstItem() + $loop->index }}</td>
                                     <td class="font-weight-bold">{{$item->nama}}</td>
                                     <td class="font-weight-bold">{{$item->nip}}</td>
                                     <td class="font-weight-bold">{{$item->jabatan}}</td>
                                     <td>{{$item->telepon}} </td>
                                     @php [$stTeks, $stKelas, $stKet] = $item->penandaStatus(); @endphp
                                     <td>
                                         <span class="st-tanda {{ $stKelas }}" @if ($stKet) title="{{ $stKet }}" @endif>
                                             <i class="mdi mdi-circle-medium"></i>{{ $stTeks }}
                                             @if (in_array($stKelas, ['cuti', 'dl'], true))<small>{{ $stKet }}</small>@endif
                                         </span>
                                     </td>
                                     <td style="display: flex; justify-content: center;">
                                         @if (auth()->user()?->role === 'admin')
                                         <button type="button" class="btn btn-action btn-outline-info" onclick="editAnggota({{$item->id}})" title="Ubah" aria-label="Ubah"><i class="mdi mdi-pencil"></i></button>
                                         @endif
                                         @if ($item->bolehAturCutiOleh(auth()->user()))
                                         <button type="button" class="btn btn-action btn-outline-warning" onclick="cutiAnggota({{$item->id}})" title="Jadwal cuti" aria-label="Jadwal cuti"><i class="mdi mdi-calendar-remove-outline"></i></button>
                                         <button type="button" class="btn btn-action btn-outline-dl" onclick="dinasLuarAnggota({{$item->id}})" title="Jadwal dinas luar" aria-label="Jadwal dinas luar"><i class="mdi mdi-briefcase-outline"></i></button>
                                         @endif
                                         <button type="button" class="btn btn-action btn-outline-secondary" onclick="viewAnggota({{$item->id}})" title="Lihat detail" aria-label="Lihat detail"><i class="mdi mdi-book-open-variant"></i></button>
                                         @if (auth()->user()?->role === 'admin')
                                         <button type="button" class="btn btn-action btn-outline-danger" onclick="deleteAnggota({{$item->id}})" title="Hapus" aria-label="Hapus"><i class="mdi mdi-delete-forever"></i></button>
                                         @endif
                                     </td>
                                 </tr>
                                 @empty
                                 <tr class="table-empty-row">
                                     <td colspan="7">
                                         <div class="table-empty">
                                             <i class="mdi mdi-database-off-outline"></i>
                                             <p>Belum ada data anggota.</p>
                                         </div>
                                     </td>
                                 </tr>
                                 @endforelse
                             </tbody>
                         </table>
                         {{ $anggota->links() }}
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
         axios.get('/createAnggota')
             .then(function(response) {
                 $('.modal-title').html("Tambahkan Anggota");
                 $(".modal-dialog");
                 $('.modal-body').html(response.data);
                 $('#myModal').modal('show');
             })
             .catch(function(error) {
                 console.log(error);
             });
     })

     function viewAnggota(id) {
         axios.get('/viewAnggota/' + id)
             .then(function(response) {
                 $('.modal-title').html("Data Anggota");
                 $(".modal-dialog");
                 $('.modal-body').html(response.data);
                 $('#myModal').modal('show');
             })
             .catch(function(error) {
                 console.log(error);
             });
     }

     function cutiAnggota(id) {
         axios.get('/anggota/' + id + '/cuti')
             .then(function(response) {
                 $('.modal-title').html("Jadwal Cuti");
                 $('.modal-body').html(response.data);
                 window.cutiBerubah = false;
                 // Penanda status di tabel diperbarui setelah modal ditutup bila ada perubahan
                 $('#myModal').one('hidden.bs.modal', () => window.cutiBerubah && location.reload());
                 $('#myModal').modal('show');
             })
             .catch(function(error) {
                 console.log(error);
             });
     }     function dinasLuarAnggota(id) {
         axios.get('/anggota/' + id + '/dinas-luar')
             .then(function(response) {
                 $('.modal-title').html("Jadwal Dinas Luar");
                 $('.modal-body').html(response.data);
                 window.cutiBerubah = false;
                 // Penanda status di tabel diperbarui setelah modal ditutup bila ada perubahan
                 $('#myModal').one('hidden.bs.modal', () => window.cutiBerubah && location.reload());
                 $('#myModal').modal('show');
             })
             .catch(function(error) {
                 console.log(error);
             });
     }

     function editAnggota(id) {
         axios.get('/editAnggota/' + id)
             .then(function(response) {
                 $('.modal-title').html("Ubah Data Anggota");
                 $(".modal-dialog");
                 $('.modal-body').html(response.data);
                 $('#myModal').modal('show');
             })
             .catch(function(error) {
                 console.log(error);
             });
     }

     function deleteAnggota(id) {
         Swal.fire({
             title: 'Hapus anggota ini?',
             text: "Data dipindahkan ke Data Terhapus dan masih dapat dipulihkan admin.",
             icon: 'warning',
             showCancelButton: true,
             confirmButtonText: 'Hapus',
             cancelButtonText: 'Batal',
             reverseButtons: true
         }).then((result) => {
             if (result.isConfirmed) {
                 axios.post('deleteAnggota/' + id)
                     .then(() => {
                         Swal.fire({
                             title: 'Success',
                             position: 'top-end',
                             icon: 'success',
                             text: 'Data deleted successfuly!',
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