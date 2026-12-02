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
                                    <th>Aksi</th>
                                    <th>{!! $sortLink('tgl', 'Tanggal') !!}</th>
                                    <th>{!! $sortLink('jam', 'Jam') !!}</th>
                                    <th>{!! $sortLink('perekam_1', 'Perekam') !!}</th>
                                    <th>{!! $sortLink('rapat', 'Rapat') !!}</th>
                                    <th>{!! $sortLink('unit_kerja', 'Unit Kerja') !!}</th>
                                    <th class="center">{!! $sortLink('status', 'Status') !!}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($risalah as $item)
                                @php
                                // Pemetaan warna status yang ringkas
                                $btnStatusClass = [
                                'Risalah Validasi' => 'btn-outline-success',
                                'Risalah Sementara' => 'btn-outline-info',
                                'Transkripsi' => 'btn-outline-warning',
                                'Perekaman' => 'btn-outline-primary',
                                ][$item->status] ?? 'btn-outline-secondary';

                                // Format pesan WA
                                $tglFormatted = \Carbon\Carbon::parse($item->tgl)->locale('id')->isoFormat('dddd, DD MMM YYYY');
                                $perekamText = $item->perekam_1 . ($item->perekam_2 ? ', '.$item->perekam_2 : '');
                                $waMessage = "Teman-teman, menginformasikan kegiatan Perekaman *{$item->rapat}* pada:\n\n"
                                . "Hari/Tgl : {$tglFormatted}\n"
                                . "Perekam : {$perekamText}\n"
                                . "Pukul : {$item->jam} WIB s.d. Selesai.\n"
                                . "Tempat : Ruang Rapat {$item->tempat} {$item->nama_gedung}\n\n"
                                . "Agenda :\n" . strip_tags($item->agenda);
                                @endphp
                                <tr>
                                    {{-- Aksi Menu --}}
                                    <td class="text-center align-middle">
                                        <div class="d-flex justify-content-center align-items-center">
                                            <button type="button" class="btn btn-action btn-outline-primary mr-2"
                                                onclick="editRisalah({{ $item->id }})" title="Edit">
                                                <i class="mdi mdi-pencil-outline"></i>
                                            </button>

                                            <div class="dropdown" style="position: relative !important;">
                                                <button class="btn btn-action btn-outline-secondary" type="button" title="Menu aksi" aria-label="Menu aksi"
                                                    data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-haspopup="true" aria-expanded="false">
                                                    <i class="mdi mdi-dots-vertical"></i>
                                                </button>

                                                <div class="dropdown-menu dm-risalah shadow-sm">
                                                    <a class="dropdown-item" href="javascript:void(0)" onclick="viewRisalah({{ $item->id }})">
                                                        <i class="mdi mdi-eye-outline mr-2 text-secondary"></i> Detail &amp; Hasil Risalah
                                                    </a>

                                                    @if(auth()->user()?->role === 'admin')
                                                    <a class="dropdown-item" target="_blank" href="https://api.whatsapp.com/send?text={{ urlencode($waMessage) }}">
                                                        <i class="mdi mdi-share-variant-outline mr-2 text-success"></i> Bagikan
                                                    </a>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteRisalah({{ $item->id }})">
                                                        <i class="mdi mdi-delete-outline mr-2"></i> Hapus
                                                    </a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="table-text">
                                        {{ \Carbon\Carbon::parse($item->tgl)->locale('id')->isoFormat('dddd, DD MMM') }}
                                    </td>
                                    <td class="table-text">{{ $item->jam }}</td>
                                    <td class="table-text">
                                        {!! $item->perekam_2 ? e($item->perekam_1) . ',<br>' . e($item->perekam_2) : e($item->perekam_1) !!}
                                    </td>
                                    <td class="table-text">
                                        {{ $item->rapat }}
                                        @if ($item->lampirans_count)
                                        <span class="badge-lampiran" title="{{ $item->lampirans_count }} file hasil risalah">
                                            <i class="mdi mdi-paperclip"></i>{{ $item->lampirans_count }}
                                        </span>
                                        @endif
                                    </td>
                                    <td>{{ $item->unit_kerja }}</td>

                                    {{-- Dropdown Status Rapat --}}
                                    <td class="text-center align-middle">
                                        <div class="{{ $loop->remaining < 2 ? 'dropup' : 'dropdown' }}" style="position: relative !important;">
                                            <button type="button" class="btn {{ $btnStatusClass }} dropdown-toggle"
                                                data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">
                                                {{ $item->status }}
                                            </button>

                                            <div class="dropdown-menu shadow-sm">
                                                @foreach(['Belum Terlaksana', 'Perekaman', 'Transkripsi', 'Risalah Sementara'] as $st)
                                                <a class="dropdown-item" href="javascript:void(0)" onclick="changeStatus('{{ $st }}', '{{ $item->id }}')">{{ $st }}</a>
                                                @endforeach

                                                @if(auth()->user()?->role === 'admin')
                                                <a class="dropdown-item" href="javascript:void(0)" onclick="changeStatus('Risalah Validasi', '{{ $item->id }}')">Risalah Validasi</a>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr class="table-empty-row">
                                    <td colspan="7">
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
            openModal('/createRisalah', 'Tambahkan Risalah');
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

    function viewRisalah(id) {
        openModal('/viewRisalah/' + id, 'Data Risalah');
    }

    function editRisalah(id) {
        openModal('/editRisalah/' + id, 'Ubah Risalah');
    }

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
                        setTimeout(() => location.reload(), 1600);
                    })
                    .catch((err) => {
                        Swal.fire({
                            title: 'Error',
                            position: 'top-end',
                            icon: 'error',
                            text: err.response?.data?.message || 'Terjadi kesalahan sistem',
                            showConfirmButton: false,
                            timer: 1500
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
                axios.post('deleteRisalah/' + id)
                    .then(() => {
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