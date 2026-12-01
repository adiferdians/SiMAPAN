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
    {{-- Handsontable (~1 MB) hanya dimuat di halaman Jadwal.
         Versi dikunci ke 18.1.3: mulai v19.0 key 'non-commercial-and-evaluation'
         ditolak dan grid diblokir layar "license key is invalid". --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/handsontable@18.1.3/dist/handsontable.full.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/handsontable@18.1.3/styles/ht-theme-main.min.css" />
    @endif

    <!-- Template & Plugin CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendors/feather/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/ti-icons/css/themify-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style-custom.css') }}?v={{ @filemtime(public_path('assets/css/style-custom.css')) }}">
</head>

<body>
    @php
        $fotoProfil = Auth::user()?->foto_profil
            ? asset('storage/profile/' . Auth::user()->foto_profil)
            : asset('assets/images/faces/user.png');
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
                            <div class="notif-list" id="notifList"><div class="notif-empty">Memuat…</div></div>
                        </div>
                    </li>
                    <li class="nav-item nav-profile dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" id="profileDropdown" aria-label="Menu akun">
                            <img src="{{ $fotoProfil }}" alt="profile" />
                        </a>
                        <div class="dropdown-menu dropdown-menu-end navbar-dropdown" aria-labelledby="profileDropdown">
                            <a class="dropdown-item" href="/profil">
                                <i class="ti-user text-primary"></i> Profil
                            </a>
                            <a class="dropdown-item" href="/ubahPassword">
                                <i class="ti-settings text-primary"></i> Ubah Password
                            </a>
                            <a class="dropdown-item" href="#" id="logout">
                                <i class="ti-power-off text-primary"></i> Logout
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

                    <!-- MULAI: Papan Informasi Akun Sidebar -->
                    <li class="nav-item w-100 px-3 py-3 mb-2 border-bottom profile-panel-item">
                        <div class="sidebar-profile-panel text-center w-100">
                            <!-- Foto Profil & Status -->
                            <div class="profile-avatar-wrapper mb-1 mx-auto">
                                <img src="{{ $fotoProfil }}" alt="Profile" class="profile-avatar rounded-circle">
                            </div>

                            <!-- Role & Identitas -->
                            <div class="profile-role mb-2 ">
                                <span class="badge badge-pill badge-custom-purple px-3 py-2 text-white">
                                    {{ session('nama') }}
                                </span>
                            </div>
                            <h5 class="profile-name font-weight-bold mb-1 text-dark" style="font-size: 0.8rem;">{{ session('jabatan') }}</h5>
                            <p class="profile-title text-muted small mb-0" style="line-height: 1.3;">{{ session('nip') }}</p>
                        </div>
                    </li>
                    <!-- AKHIR: Papan Informasi Akun Sidebar -->

                    <li class="nav-item @yield('Dashboard')">
                        <a class="nav-link" href="/dashboard">
                            <i class="icon-grid menu-icon"></i>
                            <span class="menu-title">Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Risalah')">
                        <a class="nav-link" href="/risalah">
                            <i class="ti-book menu-icon"></i>
                            <span class="menu-title">Risalah</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Jadwal')">
                        <a class="nav-link" href="/allData">
                            <i class="ti-notepad menu-icon"></i>
                            <span class="menu-title">Jadwal</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Anggota')">
                        <a class="nav-link" href="/anggota">
                            <i class="ti-user menu-icon"></i>
                            <span class="menu-title">Anggota</span>
                        </a>
                    </li>

                    <!-- 1. DATA PENDUKUNG -->
                    <li class="nav-item @yield('Pendukung') menu-data-pendukung">
                        <a class="nav-link" data-bs-toggle="collapse" href="#form-elements" aria-expanded="false" aria-controls="form-elements">
                            <i class="icon-columns menu-icon"></i>
                            <span class="menu-title">Data Pendukung</span>
                            <i class="menu-arrow"></i>
                        </a>
                        <div class="collapse" id="form-elements">
                            <ul class="nav flex-column sub-menu">
                                <li class="nav-item @yield('Unit')"><a class="nav-link" href="/unit-kerja">Unit Kerja</a></li>
                                <li class="nav-item @yield('Ruang')"><a class="nav-link" href="/ruang-rapat">Ruang Rapat</a></li>
                            </ul>
                        </div>
                    </li>
                    <!-- 2. MENU TERPISAH -->
                    <li class="nav-item @yield('Unit') menu-standalone-sub">
                        <a class="nav-link" href="/unit-kerja" title="Unit Kerja">
                            <i class="ti-layout-grid2 menu-icon"></i>
                            <span class="menu-title">Unit Kerja</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('Ruang') menu-standalone-sub">
                        <a class="nav-link" href="/ruang-rapat" title="Ruang Rapat">
                            <i class="ti-location-pin menu-icon"></i>
                            <span class="menu-title">Ruang Rapat</span>
                        </a>
                    </li>
                    @if (session('role') === 'admin')
                    <li class="nav-item @yield('Sampah')">
                        <a class="nav-link" href="/sampah" title="Data Terhapus">
                            <i class="ti-trash menu-icon"></i>
                            <span class="menu-title">Data Terhapus</span>
                        </a>
                    </li>
                    @endif
                </ul>
                <span class="text-muted text-center text-sm-left d-block d-sm-inline-block footer">
                    © 2026 Risalah - Setjen DPD RI
                </span>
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
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
    @if (request()->is('allData'))
    <script src="https://cdn.jsdelivr.net/npm/handsontable@18.1.3/dist/handsontable.full.min.js"></script>
    @endif

    <!-- Template Scripts -->
    <script src="{{ asset('assets/js/off-canvas.js') }}"></script>
    <script src="{{ asset('assets/js/template.js') }}"></script>

    <!-- UI global: CSRF, progress bar AJAX, modal, transisi halaman -->
    <script>
        (function() {
            // CSRF untuk semua request axios
            const token = document.querySelector('meta[name="csrf-token"]');
            if (token) axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
            axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

            // Progress bar tipis di atas layar selama ada request berjalan
            const bar = document.getElementById('ajax-progress');
            let active = 0, hideTimer = null;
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
            axios.interceptors.request.use(cfg => { start(); return cfg; }, err => { stop(); return Promise.reject(err); });
            axios.interceptors.response.use(res => { stop(); return res; }, err => { stop(); return Promise.reject(err); });

            // Skeleton modal: modal langsung terbuka dengan kerangka konten selama isi
            // form/detail dimuat dari server, lalu diganti isi asli (dipasang oleh view).
            const MODAL_URL = /^\/?(createRisalah|editRisalah|viewRisalah|exportRisalah|createAnggota|editAnggota|viewAnggota|create-unit-kerja|edit-unit-kerja|create-ruang-rapat|edit-ruang-rapat|viewMasaSidang|anggota\/\d+\/cuti)(\/|\?|$)/;
            const SMALL_URL = /^\/?(viewAnggota|anggota\/\d+\/cuti|exportRisalah|create-unit-kerja|edit-unit-kerja|create-ruang-rapat|edit-ruang-rapat|viewMasaSidang)(\/|\?|$)/;
            const skeletonHtml = (rows) => '<div class="modal-skeleton" aria-hidden="true">' +
                Array.from({ length: rows }, () => '<div class="sk-field"><span class="sk sk-label"></span><span class="sk sk-input"></span></div>').join('') +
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
                    if (window.Swal) Swal.fire({ icon: 'error', title: 'Gagal memuat', text: 'Data tidak dapat dimuat. Coba lagi.', position: 'top-end', showConfirmButton: false, timer: 2500 });
                }
                return Promise.reject(err);
            });

            // Swal: gaya aplikasi.
            // - Notifikasi singkat (tanpa tombol + timer / pojok) -> toast di kanan atas.
            // - Dialog konfirmasi -> kartu membulat dengan tombol gaya aplikasi.
            if (window.Swal) {
                const SwalApp = Swal.mixin({
                    showClass: { popup: 'swal-smooth-in', backdrop: 'swal2-backdrop-show', icon: 'swal2-icon-show' },
                    hideClass: { popup: 'swal-smooth-out', backdrop: 'swal2-backdrop-hide', icon: 'swal2-icon-hide' },
                    buttonsStyling: false,
                    customClass: {
                        popup: 'app-swal', title: 'app-swal-title', htmlContainer: 'app-swal-text', actions: 'app-swal-actions',
                        confirmButton: 'btn app-swal-confirm', cancelButton: 'btn app-swal-cancel', denyButton: 'btn app-swal-cancel',
                    },
                });
                const JUDUL = { 'success...': 'Berhasil', 'success': 'Berhasil', 'berhasil...': 'Berhasil', 'berhasil!': 'Berhasil', 'error': 'Gagal', 'error...': 'Gagal', 'oops...': 'Gagal' };
                const asliFire = SwalApp.fire.bind(SwalApp);
                SwalApp.fire = function(...args) {
                    let o = args[0];
                    if (typeof o !== 'object' || o === null) o = { title: args[0], text: args[1], icon: args[2] };
                    o = Object.assign({}, o);
                    if (typeof o.title === 'string') o.title = JUDUL[o.title.trim().toLowerCase()] || o.title;
                    if (Array.isArray(o.text)) o.text = o.text.join(' ');

                    const tanpaTombol = o.showConfirmButton === false && !o.showCancelButton;
                    const diPojok = o.position && o.position !== 'center';
                    if (o.toast || (tanpaTombol && (diPojok || o.timer))) {
                        delete o.width;
                        return asliFire(Object.assign(o, {
                            toast: true, position: 'top-end', showConfirmButton: false,
                            timer: o.timer || 2600, timerProgressBar: true,
                            showClass: { popup: 'app-toast-in' }, hideClass: { popup: 'app-toast-out' },
                            customClass: { popup: 'app-toast', title: 'app-toast-title', htmlContainer: 'app-toast-text', timerProgressBar: 'app-toast-bar' },
                            didOpen: (el) => {
                                el.addEventListener('mouseenter', Swal.stopTimer);
                                el.addEventListener('mouseleave', Swal.resumeTimer);
                            },
                        }));
                    }

                    // Dialog: tombol hapus / keluar berwarna merah
                    const teksOk = String(o.confirmButtonText || '').toLowerCase();
                    const bahaya = o.icon === 'warning' && /hapus|keluar|ya, hapus|delete/.test(teksOk);
                    o.customClass = Object.assign({
                        popup: 'app-swal', title: 'app-swal-title', htmlContainer: 'app-swal-text', actions: 'app-swal-actions',
                        confirmButton: 'btn app-swal-confirm' + (bahaya ? ' danger' : ''), cancelButton: 'btn app-swal-cancel', denyButton: 'btn app-swal-cancel',
                    }, o.customClass || {});
                    if (o.showCancelButton && o.reverseButtons === undefined) o.reverseButtons = true;
                    if (o.showCancelButton && !o.cancelButtonText) o.cancelButtonText = 'Batal';
                    if (!o.confirmButtonText) o.confirmButtonText = o.showCancelButton ? 'Ya, lanjutkan' : 'OK';
                    return asliFire(o);
                };
                window.Swal = SwalApp;
            }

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
                foot.querySelector('.fp-clear').addEventListener('click', () => { fp.clear(); fp.close(); });
                foot.querySelector('.fp-today').addEventListener('click', () => { fp.setDate(new Date(), true); fp.close(); });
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
                    onChange: () => inp.dispatchEvent(new Event('change', { bubbles: true })),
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
                get() { return desc.get.call(this); },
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
                    .observe(document.body, { childList: true, subtree: true });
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
                if ($body.find('.modal-skeleton').length) { $footer.addClass('d-none').empty(); return; }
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
            new MutationObserver(syncModalFooter).observe(document.querySelector('#myModal .modal-body'), { childList: true });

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
                // lebar (Handsontable, FullCalendar) agar menyesuaikan diri.
                setTimeout(() => window.dispatchEvent(new Event('resize')), 600);
            });

            // ===== Notifikasi (pengingat H-1) =====
            const escHtml = (t) => $('<div>').text(t ?? '').html();
            const muatNotif = () => axios.get('/notifikasi').then(({ data }) => {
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
                        if (!r.isConfirmed) return Promise.reject({ dibatalkan: true });
                        return axios.post(url, Object.assign({}, payload, { abaikan_bentrok: 1 }));
                    });
                });
            };

            // ===== Tandai petugas yang cuti pada tanggal terpilih =====
            const PETUGAS_SEL = '#perekam_1, #perekam_2, #transkrip, #editor';
            const tandaiCuti = (tgl) => {
                const $sel = $('#myModal').find(PETUGAS_SEL);
                if (!$sel.length) return;
                const reset = () => $sel.find('option').each(function() {
                    const asli = this.dataset.label;
                    if (asli !== undefined) { this.textContent = asli; delete this.dataset.label; }
                    this.disabled = false;
                });
                if (!tgl) return reset();
                axios.get('/anggota/tidak-tersedia', { params: { tgl } }).then(({ data }) => {
                    reset();
                    const cuti = new Set(data.nama || []);
                    $sel.find('option').each(function() {
                        if (!cuti.has(this.value)) return;
                        this.dataset.label = this.textContent;
                        this.textContent += ' (cuti)';
                        if (!this.selected) this.disabled = true;
                    });
                }).catch(() => {});
            };
            $(document).on('change', '#myModal #tgl', function() { tandaiCuti(this.value); });
            new MutationObserver(() => {
                const t = document.querySelector('#myModal #tgl');
                if (t && !t.dataset.cutiCek) { t.dataset.cutiCek = '1'; tandaiCuti(t.value); }
            }).observe(document.querySelector('#myModal .modal-body'), { childList: true });

            // ===== Widget beban kerja pegawai =====
            (function() {
                const $w = $('#bkWidget'), $list = $('#bkList');
                let dimuat = false, msId = '';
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
                        const rinci = [['perekam', 'rekam'], ['transkrip', 'transkrip'], ['editor', 'edit']].filter(([k]) => p[k]).map(([k, t]) => `${p[k]} ${t}`).join(' · ');
                        return `<div class="bk-item" style="animation-delay:${Math.min(i, 10) * 30}ms">
                            <span class="bk-avatar">${escHtml(inisial(p.nama))}</span>
                            <div class="bk-info">
                                <div class="bk-baris"><strong title="${escHtml(p.nama)}">${escHtml(p.nama)}</strong><span class="bk-total">${p.total}</span></div>
                                <div class="bk-bar">${seg(p.perekam, 'perekam')}${seg(p.transkrip, 'transkrip')}${seg(p.editor, 'editor')}</div>
                                <small>${rinci}</small>
                            </div>
                        </div>`;
                    }).join(''));
                };
                const muat = (id) => {
                    $list.addClass('loading');
                    if (!dimuat) $list.html('<div class="bk-kosong"><span class="bk-spin"></span>Memuat data…</div>');
                    return axios.get('/dashboard/beban-kerja', { params: id ? { masa_sidang_id: id } : {} })
                        .then(({ data }) => { dimuat = true; render(data); })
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
                $(document).on('keydown', e => { if (e.key === 'Escape' && $w.hasClass('open') && !$('.modal.show').length) buka(false); });
                $('#bkMsMenu').on('click', '.ms-select-item', function() {
                    const id = $(this).data('value');
                    if (String(id) !== String(msId)) muat(id);
                });
            })();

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
                        axios.get('/logout')
                            .then(() => window.location.href = '/l051n')
                            .catch(error => console.error(error.response?.data || error));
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

    @stack('scripts')
</body>

</html>