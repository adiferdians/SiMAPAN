<div class="agf-form" id="formImporDpd">
    <div class="export-desc mb-2">
        <p class="mb-1"><b>Keanggotaan alat kelengkapan</b> — 1 baris = 1 anggota pada 1 alkel. Kolom: <b>No Anggota</b>, <b>Nama</b>, <b>Provinsi</b>, <b>Alat Kelengkapan</b> (nama/singkatan, mis. Komite I, PPUU, Panmus), <b>Jabatan</b> (kosong = Anggota), <b>Tahun Sidang</b> (mis. 2026-2027).
        Susunan alkel pada tahun sidang yang ada di file <u>menggantikan</u> susunan lama; tahun sidang lain tidak berubah.</p>
        <p class="mb-0"><b>Daftar anggota saja</b> — cukup kolom <b>Nama</b> (+ No Anggota, Provinsi, Keterangan opsional).
        Anggota dicocokkan lewat No Anggota lalu nama. Bila ada baris yang salah, tidak ada data yang disimpan. Format .xlsx / .xls / .csv, maks. 5 MB.</p>
    </div>
    <label class="imp-zona" for="dpdFile" tabindex="0">
        <input type="file" id="dpdFile" accept=".xlsx,.xls,.csv" hidden>
        <i class="mdi mdi-file-excel-outline"></i>
        <span class="imp-zona-judul" id="dpdFileNama">Klik untuk memilih file</span>
        <span class="imp-zona-sub">No Anggota · Nama · Provinsi · Alat Kelengkapan · Jabatan · Tahun Sidang</span>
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
                .catch(err => { $b.prop('disabled', false).html('<i class="mdi mdi-database-import-outline"></i> Impor'); Swal.fire({ icon: 'error', title: 'Impor dibatalkan', text: err.response?.data?.messages || 'File tidak dapat diimpor.' }); });
        });
        $('#cancle').on('click', () => $('#myModal').modal('hide'));
    })();
</script>
