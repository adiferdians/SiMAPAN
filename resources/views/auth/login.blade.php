<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIMAPAN</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#548f12">

    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.png') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/swal-app.css') }}?v={{ @filemtime(public_path('assets/css/swal-app.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}?v={{ @filemtime(public_path('assets/css/login.css')) }}">

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/swal-app.js') }}?v={{ @filemtime(public_path('assets/js/swal-app.js')) }}"></script>
</head>

<body class="login-page">
    <main class="login-shell">
        <!-- Kolom form -->
        <section class="login-form-side">
            <div class="login-brand">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Risalah Setjen DPD RI">
            </div>

            <div class="login-card">
                <h1>Selamat datang</h1>
                <p class="sub">Masuk ke <strong>SIMAPAN</strong>, Sistem Informasi Manajemen &amp; Penjadwalan Risalah DPD RI.</p>

                <form id="loginForm" novalidate>
                    <div class="field" id="fieldEmail">
                        <label for="email">Email</label>
                        <div class="kotak">
                            <i class="mdi mdi-email-outline"></i>
                            <input type="email" id="email" name="email" placeholder="nama@dpd.go.id" autocomplete="username" required>
                        </div>
                    </div>

                    <div class="field" id="fieldPassword">
                        <label for="password">Password</label>
                        <div class="kotak">
                            <i class="mdi mdi-lock-outline"></i>
                            <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                            <button type="button" class="lihat-sandi" id="lihatSandi" aria-label="Tampilkan password" aria-pressed="false">
                                <i class="mdi mdi-eye-outline"></i>
                            </button>
                        </div>
                        <div class="capslock" id="capslock"><i class="mdi mdi-keyboard-caps"></i> Caps Lock aktif</div>
                    </div>

                    <button type="submit" class="btn-masuk" id="submit">
                        <span class="putar" aria-hidden="true"></span>
                        <span class="label">Masuk</span>
                        <i class="mdi mdi-arrow-right"></i>
                    </button>
                </form>

                <p class="bantuan"><i class="mdi mdi-information-outline"></i> Lupa password atau belum punya akun? Hubungi admin Bagian Risalah.</p>
            </div>

            <p class="login-footer">© {{ date('Y') }} Risalah · Setjen DPD RI</p>
        </section>

        <!-- Kolom ilustrasi -->
        <section class="login-visual" aria-hidden="true">
            <div class="ilustrasi">
                <img src="{{ asset('assets/images/illustration-hijau.jpg') }}" alt="">
            </div>
            <h2>Jadwal perekaman, transkrip, dan risalah rapat dalam satu tempat</h2>
            <ul>
                <li><i class="mdi mdi-calendar-check-outline"></i> Jadwal rapat</li>
                <li><i class="mdi mdi-account-group-outline"></i> Penugasan petugas</li>
                <li><i class="mdi mdi-file-document-check-outline"></i> Status risalah</li>
            </ul>
        </section>
    </main>

    <script>
        $(function() {
            const $form = $('#loginForm'), $btn = $('#submit'), $email = $('#email'), $pw = $('#password');
            $email.trigger('focus');

            const toast = (icon, title, text, timer = 3200) => Swal.fire({ icon, title, text, showConfirmButton: false, timer });
            const tandai = ($field) => {
                $field.addClass('salah');
                $form.removeClass('goyang');
                void $form[0].offsetWidth; // ulang animasi
                $form.addClass('goyang');
            };
            const memuat = (ya) => {
                $btn.prop('disabled', ya).toggleClass('memuat', ya).find('.label').text(ya ? 'Memproses…' : 'Masuk');
            };

            $('#fieldEmail input, #fieldPassword input').on('input', function() { $(this).closest('.field').removeClass('salah'); });

            // Tampilkan / sembunyikan password
            $('#lihatSandi').on('click', function() {
                const tampil = $pw.attr('type') === 'password';
                $pw.attr('type', tampil ? 'text' : 'password').trigger('focus');
                $(this).attr({ 'aria-pressed': tampil, 'aria-label': tampil ? 'Sembunyikan password' : 'Tampilkan password' })
                    .find('.mdi').toggleClass('mdi-eye-outline', !tampil).toggleClass('mdi-eye-off-outline', tampil);
            });

            // Peringatan Caps Lock
            $pw.on('keyup keydown', e => $('#capslock').toggleClass('tampil', !!(e.originalEvent.getModifierState && e.originalEvent.getModifierState('CapsLock'))));
            $pw.on('blur', () => $('#capslock').removeClass('tampil'));

            $form.on('submit', function(e) {
                e.preventDefault();
                const email = $email.val().trim(), password = $pw.val();

                if (!email || !password) {
                    if (!email) tandai($('#fieldEmail'));
                    if (!password) tandai($('#fieldPassword'));
                    (email ? $pw : $email).trigger('focus');
                    return toast('warning', 'Lengkapi isian', 'Email dan password wajib diisi.');
                }
                if (!$email[0].checkValidity()) {
                    tandai($('#fieldEmail'));
                    $email.trigger('focus');
                    return toast('warning', 'Format email tidak valid', 'Contoh: nama@dpd.go.id');
                }

                const token = $('meta[name="csrf-token"]').attr('content');
                if (!token) return toast('error', 'Gagal', 'Token keamanan tidak ditemukan. Muat ulang halaman.');

                memuat(true);
                axios.post('/auth', { email, password }, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token } })
                    .then(({ data }) => {
                        if (!data.OUT_STAT) throw { response: { status: 401, data } };
                        Swal.fire({
                            icon: 'success', title: 'Berhasil masuk',
                            text: data.USER?.name ? `Selamat datang, ${data.USER.name}.` : (data.MESSAGE || 'Login berhasil.'),
                            showConfirmButton: false, timer: 1200,
                        });
                        setTimeout(() => { window.location.href = '/dashboard'; }, 900);
                    })
                    .catch(err => {
                        memuat(false);
                        const st = err.response?.status, pesan = err.response?.data?.MESSAGE || err.response?.data?.message;
                        if (st === 401) {
                            tandai($('#fieldPassword'));
                            $pw.val('').trigger('focus');
                            return toast('error', 'Gagal masuk', pesan || 'Email atau password salah.');
                        }
                        if (st === 429) return toast('warning', 'Terlalu banyak percobaan', pesan || 'Coba lagi dalam beberapa saat.', 5000);
                        if (st === 422) {
                            tandai($('#fieldEmail'));
                            return toast('warning', 'Periksa isian', pesan || 'Data login tidak valid.');
                        }
                        if (st === 419) {
                            toast('warning', 'Sesi kedaluwarsa', 'Halaman dimuat ulang, silakan masuk kembali.', 2200);
                            return setTimeout(() => location.reload(), 1800);
                        }
                        if (!err.response) return toast('error', 'Tidak dapat terhubung', 'Periksa koneksi jaringan lalu coba lagi.');
                        console.error(err);
                        toast('error', 'Terjadi kendala', 'Server sedang bermasalah. Coba lagi atau hubungi admin.');
                    });
            });
        });
    </script>
</body>

</html>
