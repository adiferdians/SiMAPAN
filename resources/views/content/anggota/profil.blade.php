@extends('layout.master')
@section('title', 'Profil')
@section('content')
@php
    $fotoCadangan = asset('assets/images/faces/user.png');
    $foto = $user->foto_profil ? asset('storage/profile/' . $user->foto_profil) : $fotoCadangan;
    [$stTeks, $stKelas, $stKet] = $user->penandaStatus();
    $pangkatList = ['Pengatur Muda (II/a)', 'Pengatur Muda Tingkat I (II/b)', 'Pengatur (II/c)', 'Pengatur Tingkat I (II/d)',
        'Penata Muda (III/a)', 'Penata Muda Tingkat I (III/b)', 'Penata (III/c)', 'Penata Tingkat I (III/d)',
        'Pembina (IV/a)', 'Pembina Tingkat I (IV/b)', 'Pembina Utama Muda (IV/c)'];
@endphp

<div class="content-wrapper form-page">
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title">
                    <div class="judul">
                        <h3 class="font-weight-bold">Profil Saya</h3>
                        <h5 class="font-weight-normal text-muted mb-0">Perbarui data diri dan foto profil</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="agp-wrap" id="formProfil" data-id="{{ $user->id }}">
        {{-- Kartu ringkas akun + foto --}}
        <aside class="agp-kartu">
            <div class="agp-sampul"></div>
            <div class="agp-foto" id="agpFoto" tabindex="0" role="button" aria-label="Ganti foto profil">
                <img src="{{ $foto }}" alt="Foto {{ $user->nama }}" id="agpGambar" data-asli="{{ $foto }}" onerror="this.src='{{ $fotoCadangan }}'">
                <span class="agp-kamera"><i class="mdi mdi-camera-outline"></i></span>
            </div>
            <input type="file" id="pProfil" accept="image/png, image/jpeg, image/jpg, image/webp" hidden>

            <h4 class="agp-nama" id="agpNama">{{ $user->nama }}</h4>
            <p class="agp-jabatan" id="agpJabatan">{{ $user->jabatan ?: '—' }}</p>

            <div class="agp-lencana">
                <span class="agp-badge peran {{ $user->isAdmin() ? 'admin' : '' }}">
                    <i class="mdi {{ $user->isAdmin() ? 'mdi-shield-crown-outline' : 'mdi-account-outline' }}"></i>{{ $user->isAdmin() ? 'Admin' : 'Anggota' }}
                </span>
                <span class="agp-badge st-{{ $stKelas }}" @if ($stKet) title="{{ $stKet }}" @endif>
                    <i class="mdi {{ ['ok' => 'mdi-check-circle-outline', 'cuti' => 'mdi-beach', 'dl' => 'mdi-briefcase-outline', 'off' => 'mdi-account-off-outline'][$stKelas] }}"></i>{{ $stTeks }}
                </span>
            </div>
            @if (in_array($stKelas, ['cuti', 'dl'], true))
            <p class="agp-cuti-ket {{ $stKelas }}"><i class="mdi mdi-calendar-clock-outline"></i> {{ $stTeks }} {{ $stKet }}</p>
            @elseif ($cutiBerikut)
            <p class="agp-cuti-ket nanti"><i class="mdi mdi-calendar-arrow-right"></i> {{ $cutiBerikut->label }} berikutnya {{ $cutiBerikut->mulai->locale('id')->isoFormat('D MMM YYYY') }}</p>
            @endif

            <div class="agp-unggah" id="agpUnggah">
                <i class="mdi mdi-image-plus"></i>
                <div>
                    <strong id="agpUnggahJudul">Ganti foto profil</strong>
                    <small id="agpUnggahKet">Klik atau seret gambar ke sini · JPG, PNG, WEBP · maks 2 MB</small>
                </div>
                <button type="button" class="agp-batal-foto" id="agpBatalFoto" title="Batalkan foto baru" hidden><i class="mdi mdi-close"></i></button>
            </div>

            <div class="agp-aksi">
                <a href="javascript:void(0)" id="agpCuti"><i class="mdi mdi-calendar-remove-outline"></i><span>Jadwal cuti saya</span><i class="mdi mdi-chevron-right"></i></a>
                <a href="javascript:void(0)" id="agpDinasLuar"><i class="mdi mdi-briefcase-outline"></i><span>Jadwal dinas luar saya</span><i class="mdi mdi-chevron-right"></i></a>
                <a href="#keamanan" id="agpKePassword"><i class="mdi mdi-lock-reset"></i><span>Ubah password</span><i class="mdi mdi-chevron-right"></i></a>
            </div>
            <p class="agp-meta">Bergabung {{ $user->created_at?->locale('id')->isoFormat('D MMM YYYY') ?? '—' }} · diperbarui {{ $user->updated_at?->locale('id')->diffForHumans() ?? '—' }}</p>
        </aside>

        <div class="agp-kolom">
        {{-- Form data diri --}}
        <div class="agf-form agp-form">
            <div class="agf-grid">
                <section class="agf-sec">
                    <header>
                        <span class="agf-ikon identitas"><i class="mdi mdi-card-account-details-outline"></i></span>
                        <div><h6>Identitas</h6><small>Nama lengkap & nomor induk pegawai</small></div>
                    </header>

                    <div class="agf-field">
                        <label for="nama">Nama lengkap <b>*</b></label>
                        <div class="agf-input">
                            <i class="mdi mdi-account-outline"></i>
                            <input type="text" id="nama" placeholder="mis. Adi Ferdian, S.Kom." value="{{ $user->nama }}" autocomplete="off" required>
                        </div>
                    </div>

                    <div class="agf-field">
                        <label for="nip">NIP <b>*</b> <span class="agf-hitung" id="nipHitung"></span></label>
                        <div class="agf-input">
                            <i class="mdi mdi-numeric"></i>
                            <input type="text" id="nip" placeholder="18 digit" value="{{ $user->nip }}" inputmode="numeric" maxlength="18" autocomplete="off" required>
                        </div>
                        <small class="agf-bantu" id="nipBantu">Angka saja, tanpa spasi.</small>
                    </div>

                    <div class="agf-field">
                        <label>Jenis kelamin <b>*</b></label>
                        <div class="agf-seg" role="radiogroup">
                            <label class="agf-opsi">
                                <input type="radio" name="flexRadioDefault" id="laki" value="L" @checked($user->jk === 'L')>
                                <span><i class="mdi mdi-gender-male"></i>Laki-laki</span>
                            </label>
                            <label class="agf-opsi">
                                <input type="radio" name="flexRadioDefault" id="perempuan" value="P" @checked($user->jk === 'P')>
                                <span><i class="mdi mdi-gender-female"></i>Perempuan</span>
                            </label>
                        </div>
                    </div>
                </section>

                <section class="agf-sec">
                    <header>
                        <span class="agf-ikon kontak"><i class="mdi mdi-card-text-outline"></i></span>
                        <div><h6>Kontak & Kepegawaian</h6><small>Dipakai untuk login & pemberitahuan</small></div>
                    </header>

                    <div class="agf-field">
                        <label for="email">Email <b>*</b></label>
                        <div class="agf-input">
                            <i class="mdi mdi-email-outline"></i>
                            <input type="email" id="email" placeholder="nama@dpd.go.id" value="{{ $user->email }}" autocomplete="off" required>
                        </div>
                        <small class="agf-bantu">Dipakai sebagai username login. Setelah diubah, login berikutnya memakai email baru.</small>
                    </div>

                    <div class="agf-field">
                        <label for="telepon">Telepon / WhatsApp <b>*</b></label>
                        <div class="agf-input">
                            <i class="mdi mdi-phone-outline"></i>
                            <input type="tel" id="telepon" placeholder="mis. 081234567890" value="{{ $user->telepon }}" inputmode="tel" autocomplete="off" required>
                        </div>
                    </div>

                    <div class="agf-baris">
                        <div class="agf-field">
                            <label for="pangkat">Pangkat / golongan <b>*</b></label>
                            <div class="agf-input">
                                <i class="mdi mdi-chevron-triple-up"></i>
                                <input type="text" id="pangkat" list="daftarPangkat" placeholder="mis. Penata Muda (III/a)" value="{{ $user->pangkat_golongan }}" autocomplete="off" required>
                            </div>
                        </div>
                        <div class="agf-field">
                            <label for="jabatan">Jabatan <b>*</b></label>
                            <div class="agf-input">
                                <i class="mdi mdi-briefcase-outline"></i>
                                <input type="text" id="jabatan" placeholder="mis. Pranata Komputer Ahli Pertama" value="{{ $user->jabatan }}" autocomplete="off" required>
                            </div>
                        </div>
                    </div>
                    <datalist id="daftarPangkat">
                        @foreach ($pangkatList as $p)
                        <option value="{{ $p }}">
                        @endforeach
                    </datalist>
                </section>

                <section class="agf-sec agf-lebar">
                    <header>
                        <span class="agf-ikon akses"><i class="mdi mdi-shield-account-outline"></i></span>
                        <div><h6>Akses Aplikasi</h6><small>Hanya dapat diubah admin lewat menu Anggota Risalah</small></div>
                    </header>
                    <div class="agf-baris">
                        <div class="agf-field">
                            <label>Status</label>
                            <div class="agf-seg">
                                <label class="agf-opsi"><input type="radio" name="status_lihat" value="aktif" disabled @checked(!$user->isNonaktif())><span><i class="mdi mdi-check-circle-outline"></i>Aktif</span></label>
                                <label class="agf-opsi off"><input type="radio" name="status_lihat" value="nonaktif" disabled @checked($user->isNonaktif())><span><i class="mdi mdi-account-off-outline"></i>Nonaktif</span></label>
                            </div>
                            <small class="agf-bantu">Cuti dan dinas luar dicatat lewat <a href="javascript:void(0)" class="agp-link-cuti">Jadwal cuti saya</a> / <a href="javascript:void(0)" class="agp-link-dl">Jadwal dinas luar saya</a>.</small>
                        </div>
                        <div class="agf-field">
                            <label>Role</label>
                            <div class="agf-seg">
                                <label class="agf-opsi"><input type="radio" name="role_lihat" value="anggota" disabled @checked(!$user->isAdmin())><span><i class="mdi mdi-account-outline"></i>Anggota</span></label>
                                <label class="agf-opsi"><input type="radio" name="role_lihat" value="admin" disabled @checked($user->isAdmin())><span><i class="mdi mdi-shield-crown-outline"></i>Admin</span></label>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="btn-modal agp-tombol">
                <span class="agp-ubah" id="agpUbah" hidden><i class="mdi mdi-circle-medium"></i>Ada perubahan belum disimpan</span>
                <button type="button" class="btn agf-btn-batal" id="cancle" disabled><i class="mdi mdi-restore"></i> Kembalikan</button>
                <button type="button" id="store" class="btn agf-btn-simpan" disabled><i class="mdi mdi-content-save-outline"></i> Simpan Perubahan</button>
            </div>
        </div>

        {{-- Keamanan: ubah password (dulu halaman /ubahPassword) --}}
        <section class="agf-form agp-keamanan" id="keamanan" aria-labelledby="agpKeamananJudul">
            <div class="agp-keamanan-head">
                <span class="agf-ikon kontak"><i class="mdi mdi-shield-lock-outline"></i></span>
                <div>
                    <h6 id="agpKeamananJudul">Keamanan</h6>
                    <small>Password dipakai untuk login bersama email</small>
                </div>
                <button type="button" class="btn agf-btn-batal agp-pw-buka" id="agpPwBuka" aria-expanded="false" aria-controls="agpPwForm"><i class="mdi mdi-lock-reset"></i> Ubah password</button>
            </div>
            <div class="agp-pw-form" id="agpPwForm" hidden>
                <div class="agf-field">
                    <label for="pwLama">Password lama <b>*</b></label>
                    <div class="agf-input agp-pw">
                        <i class="mdi mdi-lock-outline"></i>
                        <input type="password" id="pwLama" autocomplete="current-password" placeholder="Password yang dipakai sekarang">
                        <button type="button" class="agp-pw-lihat" tabindex="-1" aria-label="Tampilkan password"><i class="mdi mdi-eye-outline"></i></button>
                    </div>
                </div>
                <div class="agf-baris">
                    <div class="agf-field">
                        <label for="pwBaru">Password baru <b>*</b></label>
                        <div class="agf-input agp-pw">
                            <i class="mdi mdi-lock-plus-outline"></i>
                            <input type="password" id="pwBaru" autocomplete="new-password" placeholder="Minimal 6 karakter">
                            <button type="button" class="agp-pw-lihat" tabindex="-1" aria-label="Tampilkan password"><i class="mdi mdi-eye-outline"></i></button>
                        </div>
                        <small class="agf-bantu" id="pwBantu">Minimal 6 karakter.</small>
                    </div>
                    <div class="agf-field">
                        <label for="pwUlang">Ulangi password baru <b>*</b></label>
                        <div class="agf-input agp-pw">
                            <i class="mdi mdi-lock-check-outline"></i>
                            <input type="password" id="pwUlang" autocomplete="new-password" placeholder="Ketik ulang password baru">
                            <button type="button" class="agp-pw-lihat" tabindex="-1" aria-label="Tampilkan password"><i class="mdi mdi-eye-outline"></i></button>
                        </div>
                        <small class="agf-bantu" id="pwUlangBantu"></small>
                    </div>
                </div>
                <div class="btn-modal">
                    <button type="button" class="btn agf-btn-batal" id="pwBatal"><i class="mdi mdi-close"></i> Batal</button>
                    <button type="button" class="btn agf-btn-simpan" id="pwSimpan"><i class="mdi mdi-content-save-outline"></i> Simpan Password</button>
                </div>
            </div>
        </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const $f = $('#formProfil'), id = $f.data('id');
    const wajib = { nama: 'Nama', nip: 'NIP', email: 'Email', telepon: 'Telepon', pangkat: 'Pangkat', jabatan: 'Jabatan' };
    const TIPE = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], MAKS = 2 * 1024 * 1024;
    const $img = $('#agpGambar'), fotoAsli = $img.data('asli');
    let fotoBaru = null, urlPratinjau = null;

    const ambil = () => ({
        nama: $('#nama').val().trim(), nip: $('#nip').val().trim(), telepon: $('#telepon').val().trim(),
        email: $('#email').val().trim(), pangkat: $('#pangkat').val().trim(), jabatan: $('#jabatan').val().trim(),
        jk: $('input[name="flexRadioDefault"]:checked').val() || '',
    });
    const awal = JSON.stringify(ambil());
    const nilaiAwal = ambil();

    // Penanda ada perubahan + aktif/nonaktif tombol
    const cekUbah = () => {
        const ubah = fotoBaru !== null || JSON.stringify(ambil()) !== awal;
        $('#agpUbah').prop('hidden', !ubah);
        $('#store, #cancle').prop('disabled', !ubah);
        $('#agpNama').text($('#nama').val().trim() || '—');
        $('#agpJabatan').text($('#jabatan').val().trim() || '—');
    };

    // NIP: hanya angka + penghitung digit
    const cekNip = () => {
        const v = $('#nip').val().replace(/\D/g, '');
        $('#nip').val(v);
        $('#nipHitung').text(v ? `${v.length}/18` : '').toggleClass('pas', v.length === 18);
        $('#nipBantu').text(v && v.length !== 18 ? 'NIP PNS umumnya 18 digit.' : 'Angka saja, tanpa spasi.')
            .toggleClass('peringatan', !!v && v.length !== 18);
    };
    $('#nip').on('input', cekNip); cekNip();
    $('#telepon').on('input', function() { this.value = this.value.replace(/[^\d+\- ]/g, ''); });
    $f.on('input change', '.agp-form input', function() { $(this).closest('.agf-field').removeClass('salah'); cekUbah(); });

    // ---- Foto profil: klik avatar / area unggah, atau seret-lepas ----
    const setFoto = (file) => {
        if (!file) return;
        if (!TIPE.includes(file.type)) {
            return Swal.fire({ icon: 'error', title: 'Format tidak didukung', text: 'Gunakan gambar JPG, JPEG, PNG, atau WEBP.' });
        }
        if (file.size > MAKS) {
            return Swal.fire({ icon: 'error', title: 'Ukuran terlalu besar', text: `Ukuran foto ${(file.size / 1048576).toFixed(1)} MB; maksimal 2 MB.` });
        }
        fotoBaru = file;
        if (urlPratinjau) URL.revokeObjectURL(urlPratinjau);
        urlPratinjau = URL.createObjectURL(file);
        $img.attr('src', urlPratinjau);
        $('#agpUnggah').addClass('ada');
        $('#agpUnggahJudul').text(file.name);
        $('#agpUnggahKet').text(`${(file.size / 1024).toFixed(0)} KB · tersimpan setelah klik Simpan Perubahan`);
        $('#agpBatalFoto').prop('hidden', false);
        cekUbah();
    };
    const batalFoto = () => {
        fotoBaru = null;
        if (urlPratinjau) { URL.revokeObjectURL(urlPratinjau); urlPratinjau = null; }
        $img.attr('src', fotoAsli);
        $('#pProfil').val('');
        $('#agpUnggah').removeClass('ada');
        $('#agpUnggahJudul').text('Ganti foto profil');
        $('#agpUnggahKet').text('Klik atau seret gambar ke sini · JPG, PNG, WEBP · maks 2 MB');
        $('#agpBatalFoto').prop('hidden', true);
        cekUbah();
    };
    const pilihFile = () => $('#pProfil').trigger('click');
    $('#agpFoto').on('click', pilihFile).on('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pilihFile(); } });
    $('#agpUnggah').on('click', e => { if (!$(e.target).closest('#agpBatalFoto').length) pilihFile(); });
    $('#agpBatalFoto').on('click', e => { e.stopPropagation(); batalFoto(); });
    $('#pProfil').on('change', function() { setFoto(this.files[0]); });
    $('#agpUnggah, #agpFoto')
        .on('dragover dragenter', e => { e.preventDefault(); $('#agpUnggah').addClass('seret'); })
        .on('dragleave dragend drop', e => { e.preventDefault(); $('#agpUnggah').removeClass('seret'); })
        .on('drop', e => setFoto(e.originalEvent.dataTransfer?.files?.[0]));

    // ---- Jadwal cuti / dinas luar (modal yang sama dengan menu Anggota Risalah) ----
    $('#agpCuti, .agp-link-cuti, #agpDinasLuar, .agp-link-dl').on('click', function() {
        const dl = this.id === 'agpDinasLuar' || this.classList.contains('agp-link-dl');
        axios.get('/anggota/' + id + '/' + (dl ? 'dinas-luar' : 'cuti')).then(res => {
            $('.modal-title').html(dl ? 'Jadwal Dinas Luar' : 'Jadwal Cuti');
            $('.modal-body').html(res.data);
            window.cutiBerubah = false;
            $('#myModal').one('hidden.bs.modal', () => window.cutiBerubah && location.reload());
            $('#myModal').modal('show');
        }).catch(() => Swal.fire({ icon: 'error', title: 'Gagal memuat', text: 'Jadwal tidak dapat dibuka.' }));
    });

    // ---- Kembalikan ke data awal ----
    $('#cancle').on('click', function() {
        Object.keys(wajib).forEach(k => $('#' + k).val(nilaiAwal[k]));
        $('input[name="flexRadioDefault"]').prop('checked', false);
        if (nilaiAwal.jk) $(`input[name="flexRadioDefault"][value="${nilaiAwal.jk}"]`).prop('checked', true);
        $f.find('.agf-field').removeClass('salah');
        cekNip();
        batalFoto();
    });

    // ---- Simpan ----
    $('#store').on('click', function() {
        const data = ambil();
        const kosong = Object.keys(wajib).filter(k => !data[k]);
        kosong.forEach(k => $('#' + k).closest('.agf-field').addClass('salah'));
        if (!data.jk) { $('#laki').closest('.agf-field').addClass('salah'); kosong.push('jk'); }
        if (kosong.length) {
            $('#' + (kosong[0] === 'jk' ? 'laki' : kosong[0])).trigger('focus');
            return Swal.fire({ icon: 'warning', title: 'Lengkapi isian', text: 'Kolom bertanda * wajib diisi.', showConfirmButton: false, timer: 3000 });
        }

        const fd = new FormData();
        fd.append('id', id);
        Object.entries(data).forEach(([k, v]) => fd.append(k, v));
        if (fotoBaru) fd.append('foto_profil', fotoBaru);

        const $btn = $(this).prop('disabled', true);
        $btn.find('.mdi').attr('class', 'mdi mdi-loading mdi-spin');
        axios.post('/storeAnggota/' + id, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
            .then(() => Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Profil Anda berhasil diperbarui.', showConfirmButton: false, timer: 1800 })
                .then(() => location.reload()))
            .catch(err => {
                $btn.prop('disabled', false).find('.mdi').attr('class', 'mdi mdi-content-save-outline');
                const d = err.response?.data || {};
                const pesan = d.messages || d.message || 'Terjadi kesalahan, coba lagi.';
                if (/email/i.test(pesan)) $('#email').closest('.agf-field').addClass('salah');
                if (/foto/i.test(pesan)) $('#agpUnggah').addClass('salah');
                Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: pesan, showConfirmButton: false, timer: 3500 });
            });
    });

    // ---- Keamanan: ubah password ----
    const $pw = $('#agpPwForm');
    const bukaPw = (fokus = true) => {
        $pw.prop('hidden', false);
        $('#agpPwBuka').attr('aria-expanded', 'true').prop('hidden', true);
        document.getElementById('keamanan').scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (fokus) setTimeout(() => $('#pwLama').trigger('focus'), 300);
    };
    const tutupPw = () => {
        $pw.prop('hidden', true).find('input').val('').attr('type', 'password');
        $pw.find('.agp-pw-lihat .mdi').attr('class', 'mdi mdi-eye-outline');
        $pw.find('.agf-field').removeClass('salah');
        $('#pwBantu').text('Minimal 6 karakter.').removeClass('peringatan'); $('#pwUlangBantu').text('').removeClass('peringatan pas');
        $('#agpPwBuka').attr('aria-expanded', 'false').prop('hidden', false);
    };
    $('#agpPwBuka').on('click', () => bukaPw());
    $('#agpKePassword').on('click', e => { e.preventDefault(); bukaPw(); });
    $('#pwBatal').on('click', tutupPw);
    $pw.on('click', '.agp-pw-lihat', function() {
        const $i = $(this).siblings('input'), lihat = $i.attr('type') === 'password';
        $i.attr('type', lihat ? 'text' : 'password');
        $(this).find('.mdi').attr('class', 'mdi ' + (lihat ? 'mdi-eye-off-outline' : 'mdi-eye-outline'));
        $(this).attr('aria-label', lihat ? 'Sembunyikan password' : 'Tampilkan password');
    });
    const cekPw = () => {
        const b = $('#pwBaru').val(), u = $('#pwUlang').val();
        $('#pwBantu').text(b && b.length < 6 ? `Kurang ${6 - b.length} karakter lagi.` : 'Minimal 6 karakter.').toggleClass('peringatan', !!b && b.length < 6);
        $('#pwUlangBantu').text(u ? (u === b ? 'Cocok.' : 'Belum sama dengan password baru.') : '')
            .toggleClass('peringatan', !!u && u !== b).toggleClass('pas', !!u && u === b);
    };
    $pw.on('input', 'input', function() { $(this).closest('.agf-field').removeClass('salah'); cekPw(); })
        .on('keydown', 'input', e => { if (e.key === 'Enter') { e.preventDefault(); $('#pwSimpan').trigger('click'); } });
    $('#pwSimpan').on('click', function() {
        const lama = $('#pwLama').val(), baru = $('#pwBaru').val(), ulang = $('#pwUlang').val();
        const salah = [];
        if (!lama) salah.push('#pwLama');
        if (baru.length < 6) salah.push('#pwBaru');
        if (!ulang || ulang !== baru) salah.push('#pwUlang');
        salah.forEach(x => $(x).closest('.agf-field').addClass('salah'));
        if (salah.length) {
            $(salah[0]).trigger('focus');
            return Swal.fire({ icon: 'warning', title: 'Periksa isian', text: !lama ? 'Password lama wajib diisi.' : baru.length < 6 ? 'Password baru minimal 6 karakter.' : 'Ulangi password baru dengan isi yang sama.', showConfirmButton: false, timer: 3000 });
        }
        const $b = $(this).prop('disabled', true);
        $b.find('.mdi').attr('class', 'mdi mdi-loading mdi-spin');
        axios.post('/kirimPassword', { passwordLama: lama, passwordBaru: baru, passwordKonfirmasi: ulang })
            .then(() => { tutupPw(); Swal.fire({ icon: 'success', title: 'Password diubah', text: 'Gunakan password baru saat login berikutnya.', showConfirmButton: false, timer: 2200 }); })
            .catch(err => {
                const d = err.response?.data || {};
                const pesan = d.messages || (d.error?.details || []).join(' ') || d.message || 'Password tidak dapat diubah.';
                if (/lama/i.test(pesan)) { $('#pwLama').closest('.agf-field').addClass('salah'); $('#pwLama').val('').trigger('focus'); }
                Swal.fire({ icon: 'error', title: 'Gagal', text: pesan, showConfirmButton: false, timer: 3500 });
            })
            .finally(() => { $b.prop('disabled', false).find('.mdi').attr('class', 'mdi mdi-content-save-outline'); });
    });
    if (location.hash === '#keamanan') bukaPw();

    // Peringatan bila meninggalkan halaman dengan perubahan belum disimpan
    window.addEventListener('beforeunload', e => {
        if (!$('#store').prop('disabled') && !$('#agpUbah').prop('hidden')) { e.preventDefault(); e.returnValue = ''; }
    });
})();
</script>
@endpush
