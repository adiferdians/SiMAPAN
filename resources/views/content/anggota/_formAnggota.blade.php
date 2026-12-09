{{-- Form tambah / ubah anggota. $anggota = null untuk tambah. --}}
@php
    $a = $anggota ?? null;
    $edit = (bool) $a;
    $diriSendiri = $edit && (int) $a->id === (int) auth()->id();
    $foto = $a?->foto_profil ? asset('storage/profile/' . $a->foto_profil) : asset('assets/images/faces/user.png');
    $nilai = fn ($k, $default = '') => old($k, $a?->{$k} ?? $default);
@endphp

<div class="agf-form" id="formAnggota" data-id="{{ $a?->id }}">
    @if ($edit)
    <div class="agf-intro">
        <img src="{{ $foto }}" alt="" onerror="this.src='{{ asset('assets/images/faces/user.png') }}'">
        <div>
            <strong>{{ $a->nama }}</strong>
            <small>{{ $a->email }} · diperbarui {{ $a->updated_at?->locale('id')->diffForHumans() }}</small>
        </div>
    </div>
    @else
    <div class="agf-info">
        <i class="mdi mdi-shield-key-outline"></i>
        <span>Password awal akun baru adalah <strong>NIP</strong>. Minta pegawai menggantinya lewat menu <strong>Ubah Password</strong> setelah login pertama.</span>
    </div>
    @endif

    <div class="agf-grid">
        {{-- Identitas --}}
        <section class="agf-sec">
            <header>
                <span class="agf-ikon identitas"><i class="mdi mdi-card-account-details-outline"></i></span>
                <div><h6>Identitas</h6><small>Nama lengkap & nomor induk pegawai</small></div>
            </header>

            <div class="agf-field">
                <label for="nama">Nama lengkap <b>*</b></label>
                <div class="agf-input">
                    <i class="mdi mdi-account-outline"></i>
                    <input type="text" id="nama" placeholder="mis. Adi Ferdian, S.Kom." value="{{ $nilai('nama') }}" autocomplete="off" required>
                </div>
            </div>

            <div class="agf-field">
                <label for="nip">NIP <b>*</b> <span class="agf-hitung" id="nipHitung"></span></label>
                <div class="agf-input">
                    <i class="mdi mdi-numeric"></i>
                    <input type="text" id="nip" placeholder="18 digit, mis. 199608022025061004" value="{{ $nilai('nip') }}" inputmode="numeric" maxlength="18" autocomplete="off" required>
                </div>
                <small class="agf-bantu" id="nipBantu">Angka saja, tanpa spasi.</small>
            </div>

            <div class="agf-field">
                <label>Jenis kelamin <b>*</b></label>
                <div class="agf-seg" role="radiogroup">
                    <label class="agf-opsi">
                        <input type="radio" name="flexRadioDefault" id="laki" value="L" @checked($nilai('jk') === 'L')>
                        <span><i class="mdi mdi-gender-male"></i>Laki-laki</span>
                    </label>
                    <label class="agf-opsi">
                        <input type="radio" name="flexRadioDefault" id="perempuan" value="P" @checked($nilai('jk') === 'P')>
                        <span><i class="mdi mdi-gender-female"></i>Perempuan</span>
                    </label>
                </div>
            </div>
        </section>

        {{-- Kontak --}}
        <section class="agf-sec">
            <header>
                <span class="agf-ikon kontak"><i class="mdi mdi-card-text-outline"></i></span>
                <div><h6>Kontak & Kepegawaian</h6><small>Dipakai untuk login & pemberitahuan</small></div>
            </header>

            <div class="agf-field">
                <label for="email">Email <b>*</b></label>
                <div class="agf-input">
                    <i class="mdi mdi-email-outline"></i>
                    <input type="email" id="email" placeholder="nama@dpd.go.id" value="{{ $nilai('email') }}" autocomplete="off" required>
                </div>
                <small class="agf-bantu">Dipakai sebagai username login.</small>
            </div>

            <div class="agf-field">
                <label for="telepon">Telepon / WhatsApp <b>*</b></label>
                <div class="agf-input">
                    <i class="mdi mdi-phone-outline"></i>
                    <input type="tel" id="telepon" placeholder="mis. 081234567890" value="{{ $nilai('telepon') }}" inputmode="tel" autocomplete="off" required>
                </div>
            </div>

            <div class="agf-baris">
                <div class="agf-field">
                    <label for="pangkat">Pangkat / golongan <b>*</b></label>
                    <div class="agf-input">
                        <i class="mdi mdi-chevron-triple-up"></i>
                        <input type="text" id="pangkat" list="daftarPangkat" placeholder="mis. Penata Muda (III/a)" value="{{ old('pangkat', $a?->pangkat_golongan) }}" autocomplete="off" required>
                    </div>
                </div>
                <div class="agf-field">
                    <label for="jabatan">Jabatan <b>*</b></label>
                    <div class="agf-input">
                        <i class="mdi mdi-briefcase-outline"></i>
                        <input type="text" id="jabatan" placeholder="mis. Pranata Komputer Ahli Pertama" value="{{ $nilai('jabatan') }}" autocomplete="off" required>
                    </div>
                </div>
            </div>
            <datalist id="daftarPangkat">
                @foreach (['Pengatur Muda (II/a)', 'Pengatur Muda Tingkat I (II/b)', 'Pengatur (II/c)', 'Pengatur Tingkat I (II/d)',
                    'Penata Muda (III/a)', 'Penata Muda Tingkat I (III/b)', 'Penata (III/c)', 'Penata Tingkat I (III/d)',
                    'Pembina (IV/a)', 'Pembina Tingkat I (IV/b)', 'Pembina Utama Muda (IV/c)'] as $p)
                <option value="{{ $p }}">
                @endforeach
            </datalist>
        </section>

        {{-- Akses --}}
        <section class="agf-sec agf-lebar">
            <header>
                <span class="agf-ikon akses"><i class="mdi mdi-shield-account-outline"></i></span>
                <div><h6>Akses Aplikasi</h6><small>Status kepegawaian & hak akses</small></div>
            </header>

            @if ($diriSendiri)
            <div class="agf-info kecil"><i class="mdi mdi-lock-outline"></i><span>Role & status akun Anda sendiri tidak dapat diubah, agar admin tidak terkunci dari aplikasi.</span></div>
            @endif

            <div class="agf-baris">
                <div class="agf-field">
                    <label>Status</label>
                    <div class="agf-seg" role="radiogroup">
                        <label class="agf-opsi">
                            <input type="radio" name="status" value="aktif" @checked($nilai('status', 'aktif') !== 'nonaktif') @disabled($diriSendiri)>
                            <span><i class="mdi mdi-check-circle-outline"></i>Aktif</span>
                        </label>
                        <label class="agf-opsi off">
                            <input type="radio" name="status" value="nonaktif" @checked($nilai('status') === 'nonaktif') @disabled($diriSendiri)>
                            <span><i class="mdi mdi-account-off-outline"></i>Nonaktif</span>
                        </label>
                    </div>
                    <small class="agf-bantu">Nonaktif = pensiun / mutasi; tidak muncul di form jadwal. Cuti dan dinas luar dicatat lewat tombolnya di daftar Anggota Risalah.</small>
                </div>
                <div class="agf-field">
                    <label>Role</label>
                    <div class="agf-seg" role="radiogroup">
                        <label class="agf-opsi">
                            <input type="radio" name="role" value="anggota" @checked($nilai('role', 'anggota') !== 'admin') @disabled($diriSendiri)>
                            <span><i class="mdi mdi-account-outline"></i>Anggota</span>
                        </label>
                        <label class="agf-opsi">
                            <input type="radio" name="role" value="admin" @checked($nilai('role') === 'admin') @disabled($diriSendiri)>
                            <span><i class="mdi mdi-shield-crown-outline"></i>Admin</span>
                        </label>
                    </div>
                    <small class="agf-bantu">Admin dapat mengelola semua data & pegawai.</small>
                </div>
            </div>
        </section>
    </div>

    <div class="btn-modal">
        <button type="button" class="btn agf-btn-batal" id="cancle"><i class="mdi mdi-close"></i> Batal</button>
        <button type="submit" id="store" class="btn agf-btn-simpan"><i class="mdi mdi-content-save-outline"></i> {{ $edit ? 'Simpan Perubahan' : 'Tambah Anggota' }}</button>
    </div>
