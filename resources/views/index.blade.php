@extends('layout.master')
@section('content')
@section('Dashboard', 'active')
@section('title', 'Dashboard')

<div class="content-wrapper">
    <div class="row">
        <div class="col-md-12 grid-margin transparent">
            <div class="row">
                <div class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-danger">
                        <div class="card-body">
                            <p class="mb-4">Jumlah Karyawan Cuti</p>
                            <p class="fs-30 mb-2">{{$cuti}} Orang</p>
                            <p>Dari Total {{$anggota}} Karyawan</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-dark-blue">
                        <div class="card-body">
                            <p class="mb-4">Rapat Hari Ini</p>
                            <p class="fs-30 mb-2">{{$akanDatang}} Risalah</p>
                            <p> </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-warning">
                        <div class="card-body">
                            <p class="mb-4">Risalah Dalam Proses</p>
                            <p class="fs-30 mb-2">{{$dalamProses}} Risalah</p>
                            <p>Yang Belum Terselesaikan</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-success">
                        <div class="card-body">
                            <p class="mb-4">Risalah Terselesaikan</p>
                            <p class="fs-30 mb-2">{{$selesai}} Risalah</p>
                            <p>Dalam 30 Hari Terakhir</p>
                        </div>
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
                var risalahId = info.event.id;

                axios.get('/viewRisalah/' + risalahId)
                    .then(function(response) {
                        $('.modal-title').html("Data Risalah");
                        $('.modal-body').html(response.data);
                        $('#myModal').modal('show');
                    })
                    .catch(function(error) {
                        console.error("Gagal memuat data risalah:", error);
                    });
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