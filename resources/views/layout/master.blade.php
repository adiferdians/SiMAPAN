<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMAPAN - @yield('title')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Favicon -->
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.png') }}" />

    <!-- 3rd Party CSS -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    @if (request()->is('allData'))
    {{-- Tabel Jadwal memakai Tabulator (lisensi MIT, ~400 KB), hanya dimuat di halaman ini. --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tabulator-tables@6.7.1/dist/css/tabulator.min.css">
    @endif

    <!-- Template & Plugin CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendors/feather/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/ti-icons/css/themify-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ @filemtime(public_path('assets/css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style-custom.css') }}?v={{ @filemtime(public_path('assets/css/style-custom.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/swal-app.css') }}?v={{ @filemtime(public_path('assets/css/swal-app.css')) }}">
</head>

<body>
    @php
    $akun = Auth::user();
    $fotoProfil = $akun?->foto_profil
    ? asset('storage/profile/' . $akun->foto_profil)
    : asset('assets/images/faces/user.png');
    $fotoCadangan = asset('assets/images/faces/user.png');
    // NIP 18 digit -> "19960802 202506 1 004"
    $nipAkun = preg_replace('/\s+/', '', (string) $akun?->nip);
    $nipAkun = preg_match('/^\d{18}$/', $nipAkun)
    ? substr($nipAkun, 0, 8) . ' ' . substr($nipAkun, 8, 6) . ' ' . substr($nipAkun, 14, 1) . ' ' . substr($nipAkun, 15)
    : $akun?->nip;
    $roleAkun = $akun?->isAdmin() ? 'Admin' : 'Anggota';
    [$statusAkun, $kelasStatusAkun, $ketStatusAkun] = $akun ? $akun->penandaStatus() : ['Aktif', 'ok', null];
    @endphp
    <!-- Progress bar tipis untuk setiap request AJAX & perpindahan halaman -->
    <div id="ajax-progress" aria-hidden="true"></div>

    <!-- Overlay loading saat memuat halaman baru -->
    <div id="page-loader" role="status" aria-live="polite">
        <div class="page-loader-box">
            <div class="page-loader-spinner"></div>
            <span>Memuat halaman</span>
            <span class="page-loader-dots" aria-hidden="true"><i></i><i></i><i></i></span>
        </div>
    </div>

    <!-- Script Anti-FOUC (Mencegah kedipan sidebar saat pertama load) -->
    <script>
        if (localStorage.getItem('sidebar-collapsed') === 'true') {
            document.body.classList.add('sidebar-icon-only');
        }
    </script>

    <div class="container-scroller">
        <!-- Navbar -->
        <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
            <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
                <a class="navbar-brand brand-logo me-5" href="/dashboard">
                    <img src="{{ asset('assets/images/logo.png') }}" class="me-2" alt="logo" />
                </a>
                <a class="navbar-brand brand-logo-mini" href="/dashboard">
                    <img src="{{ asset('assets/images/logo-mini.png') }}" alt="logo">
                </a>
            </div>
            <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
                <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize" aria-label="Buka/tutup sidebar" title="Buka/tutup sidebar">
                    <span class="icon-menu"></span>
                </button>
                <ul class="navbar-nav navbar-nav-right ms-auto">
                    <li class="nav-item dropdown nav-notif">
                        <a class="nav-link count-indicator" href="#" data-bs-toggle="dropdown" id="notifDropdown" aria-label="Notifikasi" title="Notifikasi">
                            <i class="mdi mdi-bell-outline"></i>
                            <span class="notif-count d-none" id="notifCount">0</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end navbar-dropdown notif-menu" aria-labelledby="notifDropdown">
                            <div class="notif-head">
                                <strong>Notifikasi</strong>
                                <button type="button" class="btn btn-link p-0" id="notifBaca">Tandai dibaca</button>
                            </div>
                            <div class="notif-list" id="notifList">
                                <div class="notif-empty">Memuat…</div>
                            </div>
                        </div>
                    </li>
                    <li class="nav-item nav-profile dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" id="profileDropdown" aria-label="Menu akun">
                            <img src="{{ $fotoProfil }}" alt="profile" />
                        </a>
                        <div class="dropdown-menu dropdown-menu-end navbar-dropdown akun-menu" aria-labelledby="profileDropdown">
                            <div class="akun-head">
                                <img src="{{ $fotoProfil }}" alt="" onerror="this.src='{{ $fotoCadangan }}'">
                                <div>
                                    <strong title="{{ $akun?->nama }}">{{ $akun?->nama }}</strong>
                                    <small title="{{ $akun?->jabatan }}">{{ $akun?->jabatan ?: '-' }}</small>
                                    <span class="akun-role">{{ $roleAkun }}</span>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="/profil">
                                <i class="mdi mdi-account-circle-outline"></i> Profil
                            </a>
                            <a class="dropdown-item" href="#" id="cutiSaya">
                                <i class="mdi mdi-calendar-remove-outline"></i> Jadwal Cuti Saya
                            </a>
                            <a class="dropdown-item" href="#" id="dinasLuarSaya">
                                <i class="mdi mdi-briefcase-outline"></i> Jadwal Dinas Luar Saya
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item akun-keluar" href="#" id="logout">
                                <i class="mdi mdi-logout"></i> Keluar
                            </a>
                        </div>
                    </li>
                </ul>

                <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas" aria-label="Buka menu">
                    <span class="icon-menu"></span>
                </button>
            </div>
        </nav>

        <div class="container-fluid page-body-wrapper">
            <!-- Sidebar -->
            <nav class="sidebar sidebar-offcanvas" id="sidebar">
                <ul class="nav">

                    <!-- MULAI: Papan Informasi Akun Sidebar (klik = buka profil) -->
                    <li class="nav-item profile-panel-item">
                        <a class="sidebar-profile-panel" href="/profil" title="Buka profil">
                            <span class="sp-foto">
                                <img src="{{ $fotoProfil }}" alt="Foto {{ $akun?->nama }}" onerror="this.src='{{ $fotoCadangan }}'">
                                <i class="sp-dot {{ $kelasStatusAkun }}" title="{{ $statusAkun }}{{ $ketStatusAkun ? ' ' . $ketStatusAkun : '' }}"></i>
                            </span>
                            <span class="sp-info-wrap">
                                <span class="sp-info">
                                    <strong class="sp-nama">{{ $akun?->nama }}</strong>
                                    <span class="sp-jabatan">{{ $akun?->jabatan ?: '-' }}</span>
                                    <span class="sp-nip">{{ $nipAkun }}</span>
                                    <span class="sp-badges">
                                        <span class="sp-role">{{ $roleAkun }}</span>
                                        <span class="sp-status {{ $kelasStatusAkun }}"><i class="mdi mdi-circle-medium"></i>{{ $statusAkun }}</span>
                                    </span>
                                </span>
                            </span>
                        </a>
                    </li>
                    <!-- AKHIR: Papan Informasi Akun Sidebar -->

                    <li class="nav-item @yield('Dashboard')">
                        <a class="nav-link" href="/dashboard">
                            <i class="mdi mdi-view-dashboard-outline menu-icon"></i>
                            <span class="menu-title">Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Risalah')">
                        <a class="nav-link" href="/risalah">
                            <i class="mdi mdi-book-open-page-variant-outline menu-icon"></i>
                            <span class="menu-title">Risalah</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Pembicara')">
                        <a class="nav-link" href="/urutan-pembicara" title="Urutan Pembicara">
                            <i class="mdi mdi-account-voice menu-icon"></i>
                            <span class="menu-title">Urutan Pembicara</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Jadwal')">
                        <a class="nav-link" href="/allData">
                            <i class="mdi mdi-calendar-month-outline menu-icon"></i>
                            <span class="menu-title">Jadwal</span>
                        </a>
                    </li>

                    <!-- 1. DATA PENDUKUNG -->
                    <li class="nav-item @yield('Pendukung') menu-data-pendukung">
                        <a class="nav-link" data-bs-toggle="collapse" href="#form-elements" aria-expanded="false" aria-controls="form-elements">
                            <i class="mdi mdi-database-outline menu-icon"></i>
                            <span class="menu-title">Data Pendukung</span>
                            <i class="menu-arrow"></i>
                        </a>
                        <div class="collapse" id="form-elements">
                            <ul class="nav flex-column sub-menu">
                                <li class="nav-item @yield('Anggota')"><a class="nav-link" href="/anggota">Anggota Risalah</a></li>
                                <li class="nav-item @yield('AnggotaDpd')"><a class="nav-link" href="/anggota-dpd">Anggota DPD</a></li>
                                <li class="nav-item @yield('Unit')"><a class="nav-link" href="/unit-kerja">Unit Kerja</a></li>
                                <li class="nav-item @yield('Ruang')"><a class="nav-link" href="/ruang-rapat">Ruang Rapat</a></li>
                            </ul>
                        </div>
                    </li>
                    <!-- 2. MENU TERPISAH -->
                    <li class="nav-item @yield('Anggota') menu-standalone-sub">
                        <a class="nav-link" href="/anggota" title="Anggota Risalah">
                            <i class="mdi mdi-account-multiple-outline menu-icon"></i>
                            <span class="menu-title">Anggota Risalah</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('AnggotaDpd') menu-standalone-sub">
                        <a class="nav-link" href="/anggota-dpd" title="Anggota DPD">
                            <i class="mdi mdi-account-tie-outline menu-icon"></i>
                            <span class="menu-title">Anggota DPD</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Unit') menu-standalone-sub">
                        <a class="nav-link" href="/unit-kerja" title="Unit Kerja">
                            <i class="mdi mdi-office-building-outline menu-icon"></i>
                            <span class="menu-title">Unit Kerja</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Ruang') menu-standalone-sub">
                        <a class="nav-link" href="/ruang-rapat" title="Ruang Rapat">
                            <i class="mdi mdi-map-marker-outline menu-icon"></i>
                            <span class="menu-title">Ruang Rapat</span>
                        </a>
                    </li>
                    @if (auth()->user()?->role === 'admin')
                    <li class="nav-item @yield('Sampah')">
                        <a class="nav-link" href="/sampah" title="Data Terhapus">
                            <i class="mdi mdi-delete-outline menu-icon"></i>
                            <span class="menu-title">Data Terhapus</span>
                        </a>
                    </li>
                    @endif
                </ul>
                <span class="text-muted text-center text-sm-left d-block d-sm-inline-block footer">
                    © 2026 Risalah - Setjen DPD RI
                </span>
                {{-- Tautan aplikasi SATRIA (tab baru) --}}
                <a class="sb-satria" href="https://simleg.id:97/login" target="_blank" rel="noopener noreferrer" title="SATRIA · Sistem Audio Transkripsi Risalah (buka di tab baru)">
                    <span class="sb-satria-logo"><img src="{{ asset('assets/images/logo-satria.png') }}" alt="" width="40" height="40"></span>
                    <span class="sb-satria-teks"><b>SATRIA</b><small>Sistem Audio Transkripsi Risalah</small></span>
                    <i class="mdi mdi-open-in-new sb-satria-buka" aria-hidden="true"></i>
                    <span class="visually-hidden">(membuka tab baru)</span>
                </a>
            </nav>

            <!-- Modal -->
            <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title" id="exampleModalLongTitle">Modal title</h3>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body"></div>
                        <div class="modal-footer d-none"></div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="main-panel">
                @yield('content')
            </div>
        </div>
    </div>

    <!--
        Vendor bundle template sudah berisi jQuery 3.7.1 + Bootstrap 5.3.2 (+Popper).
        jQuery, Popper 1 & Bootstrap 4 dari CDN dihapus: sebelumnya dimuat dobel sehingga
        dropdown/modal/collapse terpasang dua kali (buka-tutup sendiri, animasi patah).
    -->
    <script src="{{ asset('assets/vendors/js/vendor.bundle.base.js') }}"></script>

    <!-- 3rd Party Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/swal-app.js') }}?v={{ @filemtime(public_path('assets/js/swal-app.js')) }}"></script>
    <script src="{{ asset('assets/js/pilih-petugas.js') }}?v={{ @filemtime(public_path('assets/js/pilih-petugas.js')) }}"></script>
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
    @if (request()->is('allData'))
    <script src="https://cdn.jsdelivr.net/npm/tabulator-tables@6.7.1/dist/js/tabulator.min.js"></script>
    @endif

    <!-- Template Scripts -->
    <script src="{{ asset('assets/js/off-canvas.js') }}?v={{ @filemtime(public_path('assets/js/off-canvas.js')) }}"></script>
    <script src="{{ asset('assets/js/template.js') }}?v={{ @filemtime(public_path('assets/js/template.js')) }}"></script>

    <!-- UI global: CSRF, progress bar AJAX, modal, transisi halaman -->
    <script>
        (function() {
            // CSRF untuk semua request axios
            const token = document.querySelector('meta[name="csrf-token"]');
            if (token) axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
            axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

            // Progress bar tipis di atas layar selama ada request berjalan
            const bar = document.getElementById('ajax-progress');
            let active = 0,
                hideTimer = null;
            const start = () => {
                active++;
                clearTimeout(hideTimer);
                bar.classList.remove('done');
                bar.classList.add('loading');
            };
            const stop = () => {
                active = Math.max(0, active - 1);
                if (active > 0) return;
                bar.classList.add('done');
                hideTimer = setTimeout(() => bar.classList.remove('loading', 'done'), 350);
            };
            axios.interceptors.request.use(cfg => {
                start();
                return cfg;
            }, err => {
                stop();
                return Promise.reject(err);
            });
            axios.interceptors.response.use(res => {
                stop();
                return res;
            }, err => {
                stop();
                return Promise.reject(err);
            });

            // Skeleton modal: modal langsung terbuka dengan kerangka konten selama isi
            // form/detail dimuat dari server, lalu diganti isi asli (dipasang oleh view).
            const MODAL_URL = /^\/?(createRisalah|editRisalah|exportRisalah|imporRisalah|createAnggota|editAnggota|viewAnggota|create-unit-kerja|edit-unit-kerja|create-ruang-rapat|edit-ruang-rapat|create-anggota-dpd|edit-anggota-dpd|impor-anggota-dpd|viewMasaSidang|view-anggota-dpd|view-unit-kerja|view-ruang-rapat|anggota\/\d+\/(cuti|dinas-luar))(\/|\?|$)/;
            const SMALL_URL = /^\/?(create-anggota-dpd|edit-anggota-dpd|impor-anggota-dpd|viewAnggota|anggota\/\d+\/(cuti|dinas-luar)|exportRisalah|create-unit-kerja|edit-unit-kerja|create-ruang-rapat|edit-ruang-rapat|viewMasaSidang|view-anggota-dpd|view-unit-kerja|view-ruang-rapat)(\/|\?|$)/;
            const skeletonHtml = (rows) => '<div class="modal-skeleton" aria-hidden="true">' +
                Array.from({
                    length: rows
                }, () => '<div class="sk-field"><span class="sk sk-label"></span><span class="sk sk-input"></span></div>').join('') +
                '</div>';
            axios.interceptors.request.use(cfg => {
                const url = (cfg.url || '').replace(location.origin, '');
                const modalEl = document.getElementById('myModal');
                if ((cfg.method || 'get').toLowerCase() === 'get' && MODAL_URL.test(url) && modalEl && !modalEl.classList.contains('show')) {
                    const small = SMALL_URL.test(url);
                    const $m = $(modalEl);
                    $m.find('.modal-dialog').toggleClass('modal-xl', !small);
                    $m.find('.modal-title').html('<span class="sk sk-title"></span>');
                    $m.find('.modal-footer').addClass('d-none').empty();
                    $m.find('.modal-body').html(skeletonHtml(small ? 2 : 6));
                    $m.modal('show');
                    cfg._modalSkeleton = true;
                }
                return cfg;
            });
            axios.interceptors.response.use(res => res, err => {
                if (err.config && err.config._modalSkeleton) {
                    $('#myModal').modal('hide');
                    if (window.Swal) Swal.fire({
                        icon: 'error',
                        title: 'Gagal memuat',
                        text: 'Data tidak dapat dimuat. Coba lagi.',
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500
                    });
                }
                return Promise.reject(err);
            });

            // Swal gaya aplikasi: public/assets/js/swal-app.js

            // Animasi loading saat pindah halaman / reload:
            // konten memudar, progress bar berjalan, dan overlay spinner muncul
            // (overlay baru tampil setelah 150 ms agar tidak berkedip pada halaman yang cepat).
            let leaveGuard = null;
            const startLeaving = () => {
                if (document.body.classList.contains('page-leaving')) return;
                document.body.classList.add('page-leaving');
                bar.classList.remove('done');
                bar.classList.add('loading', 'navigating');
                // Pengaman: bila ternyata tidak jadi pindah halaman (mis. unduhan), kembalikan tampilan
                clearTimeout(leaveGuard);
                leaveGuard = setTimeout(stopLeaving, 10000);
            };
            const stopLeaving = () => {
                clearTimeout(leaveGuard);
                document.body.classList.remove('page-leaving');
                bar.classList.remove('navigating');
                if (active === 0) bar.classList.remove('loading', 'done');
            };
            window.startPageLoading = startLeaving;

            // Klik link internal biasa (bukan tab baru, unduhan, anchor, atau javascript:)
            document.addEventListener('click', (e) => {
                const a = e.target.closest('a[href]');
                if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
                const href = a.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:') || a.target === '_blank' || a.hasAttribute('download') || a.dataset.bsToggle) return;
                const url = new URL(a.href, location.href);
                if (url.origin !== location.origin) return;
                if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
                startLeaving();
            });
            // Submit form GET biasa (mis. filter/pencarian)
            document.addEventListener('submit', (e) => {
                if (!e.defaultPrevented && (e.target.method || '').toLowerCase() === 'get') startLeaving();
            });
            // Reload / redirect dari script (location.reload(), window.location.href = ...)
            window.addEventListener('beforeunload', startLeaving);
            window.addEventListener('pageshow', stopLeaving);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) stopLeaving();
            });
        })();

        // Input tanggal: kalender kustom (flatpickr) bergaya aplikasi.
        // Kotak menampilkan "12 Des 2026"; nilai yang dikirim tetap YYYY-MM-DD
        // dari input asli (id, name, dan .val() tidak berubah).
        (function() {
            if (!window.flatpickr) return;
            if (flatpickr.l10ns && flatpickr.l10ns.id) flatpickr.localize(flatpickr.l10ns.id);

            const addFooter = (fp) => {
                const foot = document.createElement('div');
                foot.className = 'fp-footer';
                foot.innerHTML = '<button type="button" class="fp-btn fp-clear">Hapus</button>' +
                    '<button type="button" class="fp-btn fp-today">Hari ini</button>';
                foot.querySelector('.fp-clear').addEventListener('click', () => {
                    fp.clear();
                    fp.close();
                });
                foot.querySelector('.fp-today').addEventListener('click', () => {
                    fp.setDate(new Date(), true);
                    fp.close();
                });
                fp.calendarContainer.appendChild(foot);
            };

            const enhance = (inp) => {
                if (inp._flatpickr || !inp.parentNode) return;
                const sm = ['form-control-sm', 'input-filter'].filter(c => inp.classList.contains(c)).map(c => ' ' + c).join('');
                const maxW = inp.style.maxWidth;
                const fp = flatpickr(inp, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'j M Y',
                    altInputClass: 'form-control fp-alt-input' + sm,
                    allowInput: false,
                    disableMobile: true,
                    static: true,
                    monthSelectorType: 'static',
                    prevArrow: '<i class="mdi mdi-chevron-left"></i>',
                    nextArrow: '<i class="mdi mdi-chevron-right"></i>',
                    onReady: (_, __, inst) => addFooter(inst),
                    onChange: () => inp.dispatchEvent(new Event('change', {
                        bubbles: true
                    })),
                });
                fp.altInput.placeholder = inp.dataset.placeholder || 'cth. 12 Des 2026';
                if (inp.title) fp.altInput.title = inp.title;
                if (maxW && fp.calendarContainer.parentNode) fp.calendarContainer.parentNode.style.maxWidth = maxW;
            };

            // Saat nilai diisi lewat script ($('#start').val('2026-12-01')), kalender & teks ikut diperbarui
            const desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            Object.defineProperty(HTMLInputElement.prototype, 'value', {
                configurable: true,
                enumerable: desc.enumerable,
                get() {
                    return desc.get.call(this);
                },
                set(v) {
                    desc.set.call(this, v);
                    const fp = this._flatpickr;
                    const cur = fp && fp.selectedDates[0] ? fp.formatDate(fp.selectedDates[0], 'Y-m-d') : '';
                    if (fp && !fp._syncing && (v || '') !== cur) {
                        fp._syncing = true;
                        v ? fp.setDate(v, false, 'Y-m-d') : fp.clear(false);
                        fp._syncing = false;
                    }
                }
            });

            const scan = (root) => {
                if (root.matches && root.matches('input[type="date"]')) enhance(root);
                root.querySelectorAll && root.querySelectorAll('input[type="date"]').forEach(enhance);
            };
            const start = () => {
                scan(document);
                new MutationObserver(muts => muts.forEach(m => m.addedNodes.forEach(n => n.nodeType === 1 && scan(n))))
                    .observe(document.body, {
                        childList: true,
                        subtree: true
                    });
            };
            document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
        })();
        // Input jam: pemilih jam kustom bergaya aplikasi (pengganti picker bawaan browser).
        // Kotak menampilkan "09.30" dan bisa diketik (930, 9.30, 09:30); nilai yang dikirim
        // tetap HH:MM dari input asli (id, name, .val() dan event change tidak berubah).
        (function() {
            const pad = n => String(n).padStart(2, '0');
            const tampil = v => (v || '').slice(0, 5).replace(':', '.');
            const urai = (t) => {
                t = (t || '').trim().replace(/[.,;\s]/g, ':');
                if (!t) return '';
                let h, m;
                if (/^\d{1,2}:\d{1,2}(:\d{1,2})?$/.test(t))[h, m] = t.split(':').map(Number);
                else if (/^\d{1,4}$/.test(t)) {
                    if (t.length <= 2) {
                        h = +t;
                        m = 0;
                    } else {
                        h = +t.slice(0, t.length - 2);
                        m = +t.slice(-2);
                    }
                } else return null;
                if (h > 23 || m > 59) return null;
                return pad(h) + ':' + pad(m);
            };
            let aktif = null; // { inp, alt, pop }

            const tutup = () => {
                if (!aktif) return;
                aktif.pop.classList.remove('open');
                aktif.alt.classList.remove('active');
                const p = aktif.pop;
                setTimeout(() => {
                    if (!p.classList.contains('open')) p.hidden = true;
                }, 160);
                aktif = null;
            };
            const posisikan = () => {
                if (!aktif) return;
                const r = aktif.alt.getBoundingClientRect(),
                    p = aktif.pop;
                if (!r.width && !r.height) return tutup();
                const h = p.offsetHeight,
                    w = p.offsetWidth;
                const bawah = window.innerHeight - r.bottom;
                p.style.top = ((bawah < h + 12 && r.top > bawah) ? r.top - h - 6 : r.bottom + 6) + 'px';
                p.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
            };
            const tandai = (o) => {
                const v = (o.inp.value || '').slice(0, 5),
                    [h, m] = v ? v.split(':') : ['', ''];
                o.pop.querySelectorAll('.tp-opsi').forEach(b => {
                    const pilih = b.dataset.t === 'h' ? b.dataset.v === h : b.dataset.v === m;
                    b.classList.toggle('selected', pilih);
                });
                o.pop.querySelector('.tp-nilai').textContent = v ? tampil(v) : '--.--';
            };
            const gulir = (o) => {
                o.pop.querySelectorAll('.tp-kolom').forEach(k => {
                    const s = k.querySelector('.selected');
                    k.scrollTop = s ? s.offsetTop - k.clientHeight / 2 + s.offsetHeight / 2 : (k.dataset.t === 'h' ? k.querySelector('[data-v="08"]').offsetTop - 4 : 0);
                });
            };
            const setel = (o, v, ubah = true) => {
                if (o.inp.value === v) return tandai(o);
                o.inp.value = v; // setter di bawah memperbarui kotak tampilan
                tandai(o);
                if (ubah) o.inp.dispatchEvent(new Event('change', {
                    bubbles: true
                }));
            };
            const buka = (o) => {
                if (aktif === o) return;
                tutup();
                aktif = o;
                o.pop.hidden = false;
                tandai(o);
                posisikan();
                gulir(o);
                requestAnimationFrame(() => o.pop.classList.add('open'));
                o.alt.classList.add('active');
            };

            const enhance = (inp) => {
                if (inp._tp || !inp.parentNode) return;
                // langkah: pembulatan "Sekarang" mengikuti atribut step (tanpa step = menit persis); daftar menit per 5
                const langkah = Math.max(1, Math.round((+inp.getAttribute('step') || 60) / 60));
                const grid = Math.max(5, langkah);
                const alt = document.createElement('input');
                alt.type = 'text';
                alt.className = (inp.className + ' tp-alt-input').trim();
                alt.id = inp.id ? inp.id + '_tp' : '';
                alt.placeholder = inp.dataset.placeholder || '--.--';
                alt.autocomplete = 'off';
                alt.inputMode = 'numeric';
                alt.maxLength = 5;
                alt.disabled = inp.disabled;
                alt.readOnly = inp.readOnly;
                if (inp.title) alt.title = inp.title;
                alt.value = tampil(inp.value);
                inp.after(alt);
                inp.classList.add('tp-asli');
                inp.tabIndex = -1;
                if (inp.id) document.querySelectorAll('label[for="' + inp.id + '"]').forEach(l => l.htmlFor = alt.id);

                let jam = '',
                    menit = '';
                for (let h = 0; h < 24; h++) jam += `<button type="button" class="tp-opsi" data-t="h" data-v="${pad(h)}">${pad(h)}</button>`;
                for (let m = 0; m < 60; m += grid) menit += `<button type="button" class="tp-opsi" data-t="m" data-v="${pad(m)}">${pad(m)}</button>`;
                const pop = document.createElement('div');
                pop.className = 'tp-pop';
                pop.hidden = true;
                pop.innerHTML = `<div class="tp-kepala"><span class="tp-nilai">--.--</span><span class="tp-ket">WIB</span></div>
                    <div class="tp-label"><span>Jam</span><span>Menit</span></div>
                    <div class="tp-isi"><div class="tp-kolom" data-t="h">${jam}</div><div class="tp-kolom" data-t="m">${menit}</div></div>
                    <div class="fp-footer"><button type="button" class="fp-btn tp-hapus">Hapus</button><button type="button" class="fp-btn fp-today tp-kini">Sekarang</button></div>`;
                document.body.appendChild(pop);
                const o = {
                    inp,
                    alt,
                    pop
                };
                inp._tp = o;

                pop.addEventListener('mousedown', e => e.preventDefault()); // fokus tetap di kotak
                pop.addEventListener('click', (e) => {
                    const b = e.target.closest('button');
                    if (!b) return;
                    if (b.classList.contains('tp-hapus')) {
                        setel(o, '');
                        return tutup();
                    }
                    if (b.classList.contains('tp-kini')) {
                        const d = new Date();
                        let m = Math.round(d.getMinutes() / langkah) * langkah,
                            h = d.getHours();
                        if (m >= 60) {
                            m = 0;
                            h = (h + 1) % 24;
                        }
                        setel(o, pad(h) + ':' + pad(m));
                        return tutup();
                    }
                    const [h, m] = (inp.value || '').slice(0, 5).split(':');
                    if (b.dataset.t === 'h') setel(o, b.dataset.v + ':' + (m || '00'));
                    else {
                        setel(o, (h || '08') + ':' + b.dataset.v);
                        tutup();
                    }
                });

                const terapkanKetikan = () => {
                    const v = urai(alt.value);
                    if (v === null) {
                        alt.value = tampil(inp.value);
                        return;
                    }
                    setel(o, v);
                    alt.value = tampil(inp.value);
                };
                alt.addEventListener('focus', () => {
                    if (!alt.readOnly) buka(o);
                });
                alt.addEventListener('click', () => {
                    if (!alt.readOnly && !alt.disabled) buka(o);
                });
                alt.addEventListener('input', () => {
                    alt.value = alt.value.replace(/[^\d.:]/g, '');
                    const v = urai(alt.value);
                    if (v && aktif === o) { // pratinjau di popup tanpa mengubah nilai
                        const [h, m] = v.split(':');
                        pop.querySelectorAll('.tp-opsi').forEach(b => b.classList.toggle('selected', b.dataset.v === (b.dataset.t === 'h' ? h : m)));
                        pop.querySelector('.tp-nilai').textContent = tampil(v);
                    }
                });
                alt.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        terapkanKetikan();
                        tutup();
                    } else if (e.key === 'Escape') {
                        alt.value = tampil(inp.value);
                        tutup();
                    } else if (e.key === 'Tab') tutup();
                });
                alt.addEventListener('blur', () => {
                    terapkanKetikan();
                    tutup();
                });

                // disabled/readonly/required input asli ikut ke kotak tampilan
                new MutationObserver(() => {
                    alt.disabled = inp.disabled;
                    alt.readOnly = inp.readOnly;
                    if (alt.disabled && aktif === o) tutup();
                }).observe(inp, {
                    attributes: true,
                    attributeFilter: ['disabled', 'readonly']
                });
            };

            // Nilai diisi lewat script ($('#jam').val('09:30')) → kotak tampilan ikut diperbarui
            const desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            Object.defineProperty(HTMLInputElement.prototype, 'value', {
                configurable: true,
                enumerable: desc.enumerable,
                get() {
                    return desc.get.call(this);
                },
                set(v) {
                    desc.set.call(this, v);
                    const o = this._tp;
                    if (o) {
                        o.alt.value = tampil(desc.get.call(this));
                        if (aktif === o) tandai(o);
                    }
                }
            });

            document.addEventListener('mousedown', (e) => {
                if (aktif && !aktif.pop.contains(e.target) && e.target !== aktif.alt) tutup();
            }, true);
            window.addEventListener('resize', posisikan);
            document.addEventListener('scroll', (e) => {
                if (aktif && !aktif.pop.contains(e.target)) posisikan();
            }, true);

            const scan = (root) => {
                if (root.matches && root.matches('input[type="time"]')) enhance(root);
                root.querySelectorAll && root.querySelectorAll('input[type="time"]').forEach(enhance);
            };
            const start = () => {
                scan(document);
                new MutationObserver(muts => muts.forEach(m => {
                    m.addedNodes.forEach(n => n.nodeType === 1 && scan(n));
                    // input jam dibuang (modal/panel ditutup) → popup-nya ikut dibuang
                    m.removedNodes.forEach(n => {
                        if (n.nodeType !== 1) return;
                        const daftar = n.matches('input[type="time"]') ? [n] : [...n.querySelectorAll('input[type="time"]')];
                        daftar.forEach(i => {
                            if (i._tp && !i.isConnected) {
                                if (aktif === i._tp) tutup();
                                i._tp.pop.remove();
                            }
                        });
                    });
                })).observe(document.body, {
                    childList: true,
                    subtree: true
                });
            };
            document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
        })();

        $(function() {
            // Modal global: kembalikan ukuran default (modal-xl) setelah ditutup,
            // supaya modal berikutnya tidak mewarisi ukuran dari modal sebelumnya.
            $('#myModal').on('hidden.bs.modal', function() {
                $(this).find('.modal-dialog').addClass('modal-xl');
                $(this).find('.modal-footer').addClass('d-none').empty();
            });

            // Tombol aksi (Kirim/Batal/Tutup) dari isi modal dipindah ke footer modal
            // supaya tampil rapi di kanan bawah, di luar panel form. Event handler tetap
            // menempel karena elemennya dipindah, bukan disalin.
            const syncModalFooter = () => {
                const $m = $('#myModal');
                const $body = $m.find('.modal-body');
                const $footer = $m.find('.modal-footer');
                if ($body.find('.modal-skeleton').length) {
                    $footer.addClass('d-none').empty();
                    return;
                }
                let $actions = $body.find('.btn-modal, .button-end').last();
                if (!$actions.length) $actions = $body.find('#btnSimpanTanggal').parent();
                if (!$actions.length) {
                    if (!$footer.children().length) $footer.addClass('d-none');
                    return;
                }
                $footer.empty();
                const $row = $actions.parent('.row');
                if ($row.length && $row.children().length === 1) $actions = $row;
                $actions.appendTo($footer);
                $footer.removeClass('d-none');
            };
            $('#myModal').on('show.bs.modal', syncModalFooter);
            // Isi modal yang datang setelah skeleton tampil: pindahkan tombolnya ke footer
            new MutationObserver(syncModalFooter).observe(document.querySelector('#myModal .modal-body'), {
                childList: true
            });

            // Label kolom untuk tampilan kartu tabel di HP
            document.querySelectorAll('.content-wrapper table.table').forEach(table => {
                const heads = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
                table.querySelectorAll('tbody tr:not(.table-empty-row)').forEach(tr => {
                    [...tr.children].forEach((td, i) => {
                        if (!td.hasAttribute('data-label')) td.setAttribute('data-label', heads[i] || '');
                    });
                });
            });

            const body = $('body');
            const tooltipText = $('#toggleTooltipText');

            // Fungsi Update Teks Tooltip
            const updateTooltipText = () => {
                if (tooltipText.length) {
                    tooltipText.text(body.hasClass('sidebar-icon-only') ? 'Buka sidebar' : 'Tutup sidebar');
                }
            };

            // Inisialisasi awal
            updateTooltipText();

            // GUNAKAN KODE INI
            $('[data-toggle="minimize"]').on('click', function() {
                // Beri jeda 50ms agar template.js mengeksekusi toggle class-nya lebih dulu
                setTimeout(() => {
                    const isCollapsed = $('body').hasClass('sidebar-icon-only');
                    localStorage.setItem('sidebar-collapsed', isCollapsed);
                    updateTooltipText();
                }, 50);
                // Setelah animasi lebar selesai, beri tahu komponen yang mengukur
                // lebar (Tabulator, FullCalendar) agar menyesuaikan diri.
                setTimeout(() => window.dispatchEvent(new Event('resize')), 600);
            });

            // ===== Notifikasi (pengingat H-1) =====
            const escHtml = (t) => $('<div>').text(t ?? '').html();
            const muatNotif = () => axios.get('/notifikasi').then(({
                data
            }) => {
                const n = data.belum_dibaca || 0;
                $('#notifCount').text(n > 9 ? '9+' : n).toggleClass('d-none', n === 0);
                const $list = $('#notifList').empty();
                if (!data.data.length) return $list.html('<div class="notif-empty">Tidak ada notifikasi.</div>');
                data.data.forEach(it => $list.append(
                    `<a class="notif-item ${it.dibaca ? '' : 'unread'}" href="${escHtml(it.url || '#')}">
                        <i class="mdi mdi-calendar-clock"></i>
                        <span><strong>${escHtml(it.judul)}</strong><small>${escHtml(it.pesan)}</small><em>${escHtml(it.waktu)}</em></span>
                    </a>`));
            }).catch(() => $('#notifList').html('<div class="notif-empty">Gagal memuat.</div>'));
            muatNotif();
            $('#notifBaca').on('click', function(e) {
                e.stopPropagation();
                axios.post('/notifikasi/baca').then(muatNotif);
            });

            // ===== Simpan risalah + konfirmasi bentrok jadwal =====
            window.simpanRisalah = function(url, payload) {
                return axios.post(url, payload).catch(err => {
                    const d = err.response?.data;
                    if (err.response?.status !== 409 || !d?.bentrok) throw err;
                    const daftar = (d.details || []).map(t => `<li>${escHtml(t)}</li>`).join('');
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Potensi bentrok jadwal',
                        html: `<ul class="bentrok-list">${daftar}</ul><p class="mb-0">Tetap simpan jadwal ini?</p>`,
                        showCancelButton: true,
                        confirmButtonText: 'Tetap simpan',
                        cancelButtonText: 'Periksa lagi',
                        reverseButtons: true,
                    }).then(r => {
                        if (!r.isConfirmed) return Promise.reject({
                            dibatalkan: true
                        });
                        return axios.post(url, Object.assign({}, payload, {
                            abaikan_bentrok: 1
                        }));
                    });
                });
            };

            // ===== Tandai petugas yang cuti / dinas luar pada tanggal terpilih =====
            // scope: '#myModal' (form tambah/ubah) atau '#rdp' (panel detail risalah)
            const PETUGAS_SEL = '#perekam, #perekam_1, #perekam_2, #transkrip, #editor, #rd_perekam, #rd_transkrip, #rd_editor';
            const tandaiCuti = (tgl, scope = '#myModal') => {
                const $sel = $(scope).find(PETUGAS_SEL);
                if (!$sel.length) return;
                const reset = () => $sel.find('option').each(function() {
                    const asli = this.dataset.label;
                    if (asli !== undefined) {
                        this.textContent = asli;
                        delete this.dataset.label;
                    }
                    this.disabled = false;
                });
                if (!tgl) return reset();
                axios.get('/anggota/tidak-tersedia', {
                    params: {
                        tgl
                    }
                }).then(({
                    data
                }) => {
                    reset();
                    const jenis = data.jenis || {};
                    const cuti = new Set((data.id || []).map(String));
                    $sel.find('option').each(function() {
                        if (!cuti.has(this.value)) return;
                        this.dataset.label = this.textContent;
                        this.textContent += ` (${jenis[this.value] || 'cuti'})`;
                        if (!this.selected) this.disabled = true;
                    });
                }).catch(() => {});
            };
            window.tandaiCuti = tandaiCuti;
            $(document).on('change', '#myModal #tgl', function() {
                tandaiCuti(this.value);
            });
            $(document).on('change', '#rdp #rd_tgl', function() {
                tandaiCuti(this.value, '#rdp');
            });
            new MutationObserver(() => {
                const t = document.querySelector('#myModal #tgl');
                if (t && !t.dataset.cutiCek) {
                    t.dataset.cutiCek = '1';
                    tandaiCuti(t.value);
                }
            }).observe(document.querySelector('#myModal .modal-body'), {
                childList: true
            });

            // ===== Widget beban kerja pegawai =====
            (function() {
                const $w = $('#bkWidget'),
                    $list = $('#bkList');
                let dimuat = false,
                    msId = '';
                const inisial = n => String(n).split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase();
                const render = (data) => {
                    $('#bkSub').text(data.masa_sidang ? `${data.data.length} pegawai bertugas` : 'Semua masa sidang sudah tervalidasi');
                    const $menu = $('#bkMsMenu').empty();
                    (data.opsi || []).forEach(o => $menu.append(
                        `<li><button type="button" class="ms-select-item ${o.id === data.terpilih ? 'active' : ''}" role="option" data-value="${o.id}">
                            <span><strong>${escHtml(o.label)}</strong><small>${escHtml(o.rentang)}</small></span><i class="mdi mdi-check"></i></button></li>`));
                    $('#bkMsBtn').prop('disabled', !(data.opsi || []).length);
                    $('#bkMsText').text(data.masa_sidang || 'Tidak ada masa sidang aktif');
                    msId = data.terpilih || '';
                    if (!data.masa_sidang) {
                        return $list.html('<div class="bk-kosong"><i class="mdi mdi-check-decagram-outline"></i>Tidak ada masa sidang dengan risalah yang belum tervalidasi.</div>');
                    }
                    if (!data.data.length) return $list.html('<div class="bk-kosong"><i class="mdi mdi-account-off-outline"></i>Belum ada penugasan pada masa sidang ini.</div>');
                    const maks = data.maks || 1;
                    $list.html(data.data.map((p, i) => {
                        const seg = (n, k) => n ? `<span class="bk-${k}" style="width:${n / maks * 100}%" title="${k}: ${n}"></span>` : '';
                        const rinci = [
                            ['perekam', 'rekam'],
                            ['transkrip', 'transkrip'],
                            ['editor', 'edit']
                        ].filter(([k]) => p[k]).map(([k, t]) => `${p[k]} ${t}`).join(' · ');
                        // Durasi rapat yang ditranskrip (menit) -> "2 j 15 m"
                        const mnt = p.menit_transkrip || 0;
                        const durasi = mnt ? `<span class="bk-durasi" title="Total durasi rapat yang ditranskrip"><i class="mdi mdi-timer-outline"></i>${[Math.floor(mnt / 60) ? Math.floor(mnt / 60) + ' j' : '', mnt % 60 ? mnt % 60 + ' m' : ''].filter(Boolean).join(' ')}</span>` : '';
                        return `<div class="bk-item" style="animation-delay:${Math.min(i, 10) * 30}ms">
                            <span class="bk-avatar">${escHtml(inisial(p.nama))}</span>
                            <div class="bk-info">
                                <div class="bk-baris"><strong title="${escHtml(p.nama)}">${escHtml(p.nama)}</strong><span class="bk-total">${p.total}</span></div>
                                <div class="bk-bar">${seg(p.perekam, 'perekam')}${seg(p.transkrip, 'transkrip')}${seg(p.editor, 'editor')}</div>
                                <small>${rinci}${durasi}</small>
                            </div>
                        </div>`;
                    }).join(''));
                };
                const muat = (id) => {
                    $list.addClass('loading');
                    if (!dimuat) $list.html('<div class="bk-kosong"><span class="bk-spin"></span>Memuat data…</div>');
                    return axios.get('/dashboard/beban-kerja', {
                            params: id ? {
                                masa_sidang_id: id
                            } : {}
                        })
                        .then(({
                            data
                        }) => {
                            dimuat = true;
                            render(data);
                        })
                        .catch(() => $list.html('<div class="bk-kosong"><i class="mdi mdi-alert-circle-outline"></i>Gagal memuat data.</div>'))
                        .finally(() => $list.removeClass('loading'));
                };
                const buka = (on) => {
                    $w.toggleClass('open', on);
                    $('#bkFab').attr('aria-expanded', on);
                    $('#bkPanel').attr('aria-hidden', !on);
                    if (on && !dimuat) muat();
                    if (!on) window.bootstrap?.Dropdown?.getInstance(document.getElementById('bkMsBtn'))?.hide();
                };
                $('#bkFab').on('click', () => buka(!$w.hasClass('open')));
                $('#bkTutup').on('click', () => buka(false));
                $(document).on('keydown', e => {
                    if (e.key === 'Escape' && $w.hasClass('open') && !$('.modal.show').length) buka(false);
                });
                // Klik di luar panel Kinerja -> panel menutup (kecuali di modal / dialog yang sedang terbuka)
                document.addEventListener('pointerdown', function(e) {
                    if (!$w.hasClass('open')) return;
                    if (e.target.closest('#bkWidget, .modal, .swal2-container')) return;
                    buka(false);
                });
                $('#bkMsMenu').on('click', '.ms-select-item', function() {
                    const id = $(this).data('value');
                    if (String(id) !== String(msId)) muat(id);
                });
            })();

            // Jadwal cuti / dinas luar milik user yang login (dari menu akun)
            $('#cutiSaya, #dinasLuarSaya').on('click', function(e) {
                e.preventDefault();
                const dl = this.id === 'dinasLuarSaya';
                axios.get('/anggota/{{ $akun?->id }}/' + (dl ? 'dinas-luar' : 'cuti')).then(function(r) {
                    $('#myModal .modal-title').html(dl ? 'Jadwal Dinas Luar Saya' : 'Jadwal Cuti Saya');
                    $('#myModal .modal-body').html(r.data);
                    window.cutiBerubah = false;
                    // status cuti di sidebar / daftar anggota diperbarui bila ada perubahan
                    $('#myModal').one('hidden.bs.modal', () => window.cutiBerubah && location.reload());
                    $('#myModal').modal('show');
                });
            });

            // Handle Logout
            $('#logout').on('click', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Apa Anda yakin ingin keluar?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Keluar',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Sesi kedaluwarsa (419/401) tetap diarahkan ke halaman login
                        axios.post('/logout')
                            .finally(() => window.location.href = '/l051n');
                    }
                });
            });
        });
    </script>

    <!-- Widget Beban Kerja Pegawai (pojok kanan bawah) -->
    <div class="bk-widget" id="bkWidget">
        <section class="bk-panel" id="bkPanel" role="dialog" aria-modal="false" aria-labelledby="bkJudul" aria-hidden="true">
            <header class="bk-panel-head">
                <span class="bk-head-ikon"><i class="mdi mdi-account-group-outline"></i></span>
                <div class="bk-head-teks">
                    <h6 id="bkJudul">Kinerja Pegawai</h6>
                    <small id="bkSub">Memuat…</small>
                </div>
                <button type="button" class="bk-head-tutup" id="bkTutup" aria-label="Tutup"><i class="mdi mdi-minus"></i></button>
            </header>
            <div class="bk-toolbar">
                <div class="dropdown ms-select" id="bkMs">
                    <button type="button" class="ms-select-btn" id="bkMsBtn" data-bs-toggle="dropdown" data-bs-display="static" aria-haspopup="listbox" aria-expanded="false" aria-label="Pilih masa sidang" disabled>
                        <i class="mdi mdi-calendar-range"></i>
                        <span id="bkMsText">Masa sidang</span>
                        <i class="mdi mdi-chevron-down ms-select-caret"></i>
                    </button>
                    <ul class="dropdown-menu ms-select-menu" role="listbox" aria-labelledby="bkMsBtn" id="bkMsMenu"></ul>
                </div>
            </div>
            <div class="bk-body" id="bkList"></div>
            <footer class="bk-foot">
                <span><i class="bk-perekam"></i>Perekam</span>
                <span><i class="bk-transkrip"></i>Transkrip</span>
                <span><i class="bk-editor"></i>Editor</span>
            </footer>
        </section>
        <button type="button" class="bk-fab" id="bkFab" aria-controls="bkPanel" aria-expanded="false">
            <i class="mdi mdi-account-group-outline bk-fab-ikon"></i>
            <span class="bk-fab-teks">Kinerja</span>
            <i class="mdi mdi-close bk-fab-tutup"></i>
        </button>
    </div>

    <script>
        // Detail ringkas: klik baris tabel ber-data-detail (semua halaman Data Pendukung)
        function lihatDetail(url, judul) {
            axios.get(url).then(r => {
                $('#myModal .modal-title').html(judul);
                $('#myModal .modal-dialog').removeClass('modal-xl');
                $('#myModal .modal-body').html(r.data);
                $('#myModal').modal('show');
            }).catch(() => Swal.fire({ icon: 'error', title: 'Gagal', text: 'Detail tidak dapat dimuat.', timer: 2200, showConfirmButton: false }));
        }
        $(document).on('click keydown', 'tr.baris-detail', function (e) {
            if (e.type === 'keydown' && e.key !== 'Enter') return;
            if ($(e.target).closest('button, a, input, select, textarea, label, .btn, .dropdown-menu').length) return;
            if (e.type === 'click' && String(window.getSelection?.() || '').trim() !== '') return; // sedang menyeleksi teks
            lihatDetail(this.dataset.detail, this.dataset.judul || 'Detail');
        });
    </script>
    @stack('scripts')
    @if (session('peringatan_password'))
    {{-- Muncul sekali setelah login selama password masih sama dengan NIP --}}
    <script>
        window.addEventListener('load', function() {
            if (!window.Swal) return;
            Swal.fire({
                icon: 'warning',
                title: @json(\App\Notifications\PasswordMasihNip::JUDUL),
                text: @json(\App\Notifications\PasswordMasihNip::PESAN),
                showCancelButton: true,
                confirmButtonText: 'Ganti sekarang',
                cancelButtonText: 'Nanti',
            }).then(function(r) {
                if (r.isConfirmed) window.location.href = '/profil#keamanan';
            });
        });
    </script>
    @endif
</body>

</html>