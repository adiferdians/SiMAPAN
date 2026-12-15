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
                        @if (auth()->user()?->isAdmin())
                        <button type="button" class="btn btn-outline-dark" onclick="viewMasaSidang()" title="Atur Rentang Tanggal" aria-label="Atur rentang tanggal masa sidang">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="jadwal-toolbar">
                        <div class="jadwal-cari">
                            <i class="mdi mdi-magnify"></i>
                            <input type="search" id="cariJadwal" class="form-control" placeholder="Cari rapat, petugas, tempat, unit kerja…" aria-label="Cari jadwal">
                        </div>
                        <span class="jadwal-jumlah" id="jumlahJadwal">0 jadwal</span>
                    </div>
                    <div id="excel-table"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let tabel = null;
    const isiTabel = (data) => tabel && tabel.replaceData(Array.isArray(data) ? data : (data?.data || []));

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
                isiTabel(res.data);
            })
            .catch(err => {
                console.error('Gagal memuat data jadwal tahun ' + tahun, err);
                isiTabel([]);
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

        const escapeHtml = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
        // DOMParser tidak menjalankan script/onerror, beda dengan innerHTML pada elemen dokumen
        const teksPolos = (html) => {
            const d = new DOMParser().parseFromString(String(html ?? ''), 'text/html');
            return (d.body.textContent || '').replace(/\s+/g, ' ').trim();
        };
        const judul = (ikon, teks) => `<span class="tb-judul"><i class="mdi ${ikon}"></i>${teks}</span>`;
        const fmtTgl = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: '2-digit', month: 'short' });
        const statusClass = {
            'Belum Terlaksana': 'ht-status-belum',
            'Perekaman': 'ht-status-perekaman',
            'Transkripsi': 'ht-status-transkripsi',
            'Risalah Sementara': 'ht-status-sementara',
            'Risalah Validasi': 'ht-status-validasi',
        };
        const perekam = (r) => r.perekam_2 ? `${r.perekam_1 || '-'}, ${r.perekam_2}` : (r.perekam_1 || '');
        const sel = (cell, teks) => {
            cell.getElement().title = teks || '';
            return escapeHtml(teks);
        };

        // Tabel jadwal baca-saja (Tabulator, lisensi MIT)
        tabel = new Tabulator(container, {
            data: [],
            height: '70vh',
            layout: 'fitColumns',
            reactiveData: false,
            placeholder: '<div class="table-empty"><i class="mdi mdi-calendar-remove-outline"></i><p>Belum ada jadwal pada periode ini.</p></div>',
            rowHeight: 58,
            columnDefaults: { headerSortTristate: true, resizable: false, vertAlign: 'middle' },
            initialSort: [{ column: 'tgl', dir: 'asc' }],
            columns: [
                { title: '#', formatter: 'rownum', width: 52, hozAlign: 'center', headerHozAlign: 'center', headerSort: false, frozen: true, cssClass: 'tb-no' },
                { title: judul('mdi-domain', 'Unit Kerja'), field: 'unit_kerja', minWidth: 150, formatter: c => `<span class="ht-unit-name">${sel(c, c.getValue())}</span>`, cssClass: 'tb-unit' },
                { title: judul('mdi-calendar-blank-outline', 'Tanggal'), field: 'tgl', width: 140, sorter: (a, b, ra, rb) => ((a || '') + (ra.getData().jam || '')).localeCompare((b || '') + (rb.getData().jam || '')),
                    formatter: c => { const v = c.getValue(); const d = v ? new Date(v + 'T00:00:00') : null; return d && !isNaN(d) ? fmtTgl.format(d) : escapeHtml(v); } },
                { title: judul('mdi-clock-outline', 'Jam'), field: 'jam', width: 96, hozAlign: 'center', headerHozAlign: 'center' },
                { title: judul('mdi-microphone-outline', 'Perekam'), field: 'perekam_1', minWidth: 140, sorter: (a, b, ra, rb) => perekam(ra.getData()).localeCompare(perekam(rb.getData())), formatter: c => sel(c, perekam(c.getRow().getData())) },
                { title: judul('mdi-map-marker-outline', 'Tempat'), field: 'tempat', minWidth: 120, formatter: c => sel(c, c.getValue()) },
                { title: judul('mdi-file-document-edit-outline', 'Transkrip'), field: 'transkrip', minWidth: 120, formatter: c => sel(c, c.getValue()) },
                { title: judul('mdi-account-edit-outline', 'Editor'), field: 'editor', minWidth: 110, formatter: c => sel(c, c.getValue()) },
                { title: judul('mdi-text-box-outline', 'Agenda'), field: 'agenda', minWidth: 180, headerSort: false, formatter: c => sel(c, teksPolos(c.getValue())), cssClass: 'kolom-agenda' },
                { title: judul('mdi-progress-check', 'Status'), field: 'status', width: 150, hozAlign: 'center', headerHozAlign: 'center',
                    formatter: c => c.getValue() ? `<span class="ht-status ${statusClass[c.getValue()] || 'ht-status-belum'}">${escapeHtml(c.getValue())}</span>` : '' },
            ],
        });

        // Klik baris: detail singkat jadwal (data penting saja)
        const fmtPanjang = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        const ikonStatus = { 'Belum Terlaksana': 'off', 'Risalah Validasi': 'ok' };
        tabel.on('rowClick', (e, row) => {
            const r = row.getData();
            const d = r.tgl ? new Date(r.tgl + 'T00:00:00') : null;
            const waktu = [d && !isNaN(d) ? fmtPanjang.format(d) : (r.tgl || ''), r.jam ? String(r.jam).slice(0, 5) + ' WIB' : ''].filter(Boolean).join(' · ');
            let agenda = teksPolos(r.agenda);
            if (agenda.length > 260) agenda = agenda.slice(0, 257).trim() + '…';
            const item = (ikon, label, nilai, lebar) => `<div class="ad-item ${lebar ? 'ad-wide' : ''}"><span class="ad-ikon"><i class="mdi ${ikon}"></i></span>
                <div><small>${label}</small><strong title="${escapeHtml(nilai)}">${escapeHtml(nilai || '-')}</strong></div></div>`;
            const buka = `/risalah?buka=${encodeURIComponent(r.id)}${r.tgl ? `&dari=${r.tgl}&sampai=${r.tgl}` : ''}`;
            $('.modal-title').html('Detail Jadwal');
            $('.modal-dialog').removeClass('modal-xl');
            $('.modal-body').html(`<div class="anggota-detail detail-ringkas">
                <div class="ad-head">
                    <span class="ad-foto ad-ikon-besar"><i class="mdi mdi-calendar-clock"></i></span>
                    <div class="ad-identitas">
                        <h4>${escapeHtml([r.rapat, r.unit_kerja].filter(Boolean).join(' ') || 'Rapat')}</h4>
                        <p>${escapeHtml(waktu || '-')}</p>
                        <div class="ad-badges">${r.status ? `<span class="ad-badge ${ikonStatus[r.status] || 'role'}"><i class="mdi mdi-progress-check"></i>${escapeHtml(r.status)}</span>` : ''}</div>
                    </div>
                </div>
                <div class="ad-grid">
                    ${item('mdi-map-marker-outline', 'Tempat', r.tempat, true)}
                    ${item('mdi-microphone-outline', 'Perekam', perekam(r))}
                    ${item('mdi-file-document-edit-outline', 'Transkrip', r.transkrip)}
                    ${item('mdi-account-edit-outline', 'Editor', r.editor)}
                    ${item('mdi-text-box-outline', 'Agenda', agenda, true)}
                </div>
            </div>
            <div class="btn-modal">
                <button type="button" class="btn btn-secondary" id="cancle">Tutup</button>
                <a class="btn btn-info" href="${buka}"><i class="mdi mdi-open-in-app"></i> Buka di Risalah</a>
            </div>`);
            $('#cancle').on('click', () => $('#myModal').modal('hide'));
            $('#myModal').modal('show');
        });

        const tampilJumlah = (n) => {
            const total = tabel.getDataCount();
            $('#jumlahJadwal').text(n === total ? `${total} jadwal` : `${n} dari ${total} jadwal`);
        };
        tabel.on('dataFiltered', (filter, baris) => tampilJumlah(baris.length));
        tabel.on('dataProcessed', () => tampilJumlah(tabel.getDataCount('active')));

        // Pencarian cepat di semua kolom teks
        let tundaCari;
        $('#cariJadwal').on('input', function() {
            clearTimeout(tundaCari);
            const q = this.value.trim().toLowerCase();
            tundaCari = setTimeout(() => {
                if (!q) return tabel.clearFilter();
                tabel.setFilter(r => [r.unit_kerja, r.perekam_1, r.perekam_2, r.tempat, r.transkrip, r.editor, r.rapat, r.status, teksPolos(r.agenda)]
                    .some(v => String(v ?? '').toLowerCase().includes(q)));
            }, 150);
        });

        function loadJadwalByMasaSidang(sidangId) {
            axios.get(`/dataJadwal?masa_sidang_id=${sidangId}`)
                .then(res => {
                    isiTabel(res.data);
                })
                .catch(err => {
                    console.error('Gagal memuat data jadwal:', err);
                    isiTabel([]);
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