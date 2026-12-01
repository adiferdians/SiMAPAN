@extends('layout.master')
@section('title', 'Profil')
@section('content')

<div class="content-wrapper form-page">
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title">
                    <div class="judul">
                        <h3 class="font-weight-bold">Profil Saya</h3>
                        <h5 class="font-weight-normal text-muted mb-0">Perbarui data diri dan foto profil</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <input type="text" id="idAnggota" value="{{ $user->id }}" hidden>

                    <div class="form-group">
                        <label for="pProfil" class="form-label">Upload Foto Profil</label>
                        {{-- Dibatasi hanya file gambar pada dialog picker --}}
                        <input class="form-control" id="pProfil" type="file" accept="image/png, image/jpeg, image/jpg, image/webp">
                        <small class="text-muted">*Format yang diizinkan: JPG, JPEG, PNG, WEBP (Maks 2MB)</small>
                    </div>

                    <div class="form-group">
                        <label for="nama">Nama</label>
                        <input type="text" class="form-control form-control-sm" id="nama" placeholder="Nama" value="{{ $user->nama }}">
                    </div>
                    <div class="form-group">
                        <label for="nip">NIP</label>
                        <input type="text" class="form-control form-control-sm" id="nip" placeholder="NIP" value="{{ $user->nip }}">
                    </div>
                    <div class="form-group">
                        <label for="telepon">Telepon</label>
                        <input type="text" class="form-control form-control-sm" id="telepon" placeholder="Telepon" value="{{ $user->telepon }}">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control form-control-sm" id="email" placeholder="Email" value="{{ $user->email }}">
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-group">
                        <label for="pangkat">Pangkat</label>
                        <input type="text" class="form-control form-control-sm" id="pangkat" placeholder="Pangkat" value="{{ $user->pangkat_golongan }}">
                    </div>
                    <div class="form-group">
                        <label for="jabatan">Jabatan</label>
                        <input type="text" class="form-control form-control-sm" id="jabatan" placeholder="Jabatan" value="{{ $user->jabatan }}">
                    </div>
                    <div class="form-group" style="display: flex;">
                        <div class="col-md-6 grid-margin separasi">
                            <label for="status">Status</label>
                            <select class="form-select" id="status" disabled title="Hanya bisa diubah admin lewat menu Anggota">
                                <option value="aktif" {{ $user->status == "aktif" ? "selected" : "" }}>Aktif</option>
                                <option value="nonaktif" {{ $user->status == "nonaktif" ? "selected" : "" }}>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-6 grid-margin separasi">
                            <label for="role">Role</label>
                            <select class="form-select" id="role" disabled title="Hanya bisa diubah admin lewat menu Anggota">
                                <option value="admin" {{ $user->role == "admin" ? "selected" : "" }}>Admin</option>
                                <option value="anggota" {{ $user->role == "anggota" ? "selected" : "" }}>Anggota</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <div class="form-group">
                            <label for="jk">Jenis Kelamin</label><br>
                            <div style="display: flex;" id="jk">
                                <div class="form-group col-md-6 grid-margin separasi">
                                    <input class="form-check-input" type="radio" name="flexRadioDefault" id="laki" value="L" {{ $user->jk == "L" ? "checked" : "" }}>
                                    <label class="form-check-label" for="laki">Laki-Laki</label>
                                </div>
                                <div class="form-group col-md-6 grid-margin separasi">
                                    <input class="form-check-input" type="radio" name="flexRadioDefault" id="perempuan" value="P" {{ $user->jk == "P" ? "checked" : "" }}>
                                    <label class="form-check-label" for="perempuan">Perempuan</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="btn-modal">
            <button type="submit" id="store" class="btn btn-primary me-2">Update</button>
            <button class="btn btn-secondary" id="cancle">Batal</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('#store').click(function() {
        const id = $('#idAnggota').val();
        const fileInput = $('#pProfil')[0].files[0];

        // Validasi Sisi Client jika user memilih file
        if (fileInput) {
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            const maxSize = 2 * 1024 * 1024; // 2 MB

            if (!allowedTypes.includes(fileInput.type)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Format File Salah',
                    text: 'Hanya file gambar (JPG, JPEG, PNG, WEBP) yang diperbolehkan!'
                });
                return;
            }

            if (fileInput.size > maxSize) {
                Swal.fire({
                    icon: 'error',
                    title: 'Ukuran Terlalu Besar',
                    text: 'Ukuran foto maksimal 2MB!'
                });
                return;
            }
        }

        // Gunakan FormData untuk menangani Upload File
        let formData = new FormData();
        formData.append('id', id);
        formData.append('nama', $('#nama').val());
        formData.append('nip', $('#nip').val());
        formData.append('telepon', $('#telepon').val());
        formData.append('email', $('#email').val());
        formData.append('jk', $('input[name="flexRadioDefault"]:checked').val());
        formData.append('jabatan', $('#jabatan').val());
        formData.append('pangkat', $('#pangkat').val());

        // Lampirkan file jika ada yang diupload
        if (fileInput) {
            formData.append('foto_profil', fileInput);
        }

        axios.post('/storeAnggota/' + id, formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        }).then((response) => {
            Swal.fire({
                title: 'Berhasil!',
                position: 'top-end',
                icon: 'success',
                text: 'Data Anggota Berhasil Diubah!',
                showConfirmButton: false,
                width: '400px',
                timer: 3000
            }).then(() => {
                location.reload();
            });
        }).catch((err) => {
            let errorMsg = err.response?.data?.error?.details || err.response?.data?.message || 'Terjadi kesalahan sistem';
            Swal.fire({
                title: 'Error',
                position: 'top-end',
                icon: 'error',
                text: errorMsg,
                showConfirmButton: false,
                width: '400px',
                timer: 3000
            });
        });
    });

    $('#cancle').click(function() {
        $('#myModal').modal('hide');
    });
</script>
@endpush