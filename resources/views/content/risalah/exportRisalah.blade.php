<div class="export-form">
    <p class="export-desc">Pilih rentang tanggal rapat yang akan diexport ke file Excel.</p>
    <div class="row g-3">
        <div class="col-sm-6 form-group mb-0">
            <label for="start">Tanggal Mulai</label>
            <input type="date" class="form-control" id="start">
        </div>
        <div class="col-sm-6 form-group mb-0">
            <label for="end">Tanggal Selesai</label>
            <input type="date" class="form-control" id="end">
        </div>
    </div>
    <div class="export-presets">
        <span>Cepat:</span>
        <button type="button" class="btn-preset" data-range="bulan-ini">Bulan ini</button>
        <button type="button" class="btn-preset" data-range="bulan-lalu">Bulan lalu</button>
        <button type="button" class="btn-preset" data-range="tahun-ini">Tahun ini</button>
    </div>
</div>
<div class="btn-modal">
    <button type="submit" id="store" class="btn btn-primary"><i class="mdi mdi-file-excel"></i> Export</button>
    <button class="btn btn-warning" id="cancle">Batal</button>
</div>

<script>
    // Modal export cukup kecil (bukan modal-xl)
    $('#myModal .modal-dialog').removeClass('modal-xl');

    // Pilihan rentang cepat
    $('.btn-preset').on('click', function() {
        const now = new Date();
        const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        let start, end;
        switch ($(this).data('range')) {
            case 'bulan-ini':
                start = new Date(now.getFullYear(), now.getMonth(), 1);
                end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                break;
            case 'bulan-lalu':
                start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                end = new Date(now.getFullYear(), now.getMonth(), 0);
                break;
            default:
                start = new Date(now.getFullYear(), 0, 1);
                end = new Date(now.getFullYear(), 11, 31);
        }
        $('#start').val(iso(start));
        $('#end').val(iso(end));
        $('.btn-preset').removeClass('active');
        $(this).addClass('active');
    });

                      $('#store').on('click', function(e) {
                          e.preventDefault();

                          const start = $('#start').val();
                          const end = $('#end').val();
                          const csrf = $('meta[name="csrf-token"]').attr('content');

                          if (!start || !end) {
                              return Swal.fire('Error', 'Tanggal mulai dan selesai wajib diisi.', 'error');
                          }

                          $('#store').prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Mengeksport...');

                          axios.post('/getExport', {
                                  start,
                                  end
                              }, {
                                  headers: {
                                      'X-CSRF-TOKEN': csrf
                                  },
                                  responseType: 'blob'
                              })
                              .then(({
                                  data,
                                  headers
                              }) => {
                                  const filename = headers['content-disposition']?.match(/filename="?([^"]+)"?/)?.[1] || 'laporan.xlsx';
                                  const url = URL.createObjectURL(new Blob([data]));
                                  $('<a>')
                                      .attr({
                                          href: url,
                                          download: filename
                                      })
                                      .appendTo('body')[0].click();
                                  URL.revokeObjectURL(url);

                                  Swal.fire({
                                      title: 'Berhasil',
                                      icon: 'success',
                                      text: 'Data berhasil diexport!',
                                      position: 'top-end',
                                      showConfirmButton: false,
                                      width: 400,
                                      timer: 3000
                                  });
                                  setTimeout(() => {
                                      $('#myModal').modal('hide');
                                  }, 1600);
                              })
                              .catch(() => {
                                  Swal.fire({
                                      title: 'Error',
                                      icon: 'error',
                                      text: 'Export gagal',
                                      position: 'top-end',
                                      showConfirmButton: false,
                                      width: 400,
                                      timer: 3000
                                  });
                              })
                              .finally(() => {
                                  $('#store').prop('disabled', false).html('<i class="mdi mdi-file-excel"></i> Export');
                              });
                      });

                      $('#cancle').click(function() {
                          $('#myModal').modal('hide');
                      })
                  </script>