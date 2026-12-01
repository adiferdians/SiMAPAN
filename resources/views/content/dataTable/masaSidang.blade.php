@php
$listMasaSidang = [
1 => 'MS I',
2 => 'MS II',
3 => 'MS III',
4 => 'MS IV',
5 => 'MS V',
];
@endphp

<form id="formMasaSidang">
    @foreach ($listMasaSidang as $id => $nama)
    @php
    $sidang = $dataSidang->get($id);
    $startDate = $sidang ? $sidang->start_date : '';
    $endDate = $sidang ? $sidang->end_date : '';
    @endphp
    <div class="mb-3 row g-2 align-items-center" data-sidang-id="{{ $id }}">
        <label class="col-sm-3 col-form-label fw-bold">{{ $nama }}</label>
        <div class="col-sm-4">
            <input type="date"
                class="form-control form-control-sm input-start"
                value="{{ $startDate }}"
                title="Tanggal Mulai {{ $nama }}">
        </div>
        <div class="col-sm-1 text-center font-weight-bold">-</div>
        <div class="col-sm-4">
            <input type="date"
                class="form-control form-control-sm input-end"
                value="{{ $endDate }}"
                title="Tanggal Selesai {{ $nama }}">
        </div>
    </div>
    @endforeach

    <div class="text-right mt-3">
        <button type="button" class="btn btn-secondary mr-2" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btnSimpanTanggal">Simpan Perubahan</button>
    </div>
</form>

<script>
    $(document).ready(function() {
        $('#btnSimpanTanggal').off('click').on('click', function(e) {
            e.preventDefault();

            const masa_sidang = [];
            let validationError = null;
            let prevEnd = null;
            let prevId = null;

            // Ambil data terbaru dari input modal
            $('[data-sidang-id]').each(function(index) {
                const id = $(this).data('sidang-id');
                const start = $(this).find('.input-start').val() || null;
                const end = $(this).find('.input-end').val() || null;

                // 1. Validasi tanggal selesai tidak boleh sebelum tanggal mulai
                if (start && end && new Date(end) < new Date(start)) {
                    validationError = `MS ${id}: Tanggal selesai tidak boleh mendahului tanggal mulai.`;
                    return false;
                }

                // 2. Validasi urutan antar masa sidang
                if (start) {
                    if (index > 0 && !prevEnd && prevId !== null) {
                        validationError = `MS ${id} belum bisa dibuka karena MS ${prevId} belum memiliki tanggal selesai.`;
                        return false;
                    }

                    if (prevEnd && new Date(start) <= new Date(prevEnd)) {
                        validationError = `MS ${id} harus dimulai setelah MS ${prevId} selesai (${prevEnd}).`;
                        return false;
                    }
                }

                if (start) {
                    prevEnd = end;
                    prevId = id;
                }

                masa_sidang.push({
                    id: id,
                    tanggal_mulai: start,
                    tanggal_selesai: end
                });
            });

            if (validationError) {
                Swal.fire({
                    title: 'Validasi Tanggal',
                    text: validationError,
                    icon: 'warning',
                    position: 'top-end',
                    showConfirmButton: false,
                    width: '420px',
                    timer: 3500
                });
                return;
            }

            // Disable button saat proses kirim untuk mencegah spam click
            const btn = $(this);
            btn.prop('disabled', true).text('Menyimpan...');

            // Kirim payload update ke backend
            axios.post('/simpanMasaSidang', {
                    masa_sidang
                })
                .then(function(response) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: response.data.message || 'Masa sidang berhasil diperbarui.',
                        icon: 'success',
                        position: 'top-end',
                        showConfirmButton: false,
                        width: '400px',
                        timer: 2000
                    }).then(() => {
                        $('#myModal').modal('hide');
                        location.reload();
                    });
                })
                .catch(function(err) {
                    console.error(err);
                    btn.prop('disabled', false).text('Simpan Perubahan');
                    Swal.fire({
                        title: 'Gagal Memperbarui',
                        text: err.response?.data?.message || 'Terjadi kesalahan sistem.',
                        icon: 'error',
                        position: 'top-end',
                        showConfirmButton: false,
                        width: '400px',
                        timer: 3500
                    });
                });
        });
    });
</script>