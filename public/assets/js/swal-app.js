/**
 * SweetAlert2 bergaya aplikasi SIPMT (dipakai di semua halaman, termasuk login).
 * - Notifikasi singkat (tanpa tombol + timer / posisi pojok) -> toast kanan atas.
 * - Dialog konfirmasi -> kartu membulat dengan tombol gaya aplikasi.
 * Muat setelah sweetalert2.
 */
(function () {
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
})();