</div>

<script>
    (function() {
        const $f = $('#formAnggota'), id = $f.data('id') || null;
        const wajib = { nama: 'Nama', nip: 'NIP', email: 'Email', telepon: 'Telepon', pangkat: 'Pangkat', jabatan: 'Jabatan' };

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
        $f.on('input change', 'input', function() { $(this).closest('.agf-field').removeClass('salah'); });

        $('#store').on('click', function() {
            const data = {
                nama: $('#nama').val().trim(), nip: $('#nip').val().trim(), telepon: $('#telepon').val().trim(),
                email: $('#email').val().trim(), pangkat: $('#pangkat').val().trim(), jabatan: $('#jabatan').val().trim(),
                jk: $('input[name="flexRadioDefault"]:checked').val(),
                status: $('input[name="status"]:checked').val(), role: $('input[name="role"]:checked').val(),
            };
            if (id) data.id = id;

            // Validasi di sisi browser: tandai kolom yang kosong
            const kosong = Object.keys(wajib).filter(k => !data[k]);
            kosong.forEach(k => $('#' + k).closest('.agf-field').addClass('salah'));
            if (!data.jk) { $('#laki').closest('.agf-field').addClass('salah'); kosong.push('jk'); }
            if (kosong.length) {
                $('#' + (kosong[0] === 'jk' ? 'laki' : kosong[0])).trigger('focus');
                return Swal.fire({ icon: 'warning', title: 'Lengkapi isian', text: 'Kolom bertanda * wajib diisi.', showConfirmButton: false, timer: 3000 });
            }

            const $btn = $(this).prop('disabled', true);
            axios.post(id ? '/storeAnggota/' + id : '/storeAnggota', data)
                .then(() => Swal.fire({
                    icon: 'success', title: 'Berhasil',
                    text: id ? 'Data anggota berhasil diperbarui.' : 'Anggota baru berhasil ditambahkan.',
                    showConfirmButton: false, timer: 1800,
                }).then(() => location.reload()))
                .catch(err => {
                    $btn.prop('disabled', false);
                    const d = err.response?.data || {};
                    const pesan = d.messages || d.message || 'Terjadi kesalahan, coba lagi.';
                    if (/email/i.test(pesan)) $('#email').closest('.agf-field').addClass('salah');
                    Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: pesan, showConfirmButton: false, timer: 3500 });
                });
        });

        $('#cancle').on('click', () => $('#myModal').modal('hide'));
        setTimeout(() => $('#nama').trigger('focus'), 350);
    })();
</script>
