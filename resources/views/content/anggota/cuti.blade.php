<div class="cuti-wrap">
    <p class="cuti-nama"><i class="mdi mdi-account-outline"></i> {{ $anggota->nama }}</p>

    <div class="row g-2 cuti-form">
        <div class="col-sm-6">
            <label for="cutiMulai" class="form-label">Mulai</label>
            <input type="date" class="form-control" id="cutiMulai">
        </div>
        <div class="col-sm-6">
            <label for="cutiSelesai" class="form-label">Selesai</label>
            <input type="date" class="form-control" id="cutiSelesai">
        </div>
        <div class="col-12">
            <label for="cutiKet" class="form-label">Keterangan</label>
            <input type="text" class="form-control" id="cutiKet" maxlength="255" placeholder="Cuti tahunan, dinas luar, sakit…">
        </div>
        <div class="col-12 text-end">
            <button type="button" class="btn btn-primary btn-sm" id="cutiTambah"><i class="mdi mdi-plus"></i> Tambah</button>
        </div>
    </div>

    <h6 class="cuti-sub">Jadwal tercatat</h6>
    <ul class="cuti-list" id="cutiList">
        @forelse ($anggota->cuti->sortByDesc('mulai') as $c)
        <li>
            <i class="mdi mdi-calendar-range"></i>
            <div>
                <strong>{{ $c->mulai->locale('id')->isoFormat('D MMM YYYY') }}@if (! $c->mulai->equalTo($c->selesai)) – {{ $c->selesai->locale('id')->isoFormat('D MMM YYYY') }}@endif</strong>
                <small>{{ $c->keterangan ?: '-' }} · {{ $c->mulai->diffInDays($c->selesai) + 1 }} hari</small>
            </div>
            <button type="button" class="btn btn-action btn-outline-danger cuti-hapus" data-id="{{ $c->id }}" title="Hapus" aria-label="Hapus"><i class="mdi mdi-delete-outline"></i></button>
        </li>
        @empty
        <li class="lp-empty">Belum ada jadwal cuti.</li>
        @endforelse
    </ul>
</div>
<div class="btn-modal">
    <button class="btn btn-secondary" id="cancle">Tutup</button>
</div>
<script>
    $('#cancle').click(() => $('#myModal').modal('hide'));
    (function() {
        const idAnggota = {{ $anggota->id }};
        const muatUlang = () => axios.get(`/anggota/${idAnggota}/cuti`).then(r => $('#myModal .modal-body').html(r.data));
        $('#cutiMulai').on('change', function() {
            if (!$('#cutiSelesai').val() || $('#cutiSelesai').val() < this.value) $('#cutiSelesai').val(this.value);
        });
        $('#cutiTambah').on('click', function() {
            const $b = $(this).prop('disabled', true);
            axios.post(`/anggota/${idAnggota}/cuti`, {
                mulai: $('#cutiMulai').val(),
                selesai: $('#cutiSelesai').val(),
                keterangan: $('#cutiKet').val(),
            }).then(muatUlang).catch(err => {
                const d = err.response?.data;
                Swal.fire({ icon: 'error', title: 'Gagal', text: d?.messages || 'Terjadi kesalahan.' });
            }).finally(() => $b.prop('disabled', false));
        });
        $('#cutiList').on('click', '.cuti-hapus', function() {
            const id = $(this).data('id');
            Swal.fire({ title: 'Hapus jadwal cuti ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', reverseButtons: true })
                .then(r => r.isConfirmed && axios.post(`/cuti/${id}/hapus`).then(muatUlang));
        });
    })();
</script>
