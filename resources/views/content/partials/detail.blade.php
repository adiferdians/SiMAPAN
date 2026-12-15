{{--
    Tampilan detail ringkas (modal) bergaya "Data Anggota".
    $ikon: ikon mdi di lingkaran kepala · $judul · $sub · $badges: [[teks, kelas, ikon]]
    $info: [[ikon, label, nilai, lebar?]] · $daftar (opsional): ['judul' => ..., 'isi' => [[teks, ket, sorot?]], 'kosong' => ...]
--}}
<div class="anggota-detail detail-ringkas">
    <div class="ad-head">
        <span class="ad-foto ad-ikon-besar"><i class="mdi {{ $ikon }}"></i></span>
        <div class="ad-identitas">
            <h4>{{ $judul }}</h4>
            <p>{{ $sub ?: '-' }}</p>
            @if (! empty($badges))
            <div class="ad-badges">
                @foreach ($badges as [$teks, $kelas, $ik])
                <span class="ad-badge {{ $kelas }}"><i class="mdi {{ $ik }}"></i>{{ $teks }}</span>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <div class="ad-grid">
        @foreach ($info as $baris)
        @php [$ik, $label, $nilai] = $baris; $lebar = $baris[3] ?? false; @endphp
        <div class="ad-item {{ $lebar ? 'ad-wide' : '' }}">
            <span class="ad-ikon"><i class="mdi {{ $ik }}"></i></span>
            <div>
                <small>{{ $label }}</small>
                <strong title="{{ $nilai }}">{{ ($nilai === null || $nilai === '') ? '-' : $nilai }}</strong>
            </div>
        </div>
        @endforeach
    </div>

    @if (! empty($daftar))
    <div class="dr-daftar">
        <h6>{{ $daftar['judul'] }}</h6>
        @if ($daftar['isi'])
        <ul>
            @foreach ($daftar['isi'] as $d)
            <li class="{{ ! empty($d[2]) ? 'sorot' : '' }}"><span>{{ $d[0] }}</span>@if (! empty($d[1]))<small>{{ $d[1] }}</small>@endif</li>
            @endforeach
        </ul>
        @else
        <p class="dr-kosong">{{ $daftar['kosong'] ?? 'Belum ada data.' }}</p>
        @endif
    </div>
    @endif
</div>
<div class="btn-modal">
    <button type="button" class="btn btn-secondary" id="cancle">Tutup</button>
</div>
<script>
    $('#cancle').click(() => $('#myModal').modal('hide'));
</script>
