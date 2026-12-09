@extends('layout.master')
@section('Pembicara', 'active')
@section('title', 'Dokumen Urutan Pembicara')
@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title">
                    <div class="judul">
                        <h3 class="font-weight-bold">Dokumen Urutan Pembicara</h3>
                        <h5 class="font-weight-bold">Buka lagi, lanjutkan, atau unduh daftar urut pembicara</h5>
                    </div>
                    <div><a href="/urutan-pembicara" class="btn btn-info"><i class="mdi mdi-file-plus-outline"></i> Dokumen baru</a></div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="/urutan-pembicara/dokumen" class="up-alat">
                        <div class="up-tgl">
                            <label class="visually-hidden" for="dkCari">Cari</label>
                            <input type="search" id="dkCari" name="cari" value="{{ $cari }}" class="form-control input-filter" placeholder="Cari nama rapat, tempat, acara…" style="width: 280px;">
                            <label class="visually-hidden" for="dkTgl">Tanggal</label>
                            <input type="date" id="dkTgl" name="tgl" value="{{ $tgl }}" class="form-control input-filter" onchange="this.form.submit()">
                            <button type="submit" class="btn up-btn-teks"><i class="mdi mdi-magnify"></i> Cari</button>
                            @if ($cari !== '' || $tgl || $hanyaSaya)<a href="/urutan-pembicara/dokumen" class="btn up-btn-teks">Reset</a>@endif
                        </div>
                        <label class="up-saya"><input type="checkbox" name="saya" value="1" @checked($hanyaSaya) onchange="this.form.submit()"> Hanya dokumen saya</label>
                    </form>

                    <div class="up-daftar mt-3" id="dkDaftar">
                        <div class="up-tertunda d-none" id="dkTertunda"></div>
                        @forelse ($dok as $d)
                        <article class="up-kartu">
                            <div class="up-waktu">{{ $d->tgl ? $d->tgl->locale('id')->isoFormat('D MMM') : '–' }}</div>
                            <div class="up-info">
                                <h5><a href="/urutan-pembicara/{{ $d->kunci }}">{{ $d->nama_rapat ?: 'Tanpa nama rapat' }}</a></h5>
                                <small>{{ $d->tgl ? $d->tgl->locale('id')->isoFormat('dddd, D MMMM YYYY') : 'Tanggal belum diisi' }}{{ $d->tempat ? ' · ' . $d->tempat : '' }}</small>
                                <small><i class="mdi mdi-account-edit-outline"></i> {{ $d->pembuat?->nama ?: '-' }} · diubah {{ $d->updated_at?->locale('id')->diffForHumans() }}{{ $d->risalah_id ? '' : ' · tanpa risalah' }}</small>
                            </div>
                            <span class="up-jumlah {{ $d->baris_count ? 'ada' : '' }}">{{ $d->baris_count }} pembicara</span>
                            <div class="up-aksi">
                                <a class="btn up-btn-teks" href="/urutan-pembicara/{{ $d->kunci }}/docx" download><i class="mdi mdi-file-word-outline"></i> DOCX</a>
                                <a class="btn up-btn-teks" href="/urutan-pembicara/{{ $d->kunci }}/pdf" target="_blank" rel="noopener"><i class="mdi mdi-file-pdf-box"></i> PDF</a>
                                <a class="btn up-btn-utama" href="/urutan-pembicara/{{ $d->kunci }}"><i class="mdi mdi-folder-open-outline"></i> Buka</a>
                            </div>
                        </article>
                        @empty
                        <div class="table-empty">
                            <i class="mdi mdi-file-document-outline"></i>
                            <p>Belum ada dokumen{{ $cari !== '' || $tgl ? ' yang cocok' : '' }}.</p>
                        </div>
                        @endforelse
                    </div>
                    {{ $dok->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    // Dokumen baru yang belum sempat terkirim (mis. offline) tetap bisa dibuka dari browser ini
    (function() {
        try {
            const t = Object.keys(JSON.parse(localStorage.getItem('up-tertunda') || '{}'));
            if (t.length) $('#dkTertunda').removeClass('d-none').html('<i class="mdi mdi-alert-circle-outline"></i> Ada perubahan yang belum terkirim di browser ini: '
                + t.map((k, i) => `<a href="/urutan-pembicara/${encodeURIComponent(k)}">dokumen ${i + 1}</a>`).join(', ') + '. Buka untuk mengirimnya.');
        } catch (e) {}
    })();
</script>
@endpush
