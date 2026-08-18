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
                        <div class="dropdown">
                            <button type="button" class="btn btn-outline-success dropdown-toggle" id="btnDropdownTahun" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="mdi mdi-filter-variant mr-1"></i> Pilih Tahun
                            </button>
                            <div class="dropdown-menu dropdown-menu-right" id="dropdownMenuTahun" aria-labelledby="btnDropdownTahun">
                                <!-- Opsi tahun akan di-render otomatis via JavaScript -->
                                <span class="dropdown-item text-muted">Memuat...</span>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-dark" onclick="viewMasaSidang()" title="Atur Rentang Tanggal">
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

    // Fungsi membuka modal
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

    document.addEventListener("DOMContentLoaded", function() {
        const container = document.getElementById('excel-table');

        // 1. Inisialisasi Handsontable
        hotInstance = new Handsontable(container, {
            data: [],
            rowHeaders: true,
            colHeaders: ['UNIT KERJA', 'TANGGAL', 'JAM', 'PEREKAM', 'TEMPAT', 'TRANSKRIP', 'EDITOR', 'AGENDA', 'STATUS'],
            stretchH: 'all',
            readOnly: true,
            wordWrap: false,
            autoRowSize: false,
            rowHeights: 35,
            className: 'htMiddle',
            columns: [{
                    data: 'unit_kerja'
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
                    data: 'perekam_1'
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
                    width: 250,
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
                    width: 120
                }
            ],
            width: '100%',
            height: '100%',
            licenseKey: 'non-commercial-and-evaluation'
        });

        // 2. Fungsi Load Data Jadwal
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

        // 3. Fungsi Ubah Tampilan Tombol Aktif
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

        // 4. Inisialisasi Deteksi Masa Sidang Paling Baru saat Load Halaman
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

        // 5. Handler Klik Tombol Filter
        $('.btn-filter-ms').on('click', function() {
            const selectedId = $(this).data('id');
            setActiveButton(selectedId);
            loadJadwalByMasaSidang(selectedId);
        });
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

                if (years.length === 0) {
                    container.append('<span class="dropdown-item text-muted">Tidak ada data tahun</span>');
                    return;
                }

                years.forEach(tahun => {
                    container.append(`<a class="dropdown-item item-tahun" href="javascript:void(0)" data-tahun="${tahun}">${tahun}</a>`);
                });
            })
            .catch(err => {
                console.error('Gagal memuat list tahun:', err);
                $('#dropdownMenuTahun').html('<span class="dropdown-item text-danger">Gagal memuat</span>');
            });
    }

    // 3. Event Handler saat Salah Satu Tahun Dipilih
    $(document).on('click', '.item-tahun', function(e) {
        e.preventDefault();
        const selectedYear = $(this).data('tahun');

        // Update label tombol dropdown
        $('#btnDropdownTahun').html(`<i class="mdi mdi-filter-variant mr-1"></i> Tahun ${selectedYear}`);

        // Nonaktifkan style aktif pada button group masa sidang
        $('.btn-filter-ms').removeClass('btn-info active').addClass('btn-outline-info');
        $('.btn-filter-ms i').removeClass('mdi-calendar-text').addClass('mdi-calendar-blank');

        // Load data jadwal setahun penuh
        loadJadwalByTahun(selectedYear);
    });

    // 4. Reset Label Dropdown saat Tombol Masa Sidang Diklik Kembali
    $('.btn-filter-ms').on('click', function() {
        $('#btnDropdownTahun').html(`<i class="mdi mdi-filter-variant mr-1"></i> Pilih Tahun`);
    });
</script>
@endpush