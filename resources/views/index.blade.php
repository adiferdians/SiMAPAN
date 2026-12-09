@extends('layout.master')
@section('content')
@section('Dashboard', 'active')
@section('title', 'Dashboard')

<div class="content-wrapper">
    <div class="row">
        @php
            $warnaTahap = ['Perekaman' => 'perekaman', 'Transkripsi' => 'transkripsi', 'Risalah Sementara' => 'sementara'];
            $jam = fn ($j) => str_replace(':', '.', substr((string) $j, 0, 5));
        @endphp
        <div class="col-md-12 grid-margin">
            <div class="row g-3 stat-row">
                {{-- 1. Pegawai cuti / dinas luar hari ini --}}
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card cuti" data-href="/anggota" role="link" tabindex="0" aria-label="Pegawai cuti dan dinas luar hari ini, buka daftar Anggota Risalah">
                        <div class="stat-head">
                            <span class="stat-ikon"><i class="mdi mdi-account-clock-outline"></i></span>
                            <p class="stat-judul">Cuti &amp; Dinas Luar Hari Ini</p>
                        </div>
                        <p class="stat-angka">{{ $cuti }} <small>orang</small></p>
                        @php $jmlDl = $cutiList->where('jenis', \App\Models\CutiAnggota::DINAS_LUAR)->count(); @endphp
                        <p class="stat-ket">{{ $cuti - $jmlDl }} cuti · {{ $jmlDl }} dinas luar · dari {{ $anggota }} pegawai aktif</p>
                        @if ($cuti > 0)
                        <button type="button" class="stat-lihat" aria-expanded="false"><i class="mdi mdi-eye-outline"></i> Lihat nama</button>
                        <div class="stat-pop" role="tooltip">
                            <strong>Tidak di kantor</strong>
                            <ul>
                                @foreach ($cutiList as $c)
                                <li><span>{{ $c->anggota?->nama }}</span><small><b class="stat-jenis {{ \App\Models\CutiAnggota::JENIS[$c->jenis]['kelas'] ?? 'cuti' }}">{{ $c->label }}</b> s.d. {{ $c->selesai->locale('id')->isoFormat('D MMM') }}</small></li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- 2. Rapat hari ini --}}
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card rapat" data-href="/risalah?dari={{ $hariIni }}&sampai={{ $hariIni }}" role="link" tabindex="0" aria-label="Rapat hari ini, buka daftar risalah hari ini">
                        <div class="stat-head">
                            <span class="stat-ikon"><i class="mdi mdi-calendar-today-outline"></i></span>
                            <p class="stat-judul">Rapat Hari Ini</p>
                        </div>
                        <p class="stat-angka">{{ $akanDatang }} <small>rapat</small></p>
                        <p class="stat-ket">
                            @if ($rapatBerikut)
                                Berikutnya {{ $jam($rapatBerikut->jam) }} · {{ $rapatBerikut->unit_kerja }}
                            @elseif ($rapatTerakhir)
                                Semua rapat hari ini sudah dimulai
                            @else
                                Tidak ada rapat terjadwal
                            @endif
                        </p>
                    </div>
                </div>

                {{-- 3. Risalah dalam proses + rincian per tahap --}}
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card proses" data-href="/risalah" role="link" tabindex="0" aria-label="Risalah dalam proses, buka daftar risalah">
                        <div class="stat-head">
                            <span class="stat-ikon"><i class="mdi mdi-progress-clock"></i></span>
                            <p class="stat-judul">Risalah Dalam Proses</p>
                        </div>
                        <p class="stat-angka">{{ $dalamProses }} <small>risalah</small></p>
                        <div class="stat-bar" aria-hidden="true">
                            @foreach ($rincianProses as $t)
                                @if ($t['jumlah'] > 0)
                                <span class="{{ $warnaTahap[$t['status']] }}" style="flex-grow: {{ $t['jumlah'] }}" title="{{ $t['status'] }}: {{ $t['jumlah'] }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <p class="stat-rinci">
                            @foreach ($rincianProses as $t)
                            <a href="/risalah?status={{ urlencode($t['status']) }}" class="{{ $warnaTahap[$t['status']] }}"><i></i>{{ $t['status'] === 'Risalah Sementara' ? 'Sementara' : $t['status'] }} {{ $t['jumlah'] }}</a>
                            @endforeach
                        </p>
                    </div>
                </div>

                {{-- 4. Risalah tervalidasi 30 hari terakhir --}}
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card validasi" data-href="/risalah?status={{ urlencode('Risalah Validasi') }}" role="link" tabindex="0" aria-label="Risalah tervalidasi, buka daftar risalah tervalidasi">
                        <div class="stat-head">
                            <span class="stat-ikon"><i class="mdi mdi-check-decagram-outline"></i></span>
                            <p class="stat-judul">Risalah Tervalidasi</p>
                        </div>
                        <p class="stat-angka">{{ $selesai }} <small>risalah</small></p>
                        <p class="stat-ket">dalam 30 hari terakhir</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
    // Kartu statistik: klik / Enter membuka data di baliknya (kecuali klik pada tautan / tombol di dalamnya)
    document.querySelectorAll('.stat-card[data-href]').forEach(function(k) {
        const buka = () => { window.location.href = k.dataset.href; };
        k.addEventListener('click', e => { if (!e.target.closest('a, button, .stat-pop')) buka(); });
        k.addEventListener('keydown', e => { if ((e.key === 'Enter' || e.key === ' ') && e.target === k) { e.preventDefault(); buka(); } });
    });
    // Daftar pegawai cuti: muncul saat hover (desktop) atau klik tombol di kartu (layar sentuh)
    document.querySelectorAll('.stat-lihat').forEach(function(b) {
        b.addEventListener('click', function(e) {
            e.stopPropagation();
            const k = b.closest('.stat-card'), buka = !k.classList.contains('pop-buka');
            k.classList.toggle('pop-buka', buka);
            b.setAttribute('aria-expanded', buka);
        });
    });
    document.addEventListener('click', e => {
        if (!e.target.closest('.stat-card.cuti')) document.querySelectorAll('.stat-card.pop-buka').forEach(k => k.classList.remove('pop-buka'));
    });
