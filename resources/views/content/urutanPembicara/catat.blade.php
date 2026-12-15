@extends('layout.master')
@section('Pembicara', 'active')
@section('title', 'Urutan Pembicara' . ($u->nama_rapat ? ' · ' . $u->nama_rapat : ''))
@section('content')
<div class="content-wrapper up-halaman" id="upHalaman" data-kunci="{{ $u->kunci }}" data-boleh="{{ $boleh ? 1 : 0 }}">
    {{-- Kepala halaman --}}
    <div class="up-atas">
        <div class="up-atas-baris">
            <div class="up-atas-judul">
                <small id="upSubjudul">{{ $u->exists ? 'Daftar urut pembicara' . ($data['pembuat'] ? ' · dibuat ' . $data['pembuat'] : '') : 'Dokumen baru' }}</small>
                <h1 id="upJudul">{{ $u->nama_rapat ?: 'Daftar Urut Pembicara' }}</h1>
            </div>
            <div class="up-atas-aksi">
                <span class="up-status" id="upStatus" role="status" aria-live="polite"><i class="mdi mdi-check-circle-outline"></i> <span>Siap</span></span>
                <a class="btn up-btn-teks up-unduh" href="/urutan-pembicara/{{ $u->kunci }}/docx" download><i class="mdi mdi-file-word-outline"></i> DOCX</a>
                <a class="btn up-btn-teks up-unduh" href="/urutan-pembicara/{{ $u->kunci }}/pdf" target="_blank" rel="noopener"><i class="mdi mdi-file-pdf-box"></i> PDF</a>
                <div class="dropdown">
                    <button type="button" class="btn up-btn-ikon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu dokumen"><i class="mdi mdi-dots-vertical"></i></button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm">
                        <a class="dropdown-item" href="/urutan-pembicara"><i class="mdi mdi-file-plus-outline mr-2"></i> Dokumen baru</a>
                        <a class="dropdown-item" href="/urutan-pembicara/dokumen"><i class="mdi mdi-folder-clock-outline mr-2"></i> Dokumen sebelumnya</a>
                        @if ($boleh)
                        <div class="dropdown-divider"></div>
                        <button type="button" class="dropdown-item text-danger" id="upHapusDok"><i class="mdi mdi-delete-outline mr-2"></i> Hapus dokumen ini</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @unless ($boleh)
        <p class="up-baca-saja"><i class="mdi mdi-lock-outline"></i> Mode lihat. Hanya pembuat dokumen ({{ $data['pembuat'] ?: '-' }}), perekam rapat terkait, atau admin yang dapat mengubah.</p>
        @endunless
    </div>

    <div class="up-grid">
        {{-- ===== Pencatatan pembicara ===== --}}
        <section class="up-kotak up-catat" aria-labelledby="upJudulCatat">
            <div class="up-kotak-head">
                <h2 id="upJudulCatat">Pembicara Dalam Rapat<span class="up-hitung" id="upHitung">0</span></h2>
            </div>
            <div class="up-gulir" id="upGulir">
                <ol class="up-daftar-baris" id="upBaris" aria-label="Urutan pembicara"></ol>
                <p class="up-kosong" id="upKosong">Belum ada pembicara. @if ($boleh)Klik nama di atas atau ketik nama di bawah lalu tekan Enter.@endif</p>
            </div>

            @if ($boleh)
            <form class="up-tambah" id="upTambah" autocomplete="off">
                <div class="up-sisip d-none" id="upSisip"><i class="mdi mdi-arrow-collapse-down"></i> <span></span> <button type="button" id="upSisipBatal">Batal</button></div>
                <div class="up-tambah-baris">
                    <label class="visually-hidden" for="upNama">Nama pembicara</label>
                    <input type="text" id="upNama" data-saran="pembicara" placeholder="Ketik nama pembicara / narasumber, lalu Enter…" maxlength="500">
                    <label class="visually-hidden" for="upKet">Keterangan</label>
                    <input type="text" id="upKet" placeholder="Ket. (mis. OFF MIC)" maxlength="255">
                    <button type="submit" class="btn up-btn-utama"><i class="mdi mdi-plus"></i> Tambah</button>
                </div>
                <div class="up-ket-opsi">
                    <label class="up-ket-semua"><input type="checkbox" id="upKetSemua"> Terapkan keterangan ke <b>semua giliran</b> orang ini di dokumen ini</label>
                    <span class="up-ket-tetap-info d-none" id="upKetTetapInfo"></span>
                </div>
            </form>
            @endif
        </section>

        {{-- ===== Kepala rapat ===== --}}
        <section class="up-kotak up-kepala" aria-labelledby="upJudulKepala">
            <div class="up-kotak-head up-kepala-head">
                <h2 id="upJudulKepala">Header Rapat</h2>
                @if ($boleh)
                <button type="button" class="btn up-btn-teks up-ambil" id="upAmbilBtn" aria-expanded="false" aria-controls="upAmbil"><i class="mdi mdi-database-import-outline"></i> Ambil dari risalah</button>
                @endif
            </div>
            <div class="up-tautan" id="upTautan"></div>

            @if ($boleh)
            <div class="up-ambil-panel d-none" id="upAmbil">
                <div class="up-ambil-cari">
                    <label class="visually-hidden" for="upAmbilTgl">Tanggal rapat</label>
                    <input type="date" id="upAmbilTgl" value="{{ now()->toDateString() }}">
                    <label class="visually-hidden" for="upAmbilQ">Cari rapat</label>
                    <input type="search" id="upAmbilQ" placeholder="Cari rapat / unit / tempat (semua tanggal)">
                </div>
                <ul class="up-ambil-daftar" id="upAmbilDaftar" aria-label="Pilihan rapat"></ul>
                <small class="up-catatan">Header rapat terisi otomatis dari data risalah dan tetap bisa diubah. Rapat dadakan tanpa jadwal: cukup isi kolom di bawah.</small>
            </div>
            @endif

            <fieldset class="up-form" @disabled(! $boleh)>
                <div class="up-field">
                    <label class="up-label" for="upNamaRapat">Nama rapat</label>
                    <input type="text" id="upNamaRapat" data-k="nama_rapat" maxlength="255" placeholder="mis. Audiensi Komite I">
                </div>
                <div class="up-dua">
                    <div class="up-field">
                        <label class="up-label" for="upTgl">Hari, tanggal</label>
                        <input type="date" id="upTgl" data-k="tgl">
                    </div>
                    <div class="up-field">
                        <label class="up-label" for="upJenis">Jenis rapat</label>
                        <input type="text" id="upJenis" data-k="jenis_rapat" maxlength="255" list="upJenisDaftar" placeholder="mis. Audiensi">
                        <datalist id="upJenisDaftar">@foreach (['Audiensi', 'Rapat Pleno', 'Rapat Kerja', 'Rapat Dengar Pendapat', 'Rapat Dengar Pendapat Umum', 'Rapat Pimpinan', 'Rapat Konsultasi', 'Rapat Panitia Kerja', 'Sidang Paripurna'] as $j)<option value="{{ $j }}">@endforeach</datalist>
                    </div>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upTempat">Tempat</label>
                    <input type="text" id="upTempat" data-k="tempat" maxlength="255" placeholder="mis. Ruang Rapat Kutai lt.3">
                </div>
                <div class="up-dua">
                    <div class="up-field">
                        <label class="up-label" for="upTahun">Tahun sidang</label>
                        <input type="text" id="upTahun" data-k="tahun_sidang" maxlength="20" placeholder="2026/2027">
                    </div>
                    <div class="up-field">
                        <label class="up-label" for="upMasa">Masa persidangan</label>
                        <input type="text" id="upMasa" data-k="masa_persidangan" maxlength="60" placeholder="Masa Sidang II">
                    </div>
                </div>
                <small class="up-catatan up-masa-ket d-none" id="upMasaKet"><i class="mdi mdi-auto-fix"></i> Terisi otomatis dari masa sidang pada tanggal rapat.</small>
                <div class="up-field">
                    <span class="up-label" id="upSifatLabel">Sifat rapat</span>
                    <div class="up-segmen" role="radiogroup" aria-labelledby="upSifatLabel">
                        @foreach (\App\Models\UrutanPembicara::SIFAT as $s)
                        <label><input type="radio" name="upSifat" value="{{ $s }}" @checked($s === 'Terbuka')><span><i class="mdi {{ $s === 'Terbuka' ? 'mdi-lock-open-variant-outline' : 'mdi-lock-outline' }}"></i> {{ $s }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="up-dua">
                    <div class="up-field">
                        <label class="up-label" for="upMulai">Rapat dimulai</label>
                        <div class="up-jam-isi"><input type="time" id="upMulai" data-k="waktu_mulai"></div>
                    </div>
                    <div class="up-field">
                        <label class="up-label" for="upSelesai">Rapat selesai</label>
                        <div class="up-jam-isi"><input type="time" id="upSelesai" data-k="waktu_selesai"></div>
                    </div>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upAcara">Acara</label>
                    <textarea id="upAcara" data-k="acara" rows="3" maxlength="5000" placeholder="Pokok bahasan rapat"></textarea>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upKetuaCari">Ketua rapat <small>1 orang · dicetak "(Ketua Rapat)" di setiap gilirannya bicara</small></label>
                    <div class="up-pilih" id="upKetua" data-kunci="ketua"></div>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upPimpinanCari">Pimpinan rapat <small>urut · otomatis tercatat hadir</small></label>
                    <div class="up-pilih" id="upPimpinan" data-kunci="pimpinan"></div>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upSekretaris">Sekretaris rapat</label>
                    <input type="text" id="upSekretaris" data-k="sekretaris_rapat" maxlength="255" placeholder="Nama sekretaris rapat">
                </div>
                <div class="up-field">
                    <label class="up-label" for="upKehadiranCari">Kehadiran <small id="upHadirHitung"></small></label>
                    <div class="up-pilih" id="upKehadiran" data-kunci="kehadiran"></div>
                    <div class="up-alkel d-none" id="upAlkel"></div>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upPerekamCari">Perekam <small>tanda tangan · boleh lebih dari satu</small></label>
                    <div class="up-pilih" id="upPerekam" data-kunci="perekam"></div>
                </div>
            </fieldset>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    document.body.classList.add('up-aktif');
    const $h = $('#upHalaman');
    const BOLEH = $h.data('boleh') === 1;
    const data = @json($data);
    const KUNCI = data.kunci;
    const ALAMAT = '/urutan-pembicara/' + KUNCI;
    const KUNCI_ANTREAN = 'up-antrean-' + KUNCI;
    const st = { kepala: data.kepala, baris: data.baris, sisip: null, tersimpan: data.tersimpan, narasumber: data.narasumber, risalah: data.risalah };
    const esc = s => $('<div>').text(s ?? '').html();
    const kunciBaru = () => 'k' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    const jamKini = () => new Date().toTimeString().slice(0, 8);
    const dpdNama = new Map(data.dpd.map(a => [a.nama.toLowerCase(), a]));
    const cocokDpd = nama => dpdNama.get(String(nama || '').trim().toLowerCase()) || null;

    // ===================== Antrean simpan (tahan gangguan jaringan) =====================
    // Setiap perubahan masuk antrean (disalin ke localStorage), dikirim satu per satu.
    // Gagal karena jaringan/server -> dicoba lagi otomatis; data tidak hilang walau halaman ditutup.
    let antrean = [];
    try { antrean = JSON.parse(localStorage.getItem(KUNCI_ANTREAN) || '[]'); } catch (e) { antrean = []; }
    let jalan = false, jeda = 0, waktuSimpan = data.diperbarui ? new Date(data.diperbarui) : null;
    const simpanLokal = () => {
        try {
            localStorage.setItem(KUNCI_ANTREAN, JSON.stringify(antrean));
            // daftar dokumen yang antreannya belum terkirim (agar dokumen baru bisa dibuka lagi)
            const tertunda = JSON.parse(localStorage.getItem('up-tertunda') || '{}');
            antrean.length ? tertunda[KUNCI] = Date.now() : delete tertunda[KUNCI];
            localStorage.setItem('up-tertunda', JSON.stringify(tertunda));
        } catch (e) {}
    };
    const status = (jenis, teks) => {
        const ikon = { ok: 'mdi-check-circle-outline', simpan: 'mdi-loading mdi-spin', tunda: 'mdi-alert-circle-outline', baru: 'mdi-file-outline' }[jenis];
        $('#upStatus').attr('class', 'up-status ' + jenis).html(`<i class="mdi ${ikon}"></i> <span>${esc(teks)}</span>`);
        $('.up-unduh').toggleClass('disabled', !st.tersimpan || antrean.length > 0).attr('aria-disabled', !st.tersimpan || antrean.length > 0);
    };
    const statusTersimpan = () => st.tersimpan
        ? status('ok', waktuSimpan ? 'Tersimpan ' + waktuSimpan.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : 'Tersimpan')
        : status('baru', 'Belum ada isi');
    const tandaiTersimpan = () => {
        if (st.tersimpan) return;
        st.tersimpan = true;
        history.replaceState(null, '', ALAMAT); // dokumen baru kini punya alamat tetap
        $('#upSubjudul').text('Daftar urut pembicara');
    };
    function antre(op) {
        if (!op.otomatis) diubah = true; // perubahan oleh pengguna (bukan isian otomatis)
        if (op.jenis === 'kepala') antrean = antrean.filter(o => o.jenis !== 'kepala' || o.terkirim);
        if (op.jenis === 'urut') antrean = antrean.filter(o => o.jenis !== 'urut' || o.terkirim);
        if (op.jenis === 'baris') {
            const lama = antrean.find(o => o.jenis === 'baris' && o.data.kunci === op.data.kunci && !o.terkirim);
            if (lama) { lama.data = Object.assign({}, op.data, { setelah: lama.data.setelah, jam: lama.data.jam }); simpanLokal(); return proses(); }
        }
        antrean.push(op);
        simpanLokal();
        proses();
    }
    const tungguKosong = () => new Promise(r => { const t = setInterval(() => { if (!antrean.length && !jalan) { clearInterval(t); r(); } }, 150); });
    function proses() {
        if (jalan) return;
        if (!antrean.length) { statusTersimpan(); return; }
        jalan = true;
        status('simpan', antrean.length > 1 ? `Menyimpan ${antrean.length} perubahan…` : 'Menyimpan…');
        const op = antrean[0];
        op.terkirim = true;
        const alamat = { kepala: '/kepala', baris: '/baris', hapus: '/baris/hapus', urut: '/urutkan' }[op.jenis];
        axios.post(ALAMAT + alamat, op.data, { timeout: 15000 }).then(() => {
            antrean.shift(); simpanLokal(); jeda = 0; waktuSimpan = new Date(); tandaiTersimpan();
        }).catch(err => {
            const kode = err.response?.status;
            if (kode && kode >= 400 && kode < 500 && ![408, 419, 429].includes(kode)) {
                antrean.shift(); simpanLokal();
                Swal.fire({ icon: 'error', title: 'Perubahan ditolak', text: err.response?.data?.messages || err.response?.data?.message || 'Data tidak valid.', timer: 3500, showConfirmButton: false });
                if (st.tersimpan) muatUlang();
            } else {
                op.terkirim = false;
                jeda = Math.min((jeda || 1000) * 2, 15000);
                status('tunda', `${antrean.length} perubahan belum tersimpan, mencoba lagi…`);
                return new Promise(r => setTimeout(r, jeda));
            }
        }).finally(() => { jalan = false; if (antrean.length) proses(); else statusTersimpan(); });
    }
    window.addEventListener('online', proses);
    // ---- Konfirmasi meninggalkan halaman (selalu; membuka lagi butuh langkah tambahan) ----
    // Konfirmasi hanya bila ada isi yang dibuat pengguna: sudah ada pembicara, ada perubahan di sesi ini,
    // atau masih ada yang belum terkirim. Dokumen kosong / hanya hasil "Ambil dari risalah" tanpa perubahan: langsung pergi.
    let pergi = false, diubah = false;
    const perluKonfirmasi = () => !pergi && (antrean.length > 0 || st.baris.length > 0 || diubah);
    const keluar = url => { pergi = true; location.href = url; };
    window.addEventListener('beforeunload', e => { if (!perluKonfirmasi()) return; e.preventDefault(); e.returnValue = ''; });
    document.addEventListener('click', function(e) {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        if (a.target === '_blank' || a.hasAttribute('download') || a.classList.contains('disabled')) return;
        const href = a.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
        const url = new URL(a.href, location.href);
        if (url.pathname === location.pathname && url.search === location.search) return;
        if (!perluKonfirmasi()) { pergi = true; return; }
        e.preventDefault(); e.stopImmediatePropagation();
        const tertunda = antrean.length;
        Swal.fire({
            icon: tertunda ? 'warning' : 'question',
            title: 'Tinggalkan Daftar Urut Pembicara?',
            html: tertunda ? `Masih ada <b>${tertunda} perubahan</b> yang belum terkirim ke server. Perubahan tetap tersimpan di browser ini dan terkirim saat dokumen dibuka lagi.`
                : 'Semua perubahan sudah tersimpan. Dokumen bisa dibuka lagi dari <b>Dokumen sebelumnya</b>.',
            showCancelButton: true, confirmButtonText: 'Tinggalkan', cancelButtonText: 'Tetap di sini', reverseButtons: true, focusCancel: true
        }).then(r => r.isConfirmed && keluar(a.href));
    }, true);
    function terapkan(d) {
        st.kepala = d.kepala; st.baris = d.baris; st.narasumber = d.narasumber; st.risalah = d.risalah;
        data.alkel = d.alkel; if (d.dpd) data.dpd = d.dpd;
        saranDpd();
        if (d.tersimpan) st.tersimpan = true;
        isiKepala(); gambar();
    }
    const muatUlang = () => axios.get(ALAMAT + '/data').then(({ data: d }) => terapkan(d));
    $(document).on('click', '.up-unduh.disabled', e => e.preventDefault());

    // ===================== Daftar pembicara =====================
    // rekomendasi nama sekarang lewat popup (#upSaranPop); dipanggil ulang saat data berubah
    function saran() { if (sAktif) gambarSaran(); }
    function cepat() {
        if (!BOLEH) return;
        const urut = [...st.kepala.ketua.map(o => ({ ...o, ketua: true, pimpinan: true })), ...st.kepala.pimpinan.map(o => ({ ...o, pimpinan: true })), ...st.kepala.kehadiran];
        const unik = [];
        const lihat = new Set();
        urut.forEach(o => { const k = o.id ? 'i' + o.id : 'n' + o.nama.toLowerCase(); if (!lihat.has(k)) { lihat.add(k); unik.push(o); } });
        // banyak nama: tampilkan pimpinan + sebagian, sisanya lewat tombol "+N lainnya"
        const BATAS = 10;
        const tampil = st.cepatSemua || unik.length <= BATAS + 2 ? unik : unik.slice(0, BATAS);
        $('#upCepat').html(unik.length
            ? tampil.map((o, i) => `<button type="button" class="up-chip${o.pimpinan ? ' pimpinan' : ''}" data-i="${i}" title="Tambahkan ${esc(o.nama)}">${o.ketua ? '<i class="mdi mdi-gavel"></i>' : o.pimpinan ? '<i class="mdi mdi-star-outline"></i>' : ''}${esc(o.nama)}</button>`).join('')
              + (tampil.length < unik.length ? `<button type="button" class="up-chip lebih" id="upLebih">+${unik.length - tampil.length} lainnya</button>`
                : (st.cepatSemua && unik.length > BATAS + 2 ? '<button type="button" class="up-chip lebih" id="upLebih">Ringkas</button>' : ''))
            : '<span class="up-cepat-kosong"><i class="mdi mdi-lightbulb-on-outline"></i> Isi pimpinan & kehadiran di Kepala rapat agar namanya muncul di sini sebagai tombol sekali klik.</span>');
        $('#upCepat').data('orang', unik);
    }
    function gambar() {
        const $ol = $('#upBaris').empty();
        st.baris.forEach((b, i) => {
            const sisip = st.sisip === b.kunci;
            $ol.append(`<li class="up-baris${sisip ? ' sisip' : ''}" data-kunci="${esc(b.kunci)}" ${BOLEH ? 'draggable="true"' : ''}>
                <span class="up-no">${i + 1}.</span>
                ${BOLEH ? '<span class="up-grip" title="Seret untuk memindah" aria-hidden="true"><i class="mdi mdi-drag-vertical"></i></span>' : ''}
                <input type="text" class="up-nama-isi" value="${esc(b.nama)}" title="${esc(b.nama)}" data-saran="baris" maxlength="500" aria-label="Nama pembicara no. ${i + 1}" ${BOLEH ? '' : 'readonly'}>
                ${kunciBaris(b) === kunciKetua() ? '<span class="up-ketua-tag" title="Ketua rapat — dicetak (Ketua Rapat)"><i class="mdi mdi-gavel"></i> Ketua Rapat</span>' : ''}
                ${(() => { const t = tetapUntuk(kunciBaris(b)); return t ? `<span class="up-tetap" title="Keterangan untuk semua giliran ${esc(b.nama)}"><i class="mdi mdi-link-variant"></i> ${esc(t.keterangan)}${BOLEH ? '<button type="button" class="up-tetap-hapus" aria-label="Cabut keterangan tetap"><i class="mdi mdi-close"></i></button>' : ''}</span>` : ''; })()}
                <input type="text" class="up-ket-isi" value="${esc(b.keterangan || '')}" maxlength="255" placeholder="${BOLEH ? 'ket.' : ''}" aria-label="Keterangan no. ${i + 1}" ${BOLEH ? '' : 'readonly'}>
                <span class="up-jam" title="Jam dicatat">${b.jam ? esc(b.jam.replace(':', '.')) : ''}</span>
                ${BOLEH ? `<span class="up-aksi-baris">
                    <button type="button" class="up-ikon${kunciBaris(b) === kunciKetua() ? ' aktif' : ''}" data-aksi="ketua" title="${kunciBaris(b) === kunciKetua() ? 'Batalkan sebagai ketua rapat' : 'Jadikan ketua rapat'}" aria-label="Jadikan ketua rapat: ${esc(b.nama)}"><i class="mdi mdi-gavel"></i></button>
                    <button type="button" class="up-ikon" data-aksi="sisip" title="Sisipkan pembicara setelah baris ini" aria-label="Sisipkan setelah no. ${i + 1}"><i class="mdi mdi-table-row-plus-after"></i></button>
                    <button type="button" class="up-ikon hapus" data-aksi="hapus" title="Hapus" aria-label="Hapus no. ${i + 1}"><i class="mdi mdi-close"></i></button>
                </span>` : ''}
            </li>`);
        });
        $('#upHitung').text(st.baris.length);
        $('#upKosong').toggle(!st.baris.length);
        const acuan = st.baris.findIndex(b => b.kunci === st.sisip);
        $('#upSisip').toggleClass('d-none', acuan < 0).find('span').text(acuan >= 0 ? `Pembicara berikutnya disisipkan setelah no. ${acuan + 1}` : '');
        saran();
    }
    function tambah(nama, id, ket) {
        nama = String(nama || '').trim().replace(/\s+/g, ' ');
        if (!nama) return;
        const dpd = id ? { id } : cocokDpd(nama);
        ket = (ket || '').trim().replace(/\s+/g, ' ');
        const semua = ket && $('#upKetSemua').is(':checked');
        const b = { kunci: kunciBaru(), nama, anggota_dpd_id: dpd ? dpd.id : null, keterangan: semua ? null : (ket || null), jam: jamKini().slice(0, 5) };
        if (semua) {
            const k = kunciOrang(b.anggota_dpd_id, nama);
            st.kepala.keterangan_tetap = st.kepala.keterangan_tetap.filter(t => kunciOrang(t.id, t.nama) !== k);
            st.kepala.keterangan_tetap.push({ id: b.anggota_dpd_id, nama, keterangan: ket });
            $('#upKetSemua').prop('checked', false);
            simpanKepala(true);
        }
        const idx = st.baris.findIndex(x => x.kunci === st.sisip);
        const setelah = idx >= 0 ? st.sisip : (st.baris.length ? st.baris[st.baris.length - 1].kunci : null);
        idx >= 0 ? st.baris.splice(idx + 1, 0, b) : st.baris.push(b);
        if (idx >= 0) st.sisip = b.kunci;
        gambar();
        antre({ jenis: 'baris', data: { kunci: b.kunci, nama: b.nama, anggota_dpd_id: b.anggota_dpd_id, keterangan: b.keterangan, jam: jamKini(), setelah } });
        hadirkan(b.nama, b.anggota_dpd_id);
        const $baru = $(`#upBaris li[data-kunci="${b.kunci}"]`).addClass('baru');
        const g = document.getElementById('upGulir');
        if (idx < 0) g.scrollTo({ top: g.scrollHeight, behavior: 'smooth' });
        else if ($baru[0]) $baru[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
    // Pembicara otomatis tercatat hadir: Anggota DPD sebagai anggota, nama lain sebagai peserta (peran Narasumber).
    // Baris acara (RAPAT : SETUJU, INDONESIA RAYA, RAPAT DIBUKA PUKUL …) dilewati.
    const POLA_ACARA = /^(rapat|sidang|indonesia raya|lagu|menyanyikan|doa|hening cipta|skors|istirahat|pembukaan|penutupan|pembacaan|tanya jawab|diskusi|sesi|paparan|penjelasan|kesimpulan|persetujuan|penandatanganan|penyerahan|foto bersama|dilanjutkan|ditutup|dibuka|pukul|lain-lain|tepuk tangan|interupsi|off mic)\b/i;
    function teksAcara(nama) {
        const n = String(nama || '').trim();
        return !n || POLA_ACARA.test(n) || n.includes(':') || /\b\d{1,2}\.\d{2}\b/.test(n);
    }
    function hadirkan(nama, id) {
        if (!BOLEH) return;
        nama = String(nama || '').trim().replace(/\s+/g, ' ');
        const dpd = id ? (data.dpd.find(a => +a.id === +id) || { id, nama }) : cocokDpd(nama);
        const o = dpd ? { id: dpd.id, nama: dpd.nama } : (teksAcara(nama) ? null : { id: null, nama, peran: st.peranTerakhir || 'Narasumber' });
        if (!o || st.kepala.kehadiran.some(x => samaOrang(x, o))) return;
        st.kepala.kehadiran.push(o);
        gambarPilih('kehadiran'); cepat(); infoAlkel();
        simpanKepala(true);
    }
    const kirimUrut = () => antre({ jenis: 'urut', data: { kunci: st.baris.map(b => b.kunci) } });

    if (BOLEH) {
        const infoTetap = () => {
            const nama = $('#upNama').val().trim();
            const dpd = cocokDpd(nama);
            const t = nama && tetapUntuk(kunciOrang(dpd ? dpd.id : null, dpd ? dpd.nama : nama));
            $('#upKetTetapInfo').toggleClass('d-none', !t).html(t ? `<i class="mdi mdi-link-variant"></i> Keterangan tetap: <b>${esc(t.keterangan)}</b> ikut tercetak` : '');
        };
        $('#upNama').on('input change', infoTetap);
        $('#upTambah').on('submit', function(e) {
            e.preventDefault();
            tambah($('#upNama').val(), null, $('#upKet').val());
            $('#upNama').val('').trigger('focus');
            $('#upKet').val('');
        });
        $('#upCepat').on('click', '#upLebih', function(e) { e.stopImmediatePropagation(); st.cepatSemua = !st.cepatSemua; cepat(); });
        $('#upCepat').on('click', '.up-chip:not(#upLebih)', function() {
            const o = $('#upCepat').data('orang')[$(this).data('i')];
            tambah(o.nama, o.id, $('#upKet').val());
            $('#upKet').val('');
        });
        $('#upSisipBatal').on('click', () => { st.sisip = null; gambar(); });
        $('#upBaris').on('change', '.up-nama-isi, .up-ket-isi', function() {
            const $li = $(this).closest('li');
            const b = st.baris.find(x => x.kunci === $li.data('kunci'));
            if (!b) return;
            const nama = $li.find('.up-nama-isi').val().trim().replace(/\s+/g, ' ');
            if (!nama) { $li.find('.up-nama-isi').val(b.nama); return Swal.fire({ icon: 'info', title: 'Nama kosong', text: 'Gunakan tombol × untuk menghapus baris.', timer: 2500, showConfirmButton: false }); }
            const ketBaru = $li.find('.up-ket-isi').val().trim().replace(/\s+/g, ' ') || null;
            const ubahKet = $(this).hasClass('up-ket-isi') && ketBaru && ketBaru !== (b.keterangan || null);
            const kirim = () => {
                const dpd = cocokDpd(b.nama);
                b.anggota_dpd_id = dpd ? dpd.id : null;
                antre({ jenis: 'baris', data: { kunci: b.kunci, nama: b.nama, anggota_dpd_id: b.anggota_dpd_id, keterangan: b.keterangan } });
                hadirkan(b.nama, b.anggota_dpd_id);
                gambar();
            };
            b.nama = nama;
            if (!ubahKet) { b.keterangan = ketBaru; return kirim(); }
            // keterangan baru: untuk giliran ini saja, atau semua giliran orang ini (keterangan tetap)
            const n = st.baris.filter(x => kunciBaris(x) === kunciBaris(b)).length;
            Swal.fire({
                title: 'Terapkan keterangan', html: `<b>${esc(ketBaru)}</b> untuk <b>${esc(b.nama)}</b><br>`,
                icon: 'question', showDenyButton: true, showCancelButton: true,
                confirmButtonText: 'Ini Saja', denyButtonText: 'Semua', cancelButtonText: 'Batal',
                denyButtonColor: '#548f12'
            }).then(r => {
                if (r.isConfirmed) { b.keterangan = ketBaru; kirim(); }
                else if (r.isDenied) {
                    b.keterangan = null; // jadi keterangan tetap; keterangan khusus giliran lain tidak ditimpa
                    kirim();
                    const dpd = cocokDpd(b.nama);
                    setTetap(dpd ? dpd.id : null, dpd ? dpd.nama : b.nama, ketBaru);
                } else { $li.find('.up-ket-isi').val(b.keterangan || ''); }
            });
        });
        $('#upBaris').on('click', '.up-tetap-hapus', function() {
            const b = st.baris.find(x => x.kunci === $(this).closest('li').data('kunci'));
            const t = b && tetapUntuk(kunciBaris(b));
            if (!t) return;
            Swal.fire({ title: 'Cabut keterangan tetap?', html: `<b>${esc(t.keterangan)}</b> dihapus dari semua giliran <b>${esc(b.nama)}</b>. Keterangan khusus tiap giliran tetap ada.`,
                icon: 'warning', showCancelButton: true, confirmButtonText: 'Cabut', cancelButtonText: 'Batal', reverseButtons: true })
                .then(r => r.isConfirmed && setTetap(t.id, t.nama, ''));
        });
        $('#upBaris').on('keydown', 'input', function(e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } });
        $('#upBaris').on('click', '.up-ikon', function() {
            const kunci = $(this).closest('li').data('kunci');
            const i = st.baris.findIndex(x => x.kunci === kunci);
            const aksi = $(this).data('aksi');
            if (aksi === 'sisip') { st.sisip = st.sisip === kunci ? null : kunci; gambar(); $('#upNama').trigger('focus'); return; }
            if (aksi === 'ketua') {
                const b = st.baris[i];
                if (kunciBaris(b) === kunciKetua()) return jadikanKetua(null);
                const dpd = b.anggota_dpd_id ? (data.dpd.find(a => +a.id === +b.anggota_dpd_id) || { id: b.anggota_dpd_id, nama: b.nama }) : cocokDpd(b.nama);
                return jadikanKetua(dpd ? { id: dpd.id, nama: dpd.nama } : { id: null, nama: b.nama });
            }
            if (aksi === 'hapus') {
                const b = st.baris[i];
                return Swal.fire({ title: `Hapus no. ${i + 1}?`, text: b.nama, icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', reverseButtons: true })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        st.baris.splice(st.baris.findIndex(x => x.kunci === kunci), 1);
                        if (st.sisip === kunci) st.sisip = null;
                        gambar();
                        antre({ jenis: 'hapus', data: { kunci } });
                    });
            }
            const j = aksi === 'naik' ? i - 1 : i + 1;
            if (j < 0 || j >= st.baris.length) return;
            [st.baris[i], st.baris[j]] = [st.baris[j], st.baris[i]];
            gambar();
            $(`#upBaris li[data-kunci="${kunci}"] [data-aksi="${aksi}"]`).trigger('focus');
            kirimUrut();
        });
        // Seret untuk memindah
        let seret = null;
        $('#upBaris').on('dragstart', 'li', function(e) {
            if ($(e.target).is('input')) return e.preventDefault();
            seret = $(this).data('kunci'); this.classList.add('diseret');
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            e.originalEvent.dataTransfer.setData('text/plain', seret);
        }).on('dragend', 'li', function() { this.classList.remove('diseret'); $('#upBaris li').removeClass('tuju-atas tuju-bawah'); seret = null; })
          .on('dragover', 'li', function(e) {
              if (!seret) return;
              e.preventDefault();
              const r = this.getBoundingClientRect();
              const atas = e.originalEvent.clientY < r.top + r.height / 2;
              $('#upBaris li').removeClass('tuju-atas tuju-bawah');
              this.classList.add(atas ? 'tuju-atas' : 'tuju-bawah');
          })
          .on('drop', 'li', function(e) {
              e.preventDefault();
              const target = $(this).data('kunci');
              const atas = this.classList.contains('tuju-atas');
              if (!seret || seret === target) return;
              const dari = st.baris.findIndex(x => x.kunci === seret);
              const [b] = st.baris.splice(dari, 1);
              const ke = st.baris.findIndex(x => x.kunci === target) + (atas ? 0 : 1);
              st.baris.splice(ke, 0, b);
              gambar();
              kirimUrut();
          });
    }

    // ===================== Rekomendasi nama =====================
    // Tanpa ketikan: hanya anggota alkel penyelenggara (+ hadir/narasumber untuk pembicara).
    // Saat mengetik (≥2 huruf): ditambah Anggota DPD lain yang cocok, jadi nama di luar alkel tetap bisa dipilih.
    const $saranPop = $('<div class="up-saran" id="upSaranPop" role="listbox" hidden></div>').appendTo('body');
    let sAktif = null; // { inp, item: [], idx }
    const teksCari = a => `${a.nama} ${a.provinsi || ''} ${a.no_anggota || ''}`.toLowerCase();
    const cocokQ = (teks, q) => q.split(/\s+/).every(t => teks.includes(t));
    const sudahHadir = o => [...st.kepala.pimpinan, ...st.kepala.kehadiran].some(x => samaOrang(x, o));
    function kumpulSaran(inp) {
        const mode = inp.dataset.saran;
        const q = inp.value.trim().toLowerCase().replace(/\s+/g, ' ');
        const al = data.alkel;
        const terkait = new Set((al?.anggota || []).map(a => +a.id));
        const sudah = mode === 'pimpinan' ? st.kepala.pimpinan : mode === 'kehadiran' ? st.kepala.kehadiran : mode === 'perekam' ? (st.kepala.perekam || []) : mode === 'ketua' ? st.kepala.ketua : [];
        const dipakai = o => sudah.some(x => samaOrang(x, o));
        if (mode === 'perekam') {
            const isi = data.pegawai.filter(p => !dipakai(p) && (!q || p.nama.toLowerCase().includes(q))).map(p => ({ ...p, pegawai: true }));
            return { grup: isi.length ? [{ judul: 'Pegawai Risalah', isi }] : [], q, adaAlkel: false, pegawai: true };
        }
        const dpd = id => data.dpd.find(a => +a.id === +id);
        const grup = [];
        const untukPembicara = mode === 'pembicara' || mode === 'baris';
        // pembicara: semua yang hadir (anggota & peserta lain) selalu di urutan teratas
        const hadir = untukPembicara || mode === 'ketua' ? [...st.kepala.ketua, ...st.kepala.pimpinan, ...st.kepala.kehadiran].filter((o, i, arr) => arr.findIndex(x => samaOrang(x, o)) === i) : [];
        if (hadir.length) {
            const isi = hadir.map(o => (o.id && dpd(o.id)) || { id: o.id, nama: o.nama, alkel: [], peran: o.peran || 'Narasumber' })
                .filter(a => !dipakai(a) && (!q || cocokQ(teksCari(a), q)));
            if (isi.length) grup.push({ judul: 'Hadir di rapat ini', isi });
        }
        const sudahDiAtas = o => hadir.some(x => samaOrang(x, o));
        if (al) {
            const isi = al.anggota.map(x => ({ ...(dpd(x.id) || { id: x.id, nama: x.nama, alkel: [] }), jabatan: x.jabatan }))
                .filter(a => !dipakai(a) && !sudahDiAtas(a) && (!q || cocokQ(teksCari(a), q)));
            if (isi.length) grup.push({ judul: `Anggota ${al.label}${untukPembicara && hadir.length ? ' lainnya' : ''} · TS ${al.tahun_sidang}`, isi });
        }
        if (q.length >= 2) {
            const isi = data.dpd.filter(a => !terkait.has(+a.id) && !dipakai(a) && !sudahDiAtas(a) && cocokQ(teksCari(a), q)).slice(0, 8);
            if (isi.length) grup.push({ judul: al ? 'Anggota DPD lainnya' : 'Anggota DPD', isi });
        }
        if (untukPembicara) {
            const nama = [...new Set([...(st.narasumber || []), ...st.baris.filter(b => !b.anggota_dpd_id).map(b => b.nama)])]
                .filter(n => !teksAcara(n) && !sudahDiAtas({ nama: n }) && (!q || n.toLowerCase().includes(q))).slice(0, 5);
            if (nama.length) grup.push({ judul: 'Narasumber', isi: nama.map(n => ({ id: null, nama: n, narasumber: true })) });
        }
        return { grup, q, adaAlkel: !!al };
    }
    function gambarSaran() {
        if (!sAktif) return;
        const { grup, q, adaAlkel, pegawai } = kumpulSaran(sAktif.inp);
        const al = data.alkel;
        sAktif.item = grup.flatMap(g => g.isi);
        if (sAktif.idx >= sAktif.item.length) sAktif.idx = sAktif.item.length - 1;
        let n = 0;
        const baris = a => {
            const i = n++;
            const tag = a.pegawai ? '<em>Pegawai Risalah</em>' : a.narasumber ? '<em>Narasumber</em>' : a.peran ? `<em>${esc(a.peran)}</em>`
                : (a.alkel || []).length ? a.alkel.map(k => `<em class="${al && +k.id === +al.id ? 'terkait' : ''}">${esc(k.label)}${k.jabatan && k.jabatan !== 'Anggota' ? ' · ' + esc(k.jabatan) : ''}</em>`).join('')
                : '<em>Anggota DPD</em>';
            const ketua = !a.pegawai && st.kepala.ketua[0] && samaOrang(st.kepala.ketua[0], a) ? '<i class="up-saran-hadir ketua">Ketua Rapat</i>' : '';
            const hadir = ketua || ((sAktif.inp.dataset.saran === 'pembicara' || sAktif.inp.dataset.saran === 'baris') && !a.narasumber && sudahHadir(a) ? '<i class="up-saran-hadir">hadir</i>' : '');
            return `<button type="button" class="up-saran-item${i === sAktif.idx ? ' aktif' : ''}" data-i="${i}" role="option">
                <span class="up-saran-nama"><b>${esc(a.nama)}</b>${a.provinsi ? ` <span>(${esc(a.provinsi)})</span>` : ''}${hadir}</span>
                <span class="up-saran-alkel">${tag}</span></button>`;
        };
        const kaki = pegawai ? (q && !sAktif.item.length ? 'Bukan pegawai terdaftar — Enter untuk memakai nama yang diketik' : 'Pilih pegawai, atau ketik nama lalu Enter')
            : !q ? (adaAlkel ? 'Ketik nama untuk mencari anggota di luar ' + esc(al.label) : 'Ketik nama untuk mencari Anggota DPD')
            : (sAktif.item.length ? '↑↓ pilih · Enter tambahkan · Esc ketik bebas' : 'Tidak ada yang cocok — Enter untuk memakai nama yang diketik');
        $saranPop.html(grup.map(g => `<div class="up-saran-judul">${esc(g.judul)}</div>${g.isi.map(baris).join('')}`).join('') + `<div class="up-saran-kaki">${kaki}</div>`);
        posisiSaran();
        const akt = $saranPop.find('.aktif')[0];
        if (akt) akt.scrollIntoView({ block: 'nearest' });
    }
    function posisiSaran() {
        if (!sAktif) return;
        const r = sAktif.inp.getBoundingClientRect(), p = $saranPop[0];
        if (!r.width) return tutupSaran();
        const w = Math.max(r.width, 340);
        p.style.width = w + 'px';
        p.style.left = Math.max(8, Math.min(r.left, innerWidth - w - 8)) + 'px';
        const bawah = innerHeight - r.bottom, tinggi = Math.min(p.scrollHeight, 360);
        p.style.maxHeight = Math.max(160, Math.min(360, (bawah < tinggi + 12 && r.top > bawah) ? r.top - 16 : bawah - 16)) + 'px';
        p.style.top = ((bawah < tinggi + 12 && r.top > bawah) ? r.top - Math.min(tinggi, parseFloat(p.style.maxHeight)) - 6 : r.bottom + 6) + 'px';
    }
    function bukaSaran(inp) {
        if (!BOLEH || inp.readOnly) return;
        sAktif = { inp, item: [], idx: -1 };
        $saranPop.prop('hidden', false);
        gambarSaran();
    }
    function tutupSaran() { sAktif = null; $saranPop.prop('hidden', true).empty(); }
    function pilihSaran(i) {
        const a = sAktif?.item[i];
        if (!a) return;
        const inp = sAktif.inp, mode = inp.dataset.saran;
        tutupSaran();
        if (mode === 'pembicara') {
            tambah(a.nama, a.id || null, $('#upKet').val());
            $('#upNama').val('').trigger('focus');
            $('#upKet').val('');
            bukaSaran($('#upNama')[0]);
        } else if (mode === 'baris') {
            inp.value = a.nama;
            $(inp).trigger('change');
        } else {
            inp.value = a.nama;
            $(inp).trigger($.Event('keydown', { key: 'Enter' }));
        }
    }
    if (BOLEH) {
        $(document).on('focusin', 'input[data-saran]', function() { bukaSaran(this); })
            .on('input', 'input[data-saran]', function() {
                if (!sAktif || sAktif.inp !== this) return bukaSaran(this);
                sAktif.idx = this.value.trim() ? 0 : -1;
                gambarSaran();
            })
            .on('focusout', 'input[data-saran]', function() { setTimeout(() => { if (sAktif && sAktif.inp === this && document.activeElement !== this) tutupSaran(); }, 120); });
        $saranPop.on('mousedown', e => e.preventDefault()).on('click', '.up-saran-item', function() { pilihSaran(+$(this).data('i')); });
        // ditangkap lebih dulu (capture) supaya Enter memilih saran, bukan langsung menambah teks ketikan
        document.addEventListener('keydown', function(e) {
            if (!sAktif || e.target !== sAktif.inp) return;
            const n = sAktif.item.length;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                if (!n) return;
                e.preventDefault();
                sAktif.idx = (sAktif.idx + (e.key === 'ArrowDown' ? 1 : -1) + n) % n;
                gambarSaran();
            } else if (e.key === 'Enter' && sAktif.idx >= 0 && n) {
                e.preventDefault(); e.stopImmediatePropagation();
                pilihSaran(sAktif.idx);
            } else if (e.key === 'Escape') {
                sAktif.idx = -1; $saranPop.prop('hidden', true);
                sAktif = null;
                e.stopPropagation();
            }
        }, true);
        $(window).on('resize', posisiSaran);
        document.addEventListener('scroll', e => { if (sAktif && !$saranPop[0].contains(e.target)) posisiSaran(); }, true);
    }

    // ===================== Kepala rapat =====================
    const ISI_PILIH = { ketua: '#upKetua', pimpinan: '#upPimpinan', kehadiran: '#upKehadiran', perekam: '#upPerekam' };
    const ID_CARI = { ketua: 'upKetuaCari', pimpinan: 'upPimpinanCari', kehadiran: 'upKehadiranCari', perekam: 'upPerekamCari' };
    const PETUNJUK = { ketua: 'Ketik nama ketua rapat, Enter…', pimpinan: 'Ketik nama anggota, Enter…', kehadiran: 'Ketik nama anggota / peserta lain, Enter…', perekam: 'Ketik nama pegawai, Enter…' };
    // peserta di luar Anggota DPD (diketik manual) punya peran: Narasumber, Anggota DPR RI, …
    const luarDpd = o => !o.id;
    function gambarPilih(kunci) {
        const daftar = st.kepala[kunci] || [];
        const peran = o => kunci === 'kehadiran' && luarDpd(o)
            ? (BOLEH ? `<button type="button" class="up-peran" data-peran="${daftar.indexOf(o)}" title="Ubah peran">${esc(o.peran || 'Narasumber')} <i class="mdi mdi-chevron-down"></i></button>` : `<em class="up-peran">${esc(o.peran || 'Narasumber')}</em>`)
            : '';
        $(ISI_PILIH[kunci]).html(`<ol class="up-pilih-isi">${daftar.map((o, i) => `<li class="${peran(o) ? 'luar' : ''}"><span>${esc(o.nama)}</span>${peran(o)}${BOLEH ? `<button type="button" data-i="${i}" aria-label="Hapus ${esc(o.nama)}"><i class="mdi mdi-close"></i></button>` : ''}</li>`).join('') || (BOLEH ? '' : '<li class="kosong">-</li>')}</ol>
            ${BOLEH && !(kunci === 'ketua' && daftar.length) ? `<input type="text" id="${ID_CARI[kunci]}" data-saran="${kunci}" autocomplete="off" placeholder="${PETUNJUK[kunci]}" maxlength="255">` : ''}`);
        if (kunci === 'kehadiran') {
            const luar = daftar.filter(luarDpd).length;
            $('#upHadirHitung').text(daftar.length ? `${daftar.length - luar} anggota${luar ? ' · ' + luar + ' peserta lain' : ''}` : '');
        }
    }
    const gambarSemuaPilih = () => { gambarPilih('ketua'); gambarPilih('pimpinan'); gambarPilih('kehadiran'); gambarPilih('perekam'); };

    // ---- Ketua rapat & keterangan tetap (berlaku untuk semua giliran orang yang sama di dokumen ini) ----
    const kunciOrang = (id, nama) => id ? 'id' + id : 'n' + String(nama || '').trim().replace(/\s+/g, ' ').toLowerCase();
    const kunciBaris = b => kunciOrang(b.anggota_dpd_id, b.nama);
    const kunciKetua = () => { const k = st.kepala.ketua[0]; return k ? kunciOrang(k.id, k.nama) : null; };
    const tetapUntuk = k => st.kepala.keterangan_tetap.find(t => kunciOrang(t.id, t.nama) === k);
    function setTetap(id, nama, ket) {
        const k = kunciOrang(id, nama);
        st.kepala.keterangan_tetap = st.kepala.keterangan_tetap.filter(t => kunciOrang(t.id, t.nama) !== k);
        ket = String(ket || '').trim().replace(/\s+/g, ' ');
        if (ket) st.kepala.keterangan_tetap.push({ id: id || null, nama, keterangan: ket });
        gambar();
        simpanKepala(true);
    }
    function jadikanKetua(o) {
        st.kepala.ketua = o ? [{ id: o.id || null, nama: o.nama }] : [];
        if (o && !st.kepala.kehadiran.some(x => samaOrang(x, o))) st.kepala.kehadiran.push(o.id ? { id: o.id, nama: o.nama } : { id: null, nama: o.nama, peran: st.peranTerakhir || 'Narasumber' });
        gambarSemuaPilih(); gambar(); cepat(); infoAlkel();
        simpanKepala(true);
    }
    function isiKepala() {
        const k = st.kepala;
        $('.up-form [data-k]').each(function() { $(this).val(k[$(this).data('k')] || ''); });
        $(`input[name="upSifat"][value="${k.sifat_rapat || 'Terbuka'}"]`).prop('checked', true);
        if (!Array.isArray(k.perekam)) k.perekam = k.perekam ? [{ id: null, nama: String(k.perekam) }] : [];
        k.ketua = k.ketua_rapat ? [k.ketua_rapat] : (Array.isArray(k.ketua) ? k.ketua : []);
        if (!Array.isArray(k.keterangan_tetap)) k.keterangan_tetap = [];
        $('#upJudul').text(k.nama_rapat || 'Daftar Urut Pembicara');
        $('#upTautan').html(st.risalah
            ? `<i class="mdi mdi-link-variant"></i> Terhubung ke risalah: <b>${esc(st.risalah.label)}</b>`
            : '<i class="mdi mdi-link-variant-off"></i> Tidak terhubung ke risalah');
        gambarSemuaPilih(); cepat(); saran(); infoAlkel(); masaOtomatis(false);
    }
    function saranDpd() { if (sAktif) gambarSaran(); }
    // Ringkasan alkel penyelenggara + tombol isi pimpinan / tandai semua hadir
    const samaOrang = (a, b) => (a.id && b.id && +a.id === +b.id) || a.nama.toLowerCase() === b.nama.toLowerCase();
    function infoAlkel() {
        const al = data.alkel;
        if (!al) return $('#upAlkel').addClass('d-none').empty();
        const pimp = al.anggota.filter(a => a.jabatan !== 'Anggota');
        const belumHadir = al.anggota.filter(a => !st.kepala.kehadiran.some(o => samaOrang(o, a))).length;
        const tombol = !BOLEH ? '' :
            (pimp.length && !st.kepala.pimpinan.length ? `<button type="button" data-aksi="pimpinan"><i class="mdi mdi-star-outline"></i> Isi pimpinan ${esc(al.label)}</button>` : '') +
            (belumHadir ? `<button type="button" data-aksi="hadir"><i class="mdi mdi-account-multiple-check-outline"></i> Tandai ${belumHadir === al.anggota.length ? 'semua' : belumHadir} anggota hadir</button>` : '');
        $('#upAlkel').removeClass('d-none').html(`<span><i class="mdi mdi-sitemap-outline"></i> ${esc(al.nama)} · TS ${esc(al.tahun_sidang)} · ${al.anggota.length} anggota</span>${tombol ? `<span class="up-alkel-aksi">${tombol}</span>` : ''}`);
    }
    // ---- Masa & tahun sidang otomatis dari tanggal rapat (dokumen tanpa risalah) ----
    // Isian ditimpa hanya bila kosong atau masih sama dengan hasil otomatis sebelumnya.
    let masaAuto = null;
    function masaOtomatis(dariUbah) {
        const tgl = $('#upTgl').val();
        if (!BOLEH || st.risalah || !tgl) { $('#upMasaKet').addClass('d-none'); return; }
        if (!dariUbah && masaAuto && masaAuto.tgl === tgl) return;
        const lama = masaAuto;
        axios.get('/urutan-pembicara/masa', { params: { tgl } }).then(({ data: d }) => {
            if ($('#upTgl').val() !== tgl || st.risalah) return;
            let ubah = false;
            const kolom = (sel, baru, sebelum) => {
                const kini = ($(sel).val() || '').trim();
                if (!kini || (sebelum && kini === sebelum)) {
                    if ((baru || '') !== kini) { $(sel).val(baru || ''); ubah = true; }
                }
                return ($(sel).val() || '') === (baru || '') && !!baru;
            };
            const a = kolom('#upTahun', d.tahun, lama?.tahun), b = kolom('#upMasa', d.masa, lama?.masa);
            masaAuto = { tgl, masa: d.masa, tahun: d.tahun };
            $('#upMasaKet').toggleClass('d-none', !(a || b));
            if (ubah) simpanKepala(true, true);
        }).catch(() => {});
    }

    let tundaKepala;
    function simpanKepala(segera, otomatis) {
        clearTimeout(tundaKepala);
        const kirim = () => {
            const isi = {};
            $('.up-form [data-k]').each(function() { isi[$(this).data('k')] = ($(this).val() || '').trim(); st.kepala[$(this).data('k')] = isi[$(this).data('k')]; });
            isi.sifat_rapat = $('input[name="upSifat"]:checked').val() || 'Terbuka';
            isi.pimpinan = st.kepala.pimpinan.map(o => o.id ? String(o.id) : 'nama:' + o.nama);
            isi.kehadiran = st.kepala.kehadiran.map(o => o.id ? { id: o.id, nama: o.nama } : { id: null, nama: o.nama, peran: o.peran || 'Narasumber' });
            isi.perekam = (st.kepala.perekam || []).map(o => ({ id: o.id || null, nama: o.nama }));
            isi.ketua_rapat = st.kepala.ketua[0] ? { id: st.kepala.ketua[0].id || null, nama: st.kepala.ketua[0].nama } : null;
            isi.keterangan_tetap = st.kepala.keterangan_tetap;
            $('#upJudul').text(isi.nama_rapat || 'Daftar Urut Pembicara');
            antre({ jenis: 'kepala', data: isi, otomatis: !!otomatis });
        };
        segera ? kirim() : (tundaKepala = setTimeout(kirim, 700));
    }
    if (BOLEH) {
        saranDpd();
        $('#upAlkel').on('click', 'button[data-aksi]', function() {
            const al = data.alkel; if (!al) return;
            const masuk = (daftar, a) => { if (!daftar.some(o => samaOrang(o, a))) daftar.push({ id: a.id, nama: a.nama }); };
            if ($(this).data('aksi') === 'pimpinan') al.anggota.filter(a => a.jabatan !== 'Anggota').forEach(a => { masuk(st.kepala.pimpinan, a); masuk(st.kepala.kehadiran, a); });
            else al.anggota.forEach(a => masuk(st.kepala.kehadiran, a));
            gambarSemuaPilih(); cepat(); saran(); infoAlkel();
            simpanKepala(true);
        });
        $('.up-form').on('input', 'input[data-k], textarea[data-k]', () => simpanKepala(false))
            .on('change', 'input[data-k], textarea[data-k], input[name="upSifat"]', () => simpanKepala(true));
        $('#upTgl').on('change', function() {
            axios.get('/urutan-pembicara/narasumber', { params: { tgl: this.value } }).then(({ data: d }) => { st.narasumber = d; saran(); }).catch(() => {});
            masaOtomatis(true);
        });
        $('.up-pilih').on('keydown', 'input', function(e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const kunci = $(this).closest('.up-pilih').data('kunci');
            const nama = this.value.trim().replace(/\s+/g, ' ');
            if (!nama) return;
            let o;
            if (kunci === 'perekam') {
                const p = data.pegawai.find(x => x.nama.toLowerCase() === nama.toLowerCase());
                o = p ? { id: p.id, nama: p.nama } : { id: null, nama };
            } else {
                const dpd = cocokDpd(nama);
                o = dpd ? { id: dpd.id, nama: dpd.nama } : { id: null, nama, peran: st.peranTerakhir || 'Narasumber' };
            }
            const sama = x => (o.id && x.id === o.id) || x.nama.toLowerCase() === o.nama.toLowerCase();
            st.kepala[kunci] = st.kepala[kunci] || [];
            if (kunci === 'ketua') { this.value = ''; return jadikanKetua(o); }
            if (!st.kepala[kunci].some(sama)) st.kepala[kunci].push(kunci === 'kehadiran' || o.id ? o : { id: null, nama: o.nama });
            if (kunci === 'pimpinan' && !st.kepala.kehadiran.some(sama)) st.kepala.kehadiran.push(o);
            const id = this.id;
            gambarSemuaPilih(); cepat(); saran(); infoAlkel();
            $('#' + id).trigger('focus');
            simpanKepala(true);
        }).on('click', 'button[data-i]', function() {
            const kunci = $(this).closest('.up-pilih').data('kunci');
            st.kepala[kunci].splice($(this).data('i'), 1);
            gambarPilih(kunci); cepat(); saran(); infoAlkel();
            if (kunci === 'ketua') { gambar(); setTimeout(() => $('#upKetuaCari').trigger('focus'), 0); }
            simpanKepala(true);
        }).on('click', '.up-peran', function() {
            // peran peserta non-anggota DPD: pilih dari daftar atau ketik sendiri
            const o = st.kepala.kehadiran[$(this).data('peran')];
            if (!o) return;
            if (!$('#upPeranDaftar').length) $('body').append(`<datalist id="upPeranDaftar">${data.peran.map(p => `<option value="${esc(p)}">`).join('')}</datalist>`);
            Swal.fire({
                title: 'Peran peserta', html: `<b>${esc(o.nama)}</b><br><small>Pilih dari daftar atau ketik sendiri, mis. Anggota DPR RI, Kementerian Dalam Negeri.</small>`,
                input: 'text', inputValue: o.peran || 'Narasumber', inputAttributes: { list: 'upPeranDaftar', maxlength: 60, autocomplete: 'off' },
                showCancelButton: true, confirmButtonText: 'Simpan', cancelButtonText: 'Batal', reverseButtons: true,
                inputValidator: v => !String(v || '').trim() && 'Peran tidak boleh kosong.',
                didOpen: () => { const i = Swal.getInput(); i.select(); }
            }).then(r => {
                if (!r.isConfirmed || !String(r.value || '').trim()) return;
                o.peran = String(r.value).trim().replace(/\s+/g, ' ').slice(0, 60);
                st.peranTerakhir = o.peran;
                gambarPilih('kehadiran');
                simpanKepala(true);
            });
        });

        // ----- Ambil dari risalah -----
        const muatRapat = () => {
            const q = $('#upAmbilQ').val().trim();
            $('#upAmbilDaftar').html('<li class="up-ambil-info"><i class="mdi mdi-loading mdi-spin"></i> Memuat…</li>');
            axios.get('/urutan-pembicara/rapat', { params: { q, tgl: $('#upAmbilTgl').val() } }).then(({ data: d }) => {
                $('#upAmbilDaftar').html(d.length ? d.map(r => `<li><button type="button" class="up-ambil-item" data-id="${r.id}" data-dok="${esc(r.dokumen || '')}">
                    <span class="up-ambil-jam">${esc(r.jam)}</span>
                    <span class="up-ambil-isi"><b>${esc(r.rapat)} · ${esc(r.unit)}</b><small>${esc(r.tgl)} · ${esc(r.tempat)}${r.perekam ? ' · ' + esc(r.perekam) : ''}</small></span>
                    ${r.dokumen ? (r.dokumen === KUNCI ? '<span class="up-ambil-tanda ini">terhubung</span>' : '<span class="up-ambil-tanda">sudah ada dokumen</span>') : ''}
                </button></li>`).join('') : `<li class="up-ambil-info">${q ? 'Tidak ada rapat yang cocok.' : 'Tidak ada rapat pada tanggal ini.'}</li>`);
            }).catch(() => $('#upAmbilDaftar').html('<li class="up-ambil-info">Gagal memuat daftar rapat.</li>'));
        };
        let tundaCari;
        $('#upAmbilBtn').on('click', function() {
            const buka = $('#upAmbil').hasClass('d-none');
            $('#upAmbil').toggleClass('d-none', !buka);
            $(this).attr('aria-expanded', buka);
            if (buka) { muatRapat(); $('#upAmbilQ').trigger('focus'); }
        });
        $('#upAmbilTgl').on('change', muatRapat);
        $('#upAmbilQ').on('input', () => { clearTimeout(tundaCari); tundaCari = setTimeout(muatRapat, 300); });
        $('#upAmbilDaftar').on('click', '.up-ambil-item', function() {
            const id = $(this).data('id');
            const dok = String($(this).data('dok') || '');
            if (dok && dok !== KUNCI) {
                return Swal.fire({ icon: 'info', title: 'Rapat ini sudah punya dokumen', text: 'Buka dokumen yang sudah ada?', showCancelButton: true, confirmButtonText: 'Buka', cancelButtonText: 'Batal', reverseButtons: true })
                    .then(r => r.isConfirmed && keluar('/urutan-pembicara/' + dok));
            }
            const isiAda = ['nama_rapat', 'tempat', 'acara'].some(k => st.kepala[k]);
            const lanjut = isiAda && !st.risalah ? Swal.fire({ icon: 'question', title: 'Timpa kepala rapat?', text: 'Nama rapat, tanggal, tempat, jenis, masa sidang, jam mulai, acara, dan perekam diganti dengan data risalah. Pimpinan, kehadiran, dan sekretaris tetap.', showCancelButton: true, confirmButtonText: 'Ambil', cancelButtonText: 'Batal', reverseButtons: true }).then(r => r.isConfirmed) : Promise.resolve(true);
            lanjut.then(ok => {
                if (!ok) return;
                status('simpan', 'Mengambil data risalah…');
                tungguKosong().then(() => axios.post(ALAMAT + '/ambil-risalah', { risalah_id: id }))
                    .then(({ data: d }) => {
                        waktuSimpan = new Date(); tandaiTersimpan(); terapkan(d); statusTersimpan();
                        $('#upAmbil').addClass('d-none'); $('#upAmbilBtn').attr('aria-expanded', false);
                        Swal.fire({ icon: 'success', title: 'Kepala rapat terisi', text: 'Data diambil dari risalah. Periksa & lengkapi pimpinan serta kehadiran.', timer: 2200, showConfirmButton: false });
                    })
                    .catch(err => {
                        statusTersimpan();
                        if (err.response?.status === 409 && err.response.data.dokumen) {
                            return Swal.fire({ icon: 'info', title: 'Rapat ini sudah punya dokumen', text: 'Buka dokumen yang sudah ada?', showCancelButton: true, confirmButtonText: 'Buka', cancelButtonText: 'Batal' })
                                .then(r => r.isConfirmed && keluar('/urutan-pembicara/' + err.response.data.dokumen));
                        }
                        Swal.fire({ icon: 'error', title: 'Gagal', text: err.response?.data?.messages || err.response?.data?.message || 'Data risalah tidak dapat diambil.' });
                    });
            });
        });

        $('#upHapusDok').on('click', function() {
            Swal.fire({ icon: 'warning', title: 'Hapus dokumen ini?', text: 'Dokumen dipindah ke Data Terhapus dan masih bisa dipulihkan admin.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', reverseButtons: true })
                .then(r => {
                    if (!r.isConfirmed) return;
                    antrean = []; simpanLokal();
                    (st.tersimpan ? axios.post(ALAMAT + '/hapus') : Promise.resolve()).then(() => { keluar('/urutan-pembicara/dokumen'); })
                        .catch(err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.response?.data?.message || 'Dokumen tidak dapat dihapus.' }));
                });
        });
    }

    // ---- Tinggi kartu pembicara mengikuti kartu Header Rapat; daftar di dalamnya bisa di-scroll ----
    const kepalaEl = document.querySelector('.up-kepala'), catatEl = document.querySelector('.up-catat');
    const aturTinggi = () => {
        if (window.matchMedia('(max-width: 1199.98px)').matches) { catatEl.style.maxHeight = ''; return; }
        catatEl.style.maxHeight = Math.max(kepalaEl.offsetHeight, 560) + 'px';
    };
    if (window.ResizeObserver) new ResizeObserver(aturTinggi).observe(kepalaEl);
    $(window).on('resize', aturTinggi);

    isiKepala();
    gambar();
    aturTinggi();
    requestAnimationFrame(() => { const g = document.getElementById('upGulir'); g.scrollTop = g.scrollHeight; });
    if (antrean.length) {
        antrean.forEach(o => o.terkirim = false);
        status('tunda', `${antrean.length} perubahan dari sesi sebelumnya sedang dikirim…`);
        proses();
        tungguKosong().then(() => muatUlang());
    } else {
        statusTersimpan();
    }
    if (BOLEH) setTimeout(() => $(st.tersimpan ? '#upNama' : '#upNamaRapat').trigger('focus'), 200);
})();
</script>
@endpush
