@extends('layout.master')

@section('title', 'Tabel Jadwal')
@section('Jadwal', 'active')

@section('content')
<div class="content-wrapper">
    <!-- Konten HTML Tabel & Tombol Filter -->
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title d-flex justify-content-between align-items-center">
                    <div class="judul">
                        <h3 class="font-weight-bold mb-0">Masa Sidang</h3>
                        <p class="text-muted mb-0 small">Filter jadwal berdasarkan masa sidang</p>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <div class="btn-group" role="group" aria-label="Filter Masa Sidang" id="groupFilterMasaSidang">
                            <button type="button" class="btn btn-outline-info btn-filter-ms" data-id="1">
                                <i class="mdi mdi-calendar-blank mr-1"></i> I
                            </button>
                            <button type="button" class="btn btn-outline-info btn-filter-ms" data-id="2">
                                <i class="mdi mdi-calendar-blank mr-1"></i> II
                            </button>
                            <button type="button" class="btn btn-outline-info btn-filter-ms" data-id="3">
                                <i class="mdi mdi-calendar-blank mr-1"></i> III
                            </button>
                            <button type="button" class="btn btn-outline-info btn-filter-ms" data-id="4">
                                <i class="mdi mdi-calendar-blank mr-1"></i> IV
                            </button>
                            <button type="button" class="btn btn-outline-info btn-filter-ms" data-id="5">
                                <i class="mdi mdi-calendar-blank mr-1"></i> V
                            </button>
                        </div>
                        <div class="dropdown" style="position: relative !important;">
                            <button type="button"
                                class="btn btn-outline-success dropdown-toggle"
                                id="btnDropdownTahun"
                                data-bs-toggle="dropdown"
                                data-bs-display="static"
                                aria-haspopup="true"
                                aria-expanded="false">
                                <i class="mdi mdi-filter-variant mr-1"></i> Pilih Tahun
                            </button>

                            <div class="dropdown-menu dropdown-menu-end"
                                id="dropdownMenuTahun"
                                aria-labelledby="btnDropdownTahun"
                                style="top: 100% !important; margin-top: 5px !important;">
                                <span class="dropdown-item text-muted">Memuat...</span>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-dark" onclick="viewMasaSidang()" title="Atur Rentang Tanggal" aria-label="Atur rentang tanggal masa sidang">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div id="excel-table" style="width: 100%; height: 70vh; overflow: hidden;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let hotInstance = null;

    function viewMasaSidang() {
        axios.get('/viewMasaSidang')
            .then(function(response) {
                const modal = $('#myModal');
                modal.find('.modal-dialog').removeClass('modal-xl');
                modal.find('.modal-title').html("Tentukan Tanggal Masa Sidang");
                modal.find('.modal-body').html(response.data);
                modal.modal('show');
            })
            .catch(function(error) {
                console.error('Gagal memuat modal masa sidang:', error);
            });
    }

    $('#myModal').on('hidden.bs.modal', function() {
        $(this).find('.modal-dialog').addClass('modal-xl');
    });

    // 1. Fungsi Mengambil Data Berdasarkan Tahun
    function loadJadwalByTahun(tahun) {
        axios.get(`/dataJadwal?tahun=${tahun}`)
            .then(res => {
                const data = Array.isArray(res.data) ? res.data : (res.data.data || []);
                hotInstance.loadData(data);
            })
            .catch(err => {
                console.error('Gagal memuat data jadwal tahun ' + tahun, err);
                hotInstance.loadData([]);
            });
    }

    // 2. Fungsi Mengisi Menu Dropdown Tahun Dinamis
    function initDropdownTahun() {
        axios.get('/getListTahun')
            .then(response => {
                const years = response.data;
                const container = $('#dropdownMenuTahun');
                container.empty();

                if (!years || years.length === 0) {
                    container.append('<span class="dropdown-item text-muted">Tidak ada data tahun</span>');
                    return;
                }

                years.forEach(tahun => {
                    container.append(`<a class="dropdown-item item-tahun" href="javascript:void(0)" data-tahun="${tahun}">${tahun}</a>`);
                });
            })
            .catch(err => {
                console.error('Gagal memuat list tahun:', err);
                $('#dropdownMenuTahun').html('<span class="dropdown-item text-danger">Gagal memuat data</span>');
            });
    }

    document.addEventListener("DOMContentLoaded", function() {
        const container = document.getElementById('excel-table');

        // Header berikon (gaya modern)
        const headerCols = [
            ['mdi-domain', 'Unit Kerja'],
            ['mdi-calendar-blank-outline', 'Tanggal'],
            ['mdi-clock-outline', 'Jam'],
            ['mdi-microphone-outline', 'Perekam'],
            ['mdi-map-marker-outline', 'Tempat'],
            ['mdi-file-document-edit-outline', 'Transkrip'],
            ['mdi-account-edit-outline', 'Editor'],
            ['mdi-text-box-outline', 'Agenda'],
            ['mdi-progress-check', 'Status'],
        ];

        const escapeHtml = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));

        const statusClass = {
            'Belum Terlaksana': 'ht-status-belum',
            'Perekaman': 'ht-status-perekaman',
            'Transkripsi': 'ht-status-transkripsi',
            'Risalah Sementara': 'ht-status-sementara',
            'Risalah Validasi': 'ht-status-validasi',
        };

        // Inisialisasi Handsontable
        hotInstance = new Handsontable(container, {
            data: [],
            rowHeaders: true,
            rowHeaderWidth: 52,
            colHeaders: (i) => headerCols[i] ? `<i class="mdi ${headerCols[i][0]}"></i>${headerCols[i][1]}` : '',
            columnHeaderHeight: 46,
            stretchH: 'all',
            readOnly: true,
            wordWrap: false,
            autoRowSize: false,
            rowHeights: 58,
            className: 'htMiddle',
            columns: [{
                    data: 'unit_kerja',
                    width: 170,
                    renderer: function(instance, td, row, col, prop, value, cellProperties) {
                        Handsontable.renderers.TextRenderer.apply(this, arguments);
                        if (value) {
                            td.innerHTML = `<span class="ht-unit"><span class="ht-unit-name">${escapeHtml(value)}</span></span>`;
                            td.title = value;
                        }
                        return td;
                    }
                },
                {
                    data: 'tgl',
                    width: 140,
                    className: 'htLeft htMiddle',
                    renderer: function(instance, td, row, col, prop, value, cellProperties) {
                        Handsontable.renderers.TextRenderer.apply(this, arguments);
                        if (value) {
                            try {
                                const dateObj = new Date(value);
                                if (!isNaN(dateObj)) {
                                    const opsiFormat = {
                                        weekday: 'long',
                                        day: '2-digit',
                                        month: 'short'
                                    };
                                    td.innerText = new Intl.DateTimeFormat('id-ID', opsiFormat).format(dateObj);
                                }
                            } catch (e) {
                                console.error("Gagal format tanggal: ", e);
                            }
                        }
                        return td;
                    }
                },
                {
                    data: 'jam',
                    className: 'htCenter htMiddle',
                    width: 80
                },
                {
                    data: 'perekam_1',
                    renderer: function(instance, td, row, col, prop, value, cellProperties) {
                        const p2 = instance.getSourceDataAtRow(row)?.perekam_2;
                        const teks = p2 ? `${value || '-'} & ${p2}` : value;
                        Handsontable.renderers.TextRenderer.apply(this, [instance, td, row, col, prop, teks, cellProperties]);
                        td.title = teks || '';
                        return td;
                    }
                },
                {
                    data: 'tempat'
                },
                {
                    data: 'transkrip'
                },
                {
                    data: 'editor'
                },
                {
                    data: 'agenda',
                    width: 220,
                    renderer: function(instance, td, row, col, prop, value, cellProperties) {
                        let cleanHTML = value ? String(value).replace(/<[^>]*>?/gm, '') : '';
                        Handsontable.renderers.TextRenderer.apply(this, [instance, td, row, col, prop, cleanHTML, cellProperties]);
                        td.classList.add('kolom-agenda');
                        td.title = cleanHTML;
                        return td;
                    }
                },
                {
                    data: 'status',
                    className: 'htCenter htMiddle',
                    width: 140,
                    renderer: function(instance, td, row, col, prop, value, cellProperties) {
                        Handsontable.renderers.TextRenderer.apply(this, arguments);
                        if (value) {
                            td.innerHTML = `<span class="ht-status ${statusClass[value] || 'ht-status-belum'}">${escapeHtml(value)}</span>`;
                        }
                        return td;
                    }
                }
            ],
            width: '100%',
            height: '100%',
            licenseKey: 'non-commercial-and-evaluation'
        });

        function loadJadwalByMasaSidang(sidangId) {
            axios.get(`/dataJadwal?masa_sidang_id=${sidangId}`)
                .then(res => {
                    const data = Array.isArray(res.data) ? res.data : (res.data.data || []);
                    hotInstance.loadData(data);
                })
                .catch(err => {
                    console.error('Gagal memuat data jadwal:', err);
                    hotInstance.loadData([]);
                });
        }

        function setActiveButton(sidangId) {
            $('.btn-filter-ms').each(function() {
                const btn = $(this);
                const id = btn.data('id');
                const icon = btn.find('i');

                if (id == sidangId) {
                    btn.removeClass('btn-outline-info').addClass('btn-info active');
                    icon.removeClass('mdi-calendar-blank').addClass('mdi-calendar-text');
                } else {
                    btn.removeClass('btn-info active').addClass('btn-outline-info');
                    icon.removeClass('mdi-calendar-text').addClass('mdi-calendar-blank');
                }
            });
        }

        // Ambil Data Masa Sidang Awal
        axios.get('/getMasaSidangList')
            .then(response => {
                const defaultId = response.data.default_active_id || 1;
                setActiveButton(defaultId);
                loadJadwalByMasaSidang(defaultId);
            })
            .catch(err => {
                console.error('Gagal mengambil daftar masa sidang:', err);
                setActiveButton(1);
                loadJadwalByMasaSidang(1);
            });

        // EKSEKUSI PENGAMBILAN DATA TAHUN DI SINI
        initDropdownTahun();

        // Handler Filter Masa Sidang
        $('.btn-filter-ms').on('click', function() {
            const selectedId = $(this).data('id');
            setActiveButton(selectedId);
            loadJadwalByMasaSidang(selectedId);
            $('#btnDropdownTahun').html(`<i class="mdi mdi-filter-variant mr-1"></i> Pilih Tahun`);
        });

        // Handler Klik Item Dropdown Tahun
        $(document).on('click', '.item-tahun', function(e) {
            e.preventDefault();
            const selectedYear = $(this).data('tahun');

            $('#btnDropdownTahun').html(`<i class="mdi mdi-filter-variant mr-1"></i> Tahun ${selectedYear}`);

            // Matikan tombol masa sidang yang sedang aktif
            $('.btn-filter-ms').removeClass('btn-info active').addClass('btn-outline-info');
            $('.btn-filter-ms i').removeClass('mdi-calendar-text').addClass('mdi-calendar-blank');

            loadJadwalByTahun(selectedYear);
        });
    });
</script>
@endpush