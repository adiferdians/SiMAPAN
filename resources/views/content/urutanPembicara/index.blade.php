@extends('layout.master')
@section('Pembicara', 'active')
@section('title', 'Urutan Pembicara')
@section('content')
@php
    $q = fn (array $ubah) => '/urutan-pembicara?' . http_build_query(array_filter(array_merge(['tgl' => $tgl->toDateString(), 'saya' => $hanyaSaya ? 1 : null], $ubah), fn ($v) => $v !== null));
    $hariIni = $tgl->isToday();
@endphp
<div class="content-wrapper">
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title">
                    <div class="judul">
                        <h3 class="font-weight-bold">Urutan Pembicara</h3>
                        <h5 class="font-weight-bold">Catat giliran bicara tiap rapat, lalu unduh sebagai DOCX / PDF</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="/urutan-pembicara" class="up-alat">
                        <div class="up-tgl">
                            <a class="btn up-btn-ikon" href="{{ $q(['tgl' => $tgl->copy()->subDay()->toDateString()]) }}" aria-label="Hari sebelumnya"><i class="mdi mdi-chevron-left"></i></a>
                            <label class="visually-hidden" for="upTgl">Tanggal rapat</label>
                            <input type="date" id="upTgl" name="tgl" value="{{ $tgl->toDateString() }}" class="form-control input-filter" onchange="this.form.submit()">
                            <a class="btn up-btn-ikon" href="{{ $q(['tgl' => $tgl->copy()->addDay()->toDateString()]) }}" aria-label="Hari berikutnya"><i class="mdi mdi-chevron-right"></i></a>
                            @unless ($hariIni)<a class="btn up-btn-teks" href="{{ $q(['tgl' => now()->toDateString()]) }}">Hari ini</a>@endunless
                        </div>
                        <label class="up-saya">
                            <input type="checkbox" name="saya" value="1" @checked($hanyaSaya) onchange="this.form.submit()"> Hanya rapat yang saya rekam
                        </label>
                    </form>

                    <h4 class="up-hari">{{ $tgl->locale('id')->isoFormat('dddd, D MMMM YYYY') }} @if ($hariIni)<span>Hari ini</span>@endif</h4>

                    <div class="up-daftar">
                        @forelse ($rapat as $r)
                        @php
                            $jumlah = $r->urutanPembicara?->baris_count ?? 0;
                            $boleh = $r->bolehCatatPembicaraOleh($saya);
                            $perekam = $r->petugasPeran('perekam')->pluck('nama')->implode(', ');
                        @endphp
                        <article class="up-kartu">
                            <div class="up-waktu">{{ substr((string) $r->jam, 0, 5) }}</div>
                            <div class="up-info">
                                <h5><a href="/urutan-pembicara/{{ $r->id }}">{{ $r->rapat }}</a></h5>
                                <small>{{ $r->unit_kerja }} · {{ $r->tempat }}</small>
                                <small><i class="mdi mdi-microphone-outline"></i> {{ $perekam ?: 'Perekam belum ditentukan' }}</small>
                            </div>
                            <span class="up-jumlah {{ $jumlah ? 'ada' : '' }}">{{ $jumlah ? $jumlah . ' pembicara' : 'Belum dicatat' }}</span>
                            <div class="up-aksi">
                                @if ($jumlah)
                                <a class="btn up-btn-teks" href="/urutan-pembicara/{{ $r->id }}/docx" download title="Unduh DOCX"><i class="mdi mdi-file-word-outline"></i> DOCX</a>
                                <a class="btn up-btn-teks" href="/urutan-pembicara/{{ $r->id }}/pdf" target="_blank" rel="noopener" title="Unduh PDF"><i class="mdi mdi-file-pdf-box"></i> PDF</a>
                                @endif
                                <a class="btn up-btn-utama" href="/urutan-pembicara/{{ $r->id }}">
                                    @if ($boleh)<i class="mdi mdi-pencil-outline"></i> {{ $jumlah ? 'Lanjutkan' : 'Catat' }}@else<i class="mdi mdi-eye-outline"></i> Lihat @endif
                                </a>
                            </div>
                        </article>
                        @empty
                        <div class="table-empty">
                            <i class="mdi mdi-calendar-blank-outline"></i>
                            <p>{{ $hanyaSaya ? 'Tidak ada rapat yang Anda rekam pada tanggal ini.' : 'Tidak ada rapat pada tanggal ini.' }}</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
