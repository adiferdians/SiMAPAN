@extends('layout.master')
@section('Pendukung', 'active')
@section('AnggotaDpd', 'active')
@section('title', 'Anggota DPD')
@section('content')
@php $admin = (bool) auth()->user()?->isAdmin(); @endphp
<div class="content-wrapper">
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title">
                    <div class="judul">
                        <h3 class="font-weight-bold">Data Anggota DPD</h3>
                        <h5 class="font-weight-bold">Sumber nama pimpinan, kehadiran, dan pembicara rapat · {{ $total }} anggota{{ $tahun ? ' · keanggotaan alkel TS ' . $tahun : '' }}</h5>
                    </div>
                    @if ($admin)
                    <div>
                        <button type="button" id="imporDpd" class="btn btn-outline-success"><i class="mdi mdi-file-upload-outline"></i> Impor Excel</button>
                        <button type="button" id="tambahDpd" class="btn btn-info"><i class="mdi mdi-account-plus"></i> Input Data</button>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="/anggota-dpd" class="d-flex flex-wrap gap-2 mb-3">
                        <input type="search" name="cari" value="{{ $cari }}" class="form-control input-filter" placeholder="Cari nama, no anggota, atau provinsi…" style="flex: 1 1 260px;" aria-label="Cari anggota DPD">
                        <select name="alkel" class="form-select input-filter" style="flex: 0 1 220px;" aria-label="Alat kelengkapan" onchange="this.form.submit()">
                            <option value="">Semua alat kelengkapan</option>
                            @foreach ($alkel as $k)<option value="{{ $k->id }}" @selected($pilihAlkel?->id === $k->id)>{{ $k->nama }}{{ $k->singkatan ? ' (' . $k->singkatan . ')' : '' }}</option>@endforeach
                        </select>
                        @if (count($daftarTahun) > 1)
                        <select name="ts" class="form-select input-filter" style="flex: 0 1 150px;" aria-label="Tahun sidang" onchange="this.form.submit()">
                            @foreach ($daftarTahun as $t)<option value="{{ $t }}" @selected($t === $tahun)>TS {{ $t }}</option>@endforeach
                        </select>
                        @endif
                        <button type="submit" class="btn btn-outline-info btn-filter"><i class="mdi mdi-magnify"></i> Cari</button>
                        @if ($cari !== '' || $pilihAlkel)<a href="/anggota-dpd" class="btn btn-outline-primary btn-filter"><i class="mdi mdi-undo-variant"></i> Reset</a>@endif
                    </form>
                    @if ($pilihAlkel)
                    <p class="dpd-ringkas"><b>{{ $pilihAlkel->nama }}</b> · TS {{ $tahun }} · {{ $data->total() }} anggota</p>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-striped table-borderless">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>No Anggota</th>
                                    <th>Nama &amp; gelar</th>
                                    <th>Provinsi</th>
                                    <th>Alat kelengkapan @if ($tahun)<small class="dpd-ts">TS {{ $tahun }}</small>@endif</th>
                                    <th class="text-center">Status</th>
                                    @if ($admin)<th class="text-end">Aksi</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $a)
                                <tr class="baris-detail" data-detail="/view-anggota-dpd/{{ $a->id }}" data-judul="Data Anggota DPD" tabindex="0" title="Klik untuk melihat detail">
                                    <td>{{ $data->firstItem() + $loop->index }}</td>
                                    <td class="dpd-no">{{ $a->no_anggota ?: '–' }}</td>
                                    <td class="table-text dpd-nama"><strong>{!! nl2br(e(wordwrap($a->nama, 40, "\n"))) !!}</strong>@if ($a->keterangan)<small class="d-block text-muted">{{ $a->keterangan }}</small>@endif</td>
                                    <td>{{ $a->provinsi ?: '–' }}</td>
                                    <td>
                                        <div class="dpd-alkel">
                                            @forelse ($a->alkel->sortBy(fn ($k) => $k->urut) as $k)
                                            <span class="dpd-alkel-tag{{ $k->pivot->jabatan !== 'Anggota' ? ' jabat' : '' }}" title="{{ $k->nama }} · {{ $k->pivot->jabatan }}">{{ $k->label }}@if ($k->pivot->jabatan !== 'Anggota')<small>{{ $k->pivot->jabatan }}</small>@endif</span>
                                            @empty
                                            <span class="text-muted">–</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="text-center"><span class="rs-status {{ $a->aktif ? 'validasi' : 'belum' }}">{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    @if ($admin)
                                    <td style="display: flex; justify-content: flex-end;">
                                        <button type="button" class="btn btn-action btn-outline-info" onclick="ubahDpd({{ $a->id }})" title="Ubah" aria-label="Ubah {{ $a->nama }}"><i class="mdi mdi-pencil"></i></button>
                                        <button type="button" class="btn btn-action btn-outline-danger" onclick="hapusDpd({{ $a->id }})" title="Hapus" aria-label="Hapus {{ $a->nama }}"><i class="mdi mdi-delete-forever"></i></button>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr class="table-empty-row">
                                    <td colspan="7">
                                        <div class="table-empty">
                                            <i class="mdi mdi-account-search-outline"></i>
                                            <p>{{ $cari !== '' || $pilihAlkel ? 'Tidak ada anggota yang cocok.' : 'Belum ada data Anggota DPD. Tambahkan satu per satu atau impor dari Excel.' }}</p>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        {{ $data->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    function bukaModalDpd(url, judul) {
        axios.get(url).then(r => {
            $('.modal-title').html(judul);
            $('.modal-dialog').removeClass('modal-xl');
            $('.modal-body').html(r.data);
            $('#myModal').modal('show');
        });
    }
    $('#tambahDpd').on('click', () => bukaModalDpd('/create-anggota-dpd', 'Tambah Anggota DPD'));
    $('#imporDpd').on('click', () => bukaModalDpd('/impor-anggota-dpd', 'Impor Anggota & Alat Kelengkapan dari Excel'));
    function ubahDpd(id) { bukaModalDpd('/edit-anggota-dpd/' + id, 'Ubah Anggota DPD'); }
    function hapusDpd(id) {
        Swal.fire({ title: 'Hapus anggota ini?', text: 'Nama yang sudah tercatat di daftar pembicara tetap tersimpan sebagai teks.', icon: 'warning',
            showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', reverseButtons: true })
            .then(r => r.isConfirmed && axios.post('/delete-anggota-dpd/' + id)
                .then(() => location.reload())
                .catch(err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.response?.data?.message || 'Tidak dapat menghapus.' })));
    }
</script>
@endpush
