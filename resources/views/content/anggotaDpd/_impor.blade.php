<div class="agf-form" id="formImporDpd">
    <p class="export-desc mb-2">
        Baris pertama berisi judul kolom: <b>Nama</b> (wajib, lengkap dengan gelar), <b>Provinsi</b> dan <b>Keterangan</b> (opsional).
        Nama yang sudah ada dilewati. Format .xlsx / .xls / .csv, maks. 5 MB.
    </p>
    <label class="imp-zona" for="dpdFile" tabindex="0">
        <input type="file" id="dpdFile" accept=".xlsx,.xls,.csv" hidden>
        <i class="mdi mdi-file-excel-outline"></i>
        <span class="imp-zona-judul" id="dpdFileNama">Klik untuk memilih file</span>
        <span class="imp-zona-sub">Nama · Provinsi · Keterangan</span>
    </label>
    <div class="btn-modal">
        <button type="button" class="btn agf-btn-batal" id="cancle">Batal</button>
        <button type="button" class="btn agf-btn-simpan" id="store" disabled><i class="mdi mdi-database-import-outline"></i> Impor</button>
    </div>
</div>
<script>
    (function() {
        $('#dpdFile').on('change', function() {
            $('#dpdFileNama').text(this.files[0]?.name || 'Klik untuk memilih file');
            $('#store').prop('disabled', !this.files[0]);
        });
        $('#store').on('click', function() {
            const f = $('#dpdFile')[0].files[0];
            if (!f) return;
            const fd = new FormData(); fd.append('file', f);
            const $b = $(this).prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Mengimpor…');
            axios.post('/anggota-dpd/impor', fd)
                .then(({ data }) => Swal.fire({ icon: 'success', title: 'Impor selesai', text: data.message }).then(() => location.reload()))
                .catch(err => { $b.prop('disabled', false).html('<i class="mdi mdi-database-import-outline"></i> Impor'); Swal.fire({ icon: 'error', title: 'Gagal', text: err.response?.data?.messages || 'File tidak dapat diimpor.' }); });
        });
        $('#cancle').on('click', () => $('#myModal').modal('hide'));
    })();
</script>
