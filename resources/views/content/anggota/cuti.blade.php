@php $lbl = $info['label']; $kecil = strtolower($lbl); $slug = $info['slug']; @endphp
<div class="cuti-wrap jenis-{{ $info['kelas'] }}">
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
            <input type="text" class="form-control" id="cutiKet" maxlength="255" placeholder="{{ $jenis === 'dinas_luar' ? 'Tujuan / keperluan, mis. Kunjungan kerja Komite I ke Mataram' : 'Cuti tahunan, sakit, alasan penting…' }}">
        </div>
        <div class="col-12 text-end">
            <button type="button" class="btn btn-primary btn-sm" id="cutiTambah"><i class="mdi mdi-plus"></i> Tambah</button>
        </div>
    </div>

    @php
        $baris = function ($c) use ($hari, $info) {
            $tgl = $c->mulai->locale('id')->isoFormat('D MMM YYYY')
                . ($c->mulai->equalTo($c->selesai) ? '' : ' – ' . $c->selesai->locale('id')->isoFormat('D MMM YYYY'));
            $tanda = $c->selesai->lt($hari) ? ['Selesai', 'lewat'] : ($c->mulai->gt($hari) ? ['Akan datang', 'nanti'] : ['Sedang ' . strtolower($info['label']), 'kini']);
            return [$tgl, $tanda];
        };
    @endphp

    <h6 class="cuti-sub">Sedang &amp; akan datang</h6>
    <ul class="cuti-list" id="cutiList">
        @forelse ($berjalan as $c)
        @php [$tgl, [$tTeks, $tKelas]] = $baris($c); @endphp
        <li>
            <i class="mdi {{ $jenis === 'dinas_luar' ? 'mdi-briefcase-outline' : 'mdi-calendar-range' }}"></i>
            <div>
                <strong>{{ $tgl }} <span class="cuti-tanda {{ $tKelas }}">{{ $tTeks }}</span></strong>
                <small>{{ $c->keterangan ?: '-' }} · {{ $c->mulai->diffInDays($c->selesai) + 1 }} hari</small>
            </div>
            <button type="button" class="btn btn-action btn-outline-danger cuti-hapus" data-id="{{ $c->id }}" title="Hapus" aria-label="Hapus"><i class="mdi mdi-delete-outline"></i></button>
        </li>
        @empty
        <li class="lp-empty">Tidak ada {{ $kecil }} yang sedang berjalan atau dijadwalkan.</li>
        @endforelse
    </ul>

    <h6 class="cuti-sub">Riwayat</h6>
    <ul class="cuti-list cuti-riwayat" id="cutiRiwayat">
        @forelse ($riwayat as $c)
        @php [$tgl] = $baris($c); @endphp
        <li>
            <i class="mdi mdi-calendar-check-outline"></i>
            <div>
                <strong>{{ $tgl }}</strong>
                <small>{{ $c->keterangan ?: '-' }} · {{ $c->mulai->diffInDays($c->selesai) + 1 }} hari</small>
            </div>
            <button type="button" class="btn btn-action btn-outline-danger cuti-hapus" data-id="{{ $c->id }}" title="Hapus" aria-label="Hapus"><i class="mdi mdi-delete-outline"></i></button>
        </li>
        @empty
        <li class="lp-empty">Belum ada riwayat {{ $kecil }}.</li>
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
        const muatUlang = () => axios.get(`/anggota/${idAnggota}/{{ $slug }}`).then(r => $('#myModal .modal-body').html(r.data));
        $('#cutiMulai').on('change', function() {
            if (!$('#cutiSelesai').val() || $('#cutiSelesai').val() < this.value) $('#cutiSelesai').val(this.value);
        });
        $('#cutiTambah').on('click', function() {
            const $b = $(this).prop('disabled', true);
            axios.post(`/anggota/${idAnggota}/{{ $slug }}`, {
                mulai: $('#cutiMulai').val(),
                selesai: $('#cutiSelesai').val(),
                keterangan: $('#cutiKet').val(),
            }).then(() => { muatUlang(); window.cutiBerubah = true; }).catch(err => {
                const d = err.response?.data;
                Swal.fire({ icon: 'error', title: 'Gagal', text: d?.messages || 'Terjadi kesalahan.' });
            }).finally(() => $b.prop('disabled', false));
        });
        $('#cutiList, #cutiRiwayat').on('click', '.cuti-hapus', function() {
            const id = $(this).data('id');
            Swal.fire({ title: 'Hapus jadwal {{ $kecil }} ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', reverseButtons: true })
                .then(r => r.isConfirmed && axios.post(`/cuti/${id}/hapus`).then(() => { muatUlang(); window.cutiBerubah = true; }));
        });
    })();
</script>
