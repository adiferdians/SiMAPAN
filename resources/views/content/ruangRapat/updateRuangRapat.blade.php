                  <div>
                      <div class="grid-margin stretch-card">
                          <div class="card">
                              <div class="card-body">
                                  <div class="form-group">
                                      <label for="nama">Nama Ruangan</label>
                                      <input type="text" id="id" value="{{$ruang->id}}" hidden>
                                      <input type="text" class="form-control form-control-sm" id="nama" placeholder="Nama Ruangan" value="{{$ruang->nama}}">
                                  </div>
                                  <div class="form-group">
                                      <label for="lantai">Lantai</label>
                                      <input type="text" class="form-control form-control-sm" id="lantai" placeholder="Lantai" value="{{$ruang->lantai}}">
                                  </div>
                                  <div class="form-group">
                                      <label for="gedung">Lokasi</label>
                                      <input
                                          class="form-control form-control-sm"
                                          list="gedung_options"
                                          id="gedung"
                                          placeholder="Pilih atau ketik gedung..."
                                          value="{{$ruang->gedung}}">

                                      <datalist id="gedung_options">
                                          <option value="A">
                                          <option value="B">
                                          <option value="MPR/DPD RI">
                                      </datalist>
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
                      $('#cancle').click(function() {
                          $('#myModal').modal('hide');
                      })

                      $('#store').click(function() {
                          const id = $('#id').val();
                          const nama = $('#nama').val();
                          const gedung = $('#gedung').val();
                          const lantai = $('#lantai').val();

                          axios.post('/store-ruang-rapat', {
                              id,
                              nama,
                              gedung,
                              lantai,
                          }).then((response) => {
                              Swal.fire({
                                  title: 'Berhasil...',
                                  position: 'top-end',
                                  icon: 'success',
                                  text: 'Berhasil! Data Berhasil Diubah.',
                                  showConfirmButton: false,
                                  width: '400px',
                                  timer: 3000
                              }).then((response) => {
                                  location.reload();
                              })
                          }).catch((err) => {
                              console.log(err);

                              Swal.fire({
                                  title: 'Error',
                                  position: 'top-end',
                                  icon: 'error',
                                  text: err.response.data.messages,
                                  showConfirmButton: false,
                                  width: '400px',
                                  timer: 3000
                              })
                          })
                      })
                  </script>