</script>
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.14/index.global.min.js'></script>
<script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.14/locales/id.global.min.js'></script>
<script>
    $(document).ready(function() {
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            // Bahasa Indonesia & tombol bergaya aplikasi
            locale: 'id',
            buttonText: { today: 'Hari ini' },
            headerToolbar: { left: 'title', center: '', right: 'today prev,next' },
            fixedWeekCount: false,
            dayMaxEvents: 3,
            // 1. Tampilkan waktu event
            displayEventTime: true,
            // 2. Format tampilan jam (contoh: 14:30 atau 02:30 PM)
            eventTimeFormat: { 
                hour: '2-digit',
                minute: '2-digit',
                meridiem: false, // Ubah ke 'short' atau true jika ingin format AM/PM
                hour12: false    // Gunakan format 24 jam
            },

            events: '{{ route("kalender.agenda") }}',
            selectable: true,
            height: 'auto', 
            handleWindowResize: true,

            dateClick: function(info) {
                const tgl = info.dateStr;
                axios.get(`/createRisalah?tgl_agenda=${tgl}`)
                    .then(function(response) {
                        $('.modal-title').html("Tambahkan Risalah");
                        $('.modal-body').html(response.data);
                        $('#myModal').modal('show');
                    })
                    .catch(function(error) {
                        console.error("Gagal memuat formulir risalah:", error);
                    });
            },
            eventClick: function(info) {
                info.jsEvent.preventDefault();
                // Buka daftar risalah pada tanggal itu dengan panel detailnya terbuka
                const tgl = (info.event.startStr || '').slice(0, 10);
                const q = new URLSearchParams({ buka: info.event.id });
                if (tgl) { q.set('dari', tgl); q.set('sampai', tgl); }
                if (window.startPageLoading) window.startPageLoading();
                window.location.href = '/risalah?' + q.toString();
            }
        });

        calendar.render();

        window.addEventListener('resize', function() {
            calendar.updateSize();
        });
    });
</script>
@endpush
@endsection