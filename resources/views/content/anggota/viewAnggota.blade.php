@php
    $foto = $anggota->foto_profil ? asset('storage/profile/' . $anggota->foto_profil) : asset('assets/images/faces/user.png');
    [$stTeks, $stKelas, $stKet] = $anggota->penandaStatus();
    $info = [
        ['mdi-card-account-details-outline', 'NIP', $anggota->nip],
        ['mdi-phone-outline', 'Telepon', $anggota->telepon],
        ['mdi-email-outline', 'Email', $anggota->email],
        ['mdi-gender-male-female', 'Jenis Kelamin', $anggota->jk],
        ['mdi-medal-outline', 'Pangkat / Golongan', $anggota->pangkat_golongan],
    ];
@endphp
<div class="anggota-detail">
    <div class="ad-head">
        <img class="ad-foto" src="{{ $foto }}" alt="Foto {{ $anggota->nama }}" onerror="this.src='{{ asset('assets/images/faces/user.png') }}'">
        <div class="ad-identitas">
            <h4>{{ $anggota->nama }}</h4>
            <p>{{ $anggota->jabatan ?: '-' }}</p>
            <div class="ad-badges">
                <span class="ad-badge {{ $stKelas }}" @if ($stKet) title="{{ $stKet }}" @endif><i class="mdi mdi-circle-medium"></i>{{ $stTeks }}@if (in_array($stKelas, ['cuti', 'dl'], true)) <small>{{ $stKet }}</small>@endif</span>
                <span class="ad-badge role"><i class="mdi {{ $anggota->role === 'admin' ? 'mdi-shield-account-outline' : 'mdi-account-outline' }}"></i>{{ ucfirst($anggota->role ?: '-') }}</span>
            </div>
        </div>
    </div>

    <div class="ad-grid">
        @foreach ($info as [$ikon, $label, $nilai])
        <div class="ad-item @if ($label === 'Email') ad-wide @endif">
            <span class="ad-ikon"><i class="mdi {{ $ikon }}"></i></span>
            <div>
                <small>{{ $label }}</small>
                <strong title="{{ $nilai }}">{{ $nilai ?: '-' }}</strong>
            </div>
        </div>
        @endforeach
    </div>
</div>
<div class="btn-modal">
    <button class="btn btn-secondary" id="cancle">Tutup</button>
</div>

<script>
    $('#cancle').click(function() {
        $('#myModal').modal('hide');
    });
</script>
