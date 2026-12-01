                  <div>
                      <div class="col-md-6 grid-margin stretch-card">
                          <div class="card">
                              <div class="card-body">
                                  <input type="text" id="idAnggota" value="{{$anggota->id}}" hidden>
                                  <div class="form-group">
                                      <label for="nama">Nama</label>
                                      <input type="text" class="form-control form-control-sm" id="nama" placeholder="Nama" value="{{$anggota->nama}}">
                                  </div>
                                  <div class="form-group">
                                      <label for="nip">NIP</label>
                                      <input type="email" class="form-control form-control-sm" id="nip" placeholder="NIP" value="{{$anggota->nip}}">
                                  </div>
                                  <div class="form-group">
                                      <label for="telepon">Telepon</label>
                                      <input type="text" class="form-control form-control-sm" id="telepon" placeholder="Telepon" value="{{$anggota->telepon}}">
                                  </div>
                                  <div class="form-group">
                                      <label for="email">Email</label>
                                      <input type="email" class="form-control form-control-sm" id="email" placeholder="Email" value="{{$anggota->email}}">
                                  </div>
                              </div>
                          </div>
                          <div class="card">
                              <div class="card-body">
                                  <div class="form-group">
                                      <label for="pangkat">Pangkat</label>
                                      <input type="text" class="form-control form-control-sm" id="pangkat" placeholder="Pangkat" value="{{$anggota->pangkat_golongan}}">
                                  </div>
                                  <div class="form-group">
                                      <label for="jabatan">Jabatan</label>
                                      <input type="text" class="form-control form-control-sm" id="jabatan" placeholder="Jabatan" value="{{$anggota->jabatan}}">
                                  </div>
                                  <div class="form-group" style="display: flex;">
                                      <div class="col-md-6 grid-margin separasi">
                                          <label for="status">Status</label>
                                          <select class="form-select" id="status">
                                              <option value="aktif" {{$anggota->status=="aktif" ? "selected" : ""}}>Aktif</option>
                                              <option value="inactive" {{$anggota->status=="inactive" ? "selected" : ""}}>Tidak Aktif</option>
                                          </select>
                                      </div>
                                      <div class="col-md-6 grid-margin separasi">
                                          <label for="role">Role</label>
                                          <select class="form-select" id="role">
                                              <option value="admin" {{$anggota->role=="admin" ? "selected" : ""}}>Admin</option>
                                              <option value="anggota" {{$anggota->role=="anggota" ? "selected" : ""}}>Anggota</option>
                                          </select>
                                      </div>
                                  </div>
                                  <div style="display: flex;">
                                      <div class="form-group col-md-6 grid-margin separasi">
                                          <input class="form-check-input" type="radio" name="flexRadioDefault" id="laki" value="L" {{$anggota->jk=="L" ? "checked" : ""}}>
                                          <label class="form-check-label" for="laki">
                                              Laki-Laki
                                          </label>
                                      </div>
                                      <div class="form-group col-md-6 grid-margin separasi">
                                          <input class="form-check-input" type="radio" name="flexRadioDefault" id="perempuan" value="P" {{$anggota->jk=="P" ? "checked" : ""}}>
                                          <label class="form-check-label" for="perempuan">
                                              Perempuan
                                          </label>
                                      </div>
                                  </div>
                              </div>
                          </div>
                      </div>
                      <div class="btn-modal">
                          <button type="submit" id="store" class="btn btn-primary me-2">Kirim</button>
                          <button class="btn btn-warning" id="cancle">Batal</button>
                      </div>
                  </div>

                  <script>
                      $('#store').click(function() {
                          const id = $('#idAnggota').val();
                          const nama = $('#nama').val();
                          const nip = $('#nip').val();
                          const telepon = $('#telepon').val();
                          const status = $('#status').val();
                          const role = $('#role').val();
                          const jk = $('input[name="flexRadioDefault"]:checked').val();
                          const pangkat = $('#pangkat').val();
                          const jabatan = $('#jabatan').val();
                          const email = $('#email').val();

                          axios.post('/storeAnggota/' + id, {
                              id,
                              nama,
                              nip,
                              telepon,
                              email,
                              status,
                              role,
                              jk,
                              jabatan,
                              pangkat
                          }).then((response) => {
                              Swal.fire({
                                  title: 'Success...',
                                  position: 'top-end',
                                  icon: 'success',
                                  text: 'Berhasil! Data Anggota Berhasil Diubah!',
                                  showConfirmButton: false,
                                  width: '400px',
                                  timer: 3000
                              }).then((response) => {
                                  location.reload();
                              })
                          }).catch((err) => {
                              Swal.fire({
                                  title: 'Error',
                                  position: 'top-end',
                                  icon: 'error',
                                  text: err.response.data.error.details,
                                  showConfirmButton: false,
                                  width: '400px',
                                  timer: 3000
                              })
                          })
                      })

                      $('#cancle').click(function() {
                          $('#myModal').modal('hide');
                      })
                  </script>