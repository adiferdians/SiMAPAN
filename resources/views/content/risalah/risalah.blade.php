@extends('layout.master')
@section('title', 'Risalah')
@section('Risalah', 'active')

@section('content')
<div class="content-wrapper">
    {{-- Header --}}
    <div class="row pb-2">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title">
                    <div class="judul">
                        <h3 class="font-weight-bold">Data Risalah</h3>
                        <h5 class="font-weight-bold">Kelola Data Risalah Setjen DPD RI</h5>
                    </div>
                    <div>
                        @if (Auth::user()->isAdmin())
                        <button type="button" id="imporRisalah" class="btn btn-outline-success">
                            <i class="mdi mdi-file-upload-outline"></i> Impor Excel
                        </button>
                        @endif
                        <button type="button" id="exportRisalah" class="btn btn-outline-success">
                            <i class="mdi mdi-file-excel"></i> Export Data
                        </button>
                        <button type="button" id="addRisalah" class="btn btn-info export">
                            <i class="mdi mdi-account-plus"></i> Input Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Form --}}
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body py-3 px-4">
                    <form method="GET" action="{{ route('risalah.index') }}" class="mb-0 d-flex flex-wrap gap-2 align-items-center">
                        <input type="text" name="search" value="{{ request('search') }}"
                            class="form-control input-filter" placeholder="Cari rapat atau perekam..." style="flex: 1 1 280px;">

                        <div class="dropdown" style="min-width: 200px; flex: 0 0 auto; position: relative !important;">
                            <input type="hidden" name="status" id="statusFilterInput" value="{{ request('status') }}">
                            <button class="btn btn-white text-left d-flex justify-content-between align-items-center w-100 filter filter-status"
                                type="button"
                                id="statusDropdown"
                                data-bs-toggle="dropdown"
                                data-bs-display="static"
                                aria-haspopup="true"
                                aria-expanded="false">
                                <span id="statusFilterText">
                                    {{ request('status') ?: 'Semua Status' }}
                                </span>
                                <i class="mdi mdi-chevron-down"></i>
                            </button>

                            <div class="dropdown-menu w-100 shadow-sm" aria-labelledby="statusDropdown" style="top: 100% !important;">
                                @php
                                $statuses = ['', 'Belum Terlaksana', 'Perekaman', 'Transkripsi', 'Risalah Sementara', 'Risalah Validasi'];
                                @endphp
                                @foreach($statuses as $st)
                                <a class="dropdown-item filter-option" href="javascript:void(0)" data-value="{{ $st }}">
                                    {{ $st ?: 'Semua Status' }}
                                </a>
                                @endforeach
                            </div>
                        </div>

                        @php
                        $filterLanjutAktif = request()->hasAny(['unit_kerja', 'masa_sidang_id', 'dari', 'sampai']) && (request('unit_kerja') || request('masa_sidang_id') || request('dari') || request('sampai'));
                        @endphp
                        <button type="button" class="btn btn-outline-secondary btn-filter {{ $filterLanjutAktif ? 'active' : '' }}"
                            data-bs-toggle="collapse" data-bs-target="#filterLanjutan" aria-expanded="{{ $filterLanjutAktif ? 'true' : 'false' }}" aria-controls="filterLanjutan">
                            <i class="mdi mdi-tune-variant"></i> Lanjutan
                        </button>
                        <button type="submit" class="btn btn-outline-info btn-filter">
                            <i class="mdi mdi-filter-outline"></i> Filter
                        </button>
                        <a href="{{ route('risalah.index') }}" class="btn btn-outline-primary btn-filter">
                            <i class="mdi mdi-undo-variant"></i> Reset
                        </a>

                        <input type="hidden" name="sort" value="{{ $sort }}">
                        <input type="hidden" name="dir" value="{{ $dir }}">

                        {{-- Filter lanjutan: unit kerja, masa sidang, rentang tanggal --}}
                        <div class="collapse w-100 {{ $filterLanjutAktif ? 'show' : '' }}" id="filterLanjutan">
                            <div class="filter-lanjutan">
                                <div>
                                    <label for="fUnit">Unit Kerja</label>
                                    <select name="unit_kerja" id="fUnit" class="form-select form-control input-filter">
                                        <option value="">Semua unit</option>
                                        @foreach ($unitList as $u)
                                        <option value="{{ $u }}" @selected(request('unit_kerja')===$u)>{{ $u }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="fMs">Masa Sidang</label>
                                    <select name="masa_sidang_id" id="fMs" class="form-select form-control input-filter">
                                        <option value="">Semua masa sidang</option>
                                        @foreach ($masaSidangList as $ms)
                                        <option value="{{ $ms->id }}" @selected((string) request('masa_sidang_id')===(string) $ms->id)>{{ $ms->label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="fDari">Dari tanggal</label>
                                    <input type="date" name="dari" id="fDari" value="{{ request('dari') }}" class="form-control input-filter">
                                </div>
                                <div>
                                    <label for="fSampai">Sampai tanggal</label>
                                    <input type="date" name="sampai" id="fSampai" value="{{ request('sampai') }}" class="form-control input-filter">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-borderless w-100" style="width: 100% !important;">
                            @php
                            $admin = (bool) auth()->user()?->isAdmin();
                            $kelasStatus = ['Belum Terlaksana' => 'belum', 'Perekaman' => 'rekam', 'Transkripsi' => 'transkrip', 'Risalah Sementara' => 'sementara', 'Risalah Validasi' => 'validasi'];
                            $sortLink = function ($kolom, $label) use ($sort, $dir) {
                            $aktif = $sort === $kolom;
                            $arah = $aktif && $dir === 'asc' ? 'desc' : 'asc';
                            $url = request()->fullUrlWithQuery(['sort' => $kolom, 'dir' => $arah, 'page' => null]);
                            $ikon = $aktif ? ($dir === 'asc' ? 'mdi-arrow-up' : 'mdi-arrow-down') : 'mdi-swap-vertical';
                            return '<a href="' . e($url) . '" class="th-sort' . ($aktif ? ' active' : '') . '" title="Urutkan berdasarkan ' . e($label) . '">'
                                . e($label) . ' <i class="mdi ' . $ikon . '"></i></a>';
                            };
                            @endphp
                            <thead>
                                <tr>
                                    <th class="rs-no">No</th>
                                    <th>{!! $sortLink('tgl', 'Tanggal') !!}</th>
                                    <th>{!! $sortLink('rapat', 'Rapat') !!}</th>
                                    <th class="rs-perekam">{!! $sortLink('perekam_1', 'Perekam') !!}</th>
                                    <th class="center">{!! $sortLink('status', 'Status') !!}</th>
                                    @if ($admin)<th class="rs-kol-aksi"><span class="visually-hidden">Aksi</span></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($risalah as $item)
                                @php
                                $waMessage = "Teman-teman, menginformasikan kegiatan Perekaman *{$item->rapat}* pada:\n\n"
                                . 'Hari/Tgl : ' . \Carbon\Carbon::parse($item->tgl)->locale('id')->isoFormat('dddd, DD MMM YYYY') . "\n"
                                . 'Perekam : ' . $item->perekam_1 . ($item->perekam_2 ? ', ' . $item->perekam_2 : '') . "\n"
                                . "Pukul : {$item->jam} WIB s.d. Selesai.\n"
                                . "Tempat : {$item->tempat}\n\n"
                                . "Agenda :\n" . strip_tags($item->agenda);
                                @endphp
                                {{-- Klik baris = buka panel detail; ⋮ = aksi cepat (admin) --}}
                                <tr class="rs-baris" data-id="{{ $item->id }}" tabindex="0" aria-label="Buka detail {{ $item->rapat }}, {{ $item->unit_kerja }}">
                                    {{-- nomor berlanjut antarhalaman (halaman 2 mulai dari 11, dst.) --}}
                                    <td class="rs-no" data-label="No">{{ $risalah->firstItem() + $loop->index }}</td>
                                    <td class="table-text rs-tgl" data-label="Tanggal">
                                        <strong>{{ \Carbon\Carbon::parse($item->tgl)->locale('id')->isoFormat('ddd, DD MMM') }}</strong>
                                        <small>{{ substr((string) $item->jam, 0, 5) }}</small>
                                    </td>
                                    <td class="table-text rs-rapat" data-label="Rapat">
                                        <strong>{{ $item->rapat }}</strong>
                                        @if ($item->lampirans_count)
                                        <span class="badge-lampiran" title="{{ $item->lampirans_count }} file hasil risalah"><i class="mdi mdi-paperclip"></i>{{ $item->lampirans_count }}</span>
                                        @endif
                                        <small>{{ $item->unit_kerja }}</small>
                                    </td>
                                    <td class="table-text rs-perekam" data-label="Perekam">
                                        {!! $item->perekam_2 ? e($item->perekam_1) . ',<br>' . e($item->perekam_2) : e($item->perekam_1) !!}
                                    </td>
                                    {{-- Status bisa langsung diubah dari tabel --}}
                                    <td class="text-center" data-label="Status">
                                        @php
                                        $btnStatusClass = [
                                        'Risalah Validasi' => 'btn-outline-success',
                                        'Risalah Sementara' => 'btn-outline-info',
                                        'Transkripsi' => 'btn-outline-warning',
                                        'Perekaman' => 'btn-outline-primary',
                                        ][$item->status] ?? 'btn-outline-secondary';
                                        @endphp
                                        <div class="{{ $loop->remaining < 2 ? 'dropup' : 'dropdown' }}" style="position: relative !important;">
                                            <button type="button" class="btn {{ $btnStatusClass }} dropdown-toggle rs-status-btn"
                                                data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Ubah status: {{ $item->status }}"
                                                @disabled(! $admin && $item->status === 'Risalah Validasi') @if (! $admin && $item->status === 'Risalah Validasi') title="Sudah divalidasi admin" @endif>
                                                {{ $item->status }}
                                            </button>
                                            <div class="dropdown-menu shadow-sm">
                                                @foreach(['Belum Terlaksana', 'Perekaman', 'Transkripsi', 'Risalah Sementara'] as $st)
                                                <a class="dropdown-item" href="javascript:void(0)" onclick="changeStatus('{{ $st }}', '{{ $item->id }}')">{{ $st }}</a>
                                                @endforeach
                                                @if ($admin)
                                                <a class="dropdown-item" href="javascript:void(0)" onclick="changeStatus('Risalah Validasi', '{{ $item->id }}')">Risalah Validasi</a>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    @if ($admin)
                                    <td class="rs-kol-aksi" data-label="">
                                        <div class="dropdown">
                                            <button class="btn rs-titik" type="button" title="Aksi cepat" aria-label="Aksi cepat {{ $item->rapat }}"
                                                data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">
                                                <i class="mdi mdi-dots-vertical"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end dm-risalah shadow-sm">
                                                <a class="dropdown-item" target="_blank" rel="noopener" href="https://api.whatsapp.com/send?text={{ urlencode($waMessage) }}">
                                                    <i class="mdi mdi-share-variant-outline mr-2 text-success"></i> Bagikan
                                                </a>
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteRisalah({{ $item->id }})">
                                                    <i class="mdi mdi-delete-outline mr-2"></i> Hapus
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr class="table-empty-row">
                                    <td colspan="{{ $admin ? 6 : 5 }}">
                                        <div class="table-empty">
                                            <i class="mdi mdi-file-search-outline"></i>
                                            <p>Tidak ada data risalah ditemukan.</p>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="mt-3">
                            {{ $risalah->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Panel samping detail risalah (isi dimuat dari /viewRisalah/{id}) --}}
<aside class="rd-panel" id="rdPanel" role="dialog" aria-modal="false" aria-label="Detail risalah" aria-hidden="true">
    <div class="rd-panel-isi" id="rdPanelIsi"></div>
</aside>
<div class="rd-panel-latar" id="rdLatar"></div>
@endsection

@push('scripts')
<script>
    $(function() {
        // Dropdown status filter
        $('.filter-option').click(function() {
            let value = $(this).data('value');
            let text = $(this).text();

            $('#statusFilterInput').val(value);
            $('#statusFilterText').text(text);
        });

        // Modal Action Handlers
        $('#addRisalah').click(function() {
            // form tambah memakai ID kolom yang sama dengan skrip global -> tutup panel dulu
            rdTutup().then(ok => ok && openModal('/createRisalah', 'Tambahkan Risalah'));
        });

        $('#exportRisalah').click(function() {
            openModal('/exportRisalah', 'Export Data Risalah');
        });

        $('#imporRisalah').click(function() {
            openModal('/imporRisalah', 'Impor Data Risalah dari Excel');
        });
    });

    // Helper modal loader
    function openModal(url, title) {
        axios.get(url)
            .then(function(res) {
                $('.modal-title').html(title);
                $('.modal-body').html(res.data);
                $('#myModal').modal('show');
            })
            .catch(function(err) {
                console.error(err);
            });
    }

    // ===== Panel detail risalah =====
    const rdPanel = document.getElementById('rdPanel');
    let rdId = null;
    const rdSetUrl = (id) => {
        const u = new URL(location.href);
        id ? u.searchParams.set('buka', id) : u.searchParams.delete('buka');
        history.replaceState(null, '', u);
    };
    const rdAdaUbah = () => $('#rdp .rdp-sec.ubah').length > 0;
    const rdKonfirmasiBuang = () => rdAdaUbah()
        ? Swal.fire({ icon: 'warning', title: 'Perubahan belum disimpan', text: 'Buang perubahan pada bagian yang sedang diubah?', showCancelButton: true, confirmButtonText: 'Buang', cancelButtonText: 'Kembali', reverseButtons: true }).then(r => r.isConfirmed)
        : Promise.resolve(true);
    // Posisi panel di bawah navbar
    const rdAturAtas = () => {
        const nav = document.querySelector('.navbar.fixed-top, nav.navbar');
        rdPanel.style.setProperty('--rd-atas', (nav ? Math.max(0, nav.getBoundingClientRect().bottom) : 0) + 'px');
    };

    // Ambil baris tabel terbaru dari halaman yang sama (filter/urutan tetap) lalu ganti barisnya
    function rdSegarkanBaris(id) {
        return axios.get(location.pathname + location.search.replace(/([?&])buka=\d+&?/, '$1').replace(/[?&]$/, ''))
            .then(({ data }) => {
                const baru = new DOMParser().parseFromString(data, 'text/html').querySelector(`tr.rs-baris[data-id="${id}"]`);
                const lama = document.querySelector(`tr.rs-baris[data-id="${id}"]`);
                if (baru && lama) { lama.replaceWith(baru); rdTandaiBaris(); }
            }).catch(() => {});
    }
    function rdTandaiBaris() {
        $('tr.rs-baris').removeClass('dipilih').attr('aria-current', null);
        if (rdId) $(`tr.rs-baris[data-id="${rdId}"]`).addClass('dipilih').attr('aria-current', 'true');
    }

    // Muat/ulang isi panel. segarkan=true: baris tabel ikut diperbarui (setelah menyimpan)
    function rdMuat(id, segarkan = false) {
        rdId = id;
        rdAturAtas();
        const sudahBuka = document.body.classList.contains('rd-buka');
        if (!sudahBuka) $('#rdPanelIsi').html('<div class="rd-panel-muat"><span class="sk sk-title"></span><span class="sk sk-input"></span><span class="sk sk-input"></span><span class="sk sk-input"></span></div>');
        document.body.classList.add('rd-buka');
        rdPanel.setAttribute('aria-hidden', 'false');
        rdSetUrl(id);
        rdTandaiBaris();
        const gulir = $('#rdp .rdp-isi').scrollTop();
        return axios.get('/viewRisalah/' + id).then(({ data }) => {
            $('#rdPanelIsi').html(data);
            if (sudahBuka && segarkan) $('#rdp .rdp-isi').scrollTop(gulir);
            if (!sudahBuka) $('#rdpTutup').trigger('focus');
            if (segarkan) rdSegarkanBaris(id);
        }).catch(() => {
            rdTutupLangsung();
            Swal.fire({ icon: 'error', title: 'Tidak dapat dibuka', text: 'Data risalah tidak ditemukan atau gagal dimuat.', position: 'top-end', showConfirmButton: false, timer: 2500 });
        });
    }
    function rdBuka(id) {
        if (String(id) === String(rdId) && document.body.classList.contains('rd-buka')) return;
        rdKonfirmasiBuang().then(ok => ok && rdMuat(id));
    }
    function rdTutupLangsung() {
        const id = rdId;
        rdId = null;
        document.body.classList.remove('rd-buka');
        rdPanel.setAttribute('aria-hidden', 'true');
        rdSetUrl(null);
        rdTandaiBaris();
        setTimeout(() => { if (!rdId) $('#rdPanelIsi').empty(); }, 250);
        if (id) $(`tr.rs-baris[data-id="${id}"]`).trigger('focus');
    }
    // resolve(true) bila panel tertutup (atau memang tidak terbuka)
    function rdTutup() {
        if (!document.body.classList.contains('rd-buka')) return Promise.resolve(true);
        return rdKonfirmasiBuang().then(ok => { if (ok) rdTutupLangsung(); return ok; });
    }

    // Klik / Enter pada baris -> buka panel (kecuali klik tombol ⋮, tautan, atau menu)
    $(document).on('click', 'tr.rs-baris', function(e) {
        if ($(e.target).closest('a, button, .dropdown-menu').length) return;
        rdBuka($(this).data('id'));
    });
    $(document).on('keydown', 'tr.rs-baris', function(e) {
        if ((e.key === 'Enter' || e.key === ' ') && e.target === this) { e.preventDefault(); rdBuka($(this).data('id')); }
    });
    $('#rdLatar').on('click', () => rdTutup());
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && document.body.classList.contains('rd-buka') && !$('.modal.show, .swal2-container, .dropdown-menu.show').length && !$(e.target).closest('.agf-multi').length) rdTutup();
    });
    window.rdMuat = rdMuat;
    window.rdTutup = rdTutup;
    window.addEventListener('resize', rdAturAtas);

    // Buka langsung dari tautan (?buka=ID), mis. dari kalender dashboard
    $(function() {
        const awal = new URL(location.href).searchParams.get('buka');
        if (/^\d+$/.test(awal || '')) rdMuat(awal);
    });

    function changeStatus(status, id) {
        Swal.fire({
            title: 'Ubah status Risalah?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ubah',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                axios.post('/risalah/changeStatus/' + id, {
                        status
                    })
                    .then(() => {
                        Swal.fire({
                            title: 'Success',
                            position: 'top-end',
                            icon: 'success',
                            text: 'Status Risalah Diubah!',
                            showConfirmButton: false,
                            timer: 1500
                        });
                        // perbarui baris (dan panel bila sedang membuka risalah ini) tanpa memuat ulang halaman
                        String(rdId) === String(id) ? rdMuat(id, true) : rdSegarkanBaris(id);
                    })
                    .catch((err) => {
                        Swal.fire({
                            title: 'Error',
                            position: 'top-end',
                            icon: 'error',
                            text: err.response?.data?.message || 'Terjadi kesalahan sistem',
                            showConfirmButton: false,
                            timer: 3500
                        });
                    });
            }
        });
    }

    function deleteRisalah(id) {
        Swal.fire({
            title: 'Apa anda yakin?',
            text: 'Data dipindahkan ke Data Terhapus dan masih dapat dipulihkan admin.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                axios.post('/deleteRisalah/' + id)
                    .then(() => {
                        if (String(rdId) === String(id)) rdTutupLangsung();
                        Swal.fire({
                            title: 'Success',
                            position: 'top-end',
                            icon: 'success',
                            text: 'Data berhasil dihapus!',
                            showConfirmButton: false,
                            width: '400px',
                            timer: 3000
                        });
                        setTimeout(() => location.reload(), 1600);
                    })
                    .catch((err) => {
                        Swal.fire({
                            title: 'Error',
                            position: 'top-end',
                            icon: 'error',
                            text: err.response?.data?.message || 'Gagal menghapus data',
                            showConfirmButton: false,
                            width: '400px',
                            timer: 3000
                        });
                    });
            }
        });
    }
</script>
@endpush