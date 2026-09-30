                  <div>
                      <div class="card">
                          <div class="card-body">
                              <div class="form-group">
                                  <label for="nama">Nama Unit Kerja</label>
                                  <input type="text" class="form-control form-control-sm" id="nama" placeholder="Nama Unit Kerja">
                              </div>
                              <div class="form-group">
                                  <label for="Pangkat">Deskripsi</label>
                                  <input type="text" class="form-control form-control-sm" id="deskripsi" placeholder="Deskripsi">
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

                      form - control - sm $('#store').click(function() {
                          const nama = $('#nama').val();
                          const deskripsi = $('#deskripsi').val();

                          axios.post('/store-unit-kerja', {
                              nama,
                              deskripsi,
                          }).then((response) => {
                              Swal.fire({
                                  title: 'Berhasil...',
                                  position: 'top-end',
                                  icon: 'success',
                                  text: 'Berhasil! Data Berhasil Ditambahkan.',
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