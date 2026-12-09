@extends('layout.master')
@section('Pembicara', 'active')
@section('title', 'Urutan Pembicara · ' . $r->rapat)
@section('content')
<div class="content-wrapper up-halaman" id="upHalaman" data-id="{{ $r->id }}" data-boleh="{{ $boleh ? 1 : 0 }}">
    {{-- Kepala halaman --}}
    <div class="up-atas">
        <a href="/urutan-pembicara?tgl={{ \Carbon\Carbon::parse($r->tgl)->toDateString() }}" class="up-kembali"><i class="mdi mdi-arrow-left"></i> Daftar rapat</a>
        <div class="up-atas-baris">
            <div class="up-atas-judul">
                <small>{{ $kepala['hari_tanggal'] }} · {{ substr((string) $r->jam, 0, 5) }} · {{ $r->tempat }}</small>
                <h1>{{ $kepala['nama_rapat'] }}</h1>
            </div>
            <div class="up-atas-aksi">
                <span class="up-status" id="upStatus" role="status" aria-live="polite"><i class="mdi mdi-check-circle-outline"></i> <span>Tersimpan</span></span>
                <a class="btn up-btn-teks" href="/urutan-pembicara/{{ $r->id }}/docx" id="upDocx" download><i class="mdi mdi-file-word-outline"></i> DOCX</a>
                <a class="btn up-btn-teks" href="/urutan-pembicara/{{ $r->id }}/pdf" id="upPdf" target="_blank" rel="noopener"><i class="mdi mdi-file-pdf-box"></i> PDF</a>
            </div>
        </div>
        @unless ($boleh)
        <p class="up-baca-saja"><i class="mdi mdi-lock-outline"></i> Mode lihat. Hanya perekam yang bertugas di rapat ini ({{ implode(', ', $kepala['perekam']) ?: 'belum ditentukan' }}) yang dapat mencatat.</p>
        @endunless
    </div>

    <div class="up-grid">
        {{-- ===== Pencatatan pembicara ===== --}}
        <section class="up-kotak up-catat" aria-labelledby="upJudulCatat">
            <div class="up-kotak-head">
                <h2 id="upJudulCatat">Pembicara <span class="up-hitung" id="upHitung">0</span></h2>
                <small>Jam dicatat otomatis saat baris ditambahkan (tidak ikut dicetak).</small>
            </div>

            @if ($boleh)
            <div class="up-cepat" id="upCepat" aria-label="Tambah cepat dari pimpinan & anggota hadir"></div>
            <form class="up-tambah" id="upTambah" autocomplete="off">
                <div class="up-sisip d-none" id="upSisip"><i class="mdi mdi-arrow-collapse-down"></i> <span></span> <button type="button" id="upSisipBatal">Batal</button></div>
                <div class="up-tambah-baris">
                    <label class="visually-hidden" for="upNama">Nama pembicara</label>
                    <input type="text" id="upNama" list="upSaran" placeholder="Ketik nama pembicara / narasumber, lalu Enter…" maxlength="500">
                    <label class="visually-hidden" for="upKet">Keterangan</label>
                    <input type="text" id="upKet" placeholder="Ket. (mis. OFF MIC)" maxlength="255">
                    <button type="submit" class="btn up-btn-utama"><i class="mdi mdi-plus"></i> Tambah</button>
                </div>
            </form>
            @endif
            <datalist id="upSaran"></datalist>

            <ol class="up-daftar-baris" id="upBaris" aria-label="Urutan pembicara"></ol>
            <p class="up-kosong" id="upKosong">Belum ada pembicara. @if ($boleh)Klik nama di atas atau ketik nama lalu tekan Enter.@endif</p>
        </section>

        {{-- ===== Kepala rapat ===== --}}
        <section class="up-kotak up-kepala" aria-labelledby="upJudulKepala">
            <div class="up-kotak-head"><h2 id="upJudulKepala">Kepala rapat</h2></div>
            <dl class="up-otomatis">
                <dt>Tahun sidang</dt><dd>{{ $kepala['tahun_sidang'] }}</dd>
                <dt>Masa persidangan</dt><dd>{{ $kepala['masa'] }}</dd>
                <dt>Jenis rapat</dt><dd>{{ $kepala['jenis_rapat'] }}</dd>
                <dt>Acara</dt><dd>{{ \Illuminate\Support\Str::limit($kepala['acara'], 160) ?: '-' }}</dd>
            </dl>
            <small class="up-catatan"><i class="mdi mdi-information-outline"></i> Data di atas diambil dari data risalah.</small>

            <fieldset class="up-form" @disabled(! $boleh)>
                <div class="up-field">
                    <span class="up-label">Sifat rapat</span>
                    <div class="up-opsi">
                        @foreach (\App\Models\UrutanPembicara::SIFAT as $s)
                        <label><input type="radio" name="upSifat" value="{{ $s }}"> {{ $s }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="up-dua">
                    <div class="up-field">
                        <label class="up-label" for="upMulai">Rapat dimulai</label>
                        <div class="up-jam-isi"><input type="time" id="upMulai"> @if ($boleh)<button type="button" class="up-kini" data-untuk="upMulai">Sekarang</button>@endif</div>
                    </div>
                    <div class="up-field">
                        <label class="up-label" for="upSelesai">Rapat selesai</label>
                        <div class="up-jam-isi"><input type="time" id="upSelesai"> @if ($boleh)<button type="button" class="up-kini" data-untuk="upSelesai">Sekarang</button>@endif</div>
                    </div>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upSekretaris">Sekretaris rapat</label>
                    <input type="text" id="upSekretaris" maxlength="255" placeholder="Nama sekretaris rapat">
                </div>
                <div class="up-field">
                    <label class="up-label" for="upPimpinanCari">Pimpinan rapat <small>urut</small></label>
                    <div class="up-pilih" id="upPimpinan" data-kunci="pimpinan"></div>
                </div>
                <div class="up-field">
                    <label class="up-label" for="upKehadiranCari">Kehadiran anggota <small id="upHadirHitung"></small></label>
                    <div class="up-pilih" id="upKehadiran" data-kunci="kehadiran"></div>
                </div>
            </fieldset>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const $h = $('#upHalaman');
    const ID = $h.data('id');
    const BOLEH = $h.data('boleh') === 1;
    const ALAMAT = '/urutan-pembicara/' + ID;
    const KUNCI_ANTREAN = 'up-antrean-' + ID;
    const data = @json($data);
    const st = { kepala: data.kepala, baris: data.baris, sisip: null };
    document.body.classList.add('up-aktif');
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
    const simpanLokal = () => { try { localStorage.setItem(KUNCI_ANTREAN, JSON.stringify(antrean)); } catch (e) {} };
    const status = (jenis, teks) => {
        const ikon = { ok: 'mdi-check-circle-outline', simpan: 'mdi-loading mdi-spin', tunda: 'mdi-alert-circle-outline', gagal: 'mdi-close-circle-outline' }[jenis];
        $('#upStatus').attr('class', 'up-status ' + jenis).html(`<i class="mdi ${ikon}"></i> <span>${esc(teks)}</span>`);
    };
    const statusTersimpan = () => status('ok', waktuSimpan ? 'Tersimpan ' + waktuSimpan.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : 'Tersimpan');
    function antre(op) {
        // gabungkan perubahan yang belum terkirim untuk objek yang sama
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
    function proses() {
        if (jalan) return;
        if (!antrean.length) { statusTersimpan(); return; }
        jalan = true;
        status('simpan', antrean.length > 1 ? `Menyimpan ${antrean.length} perubahan…` : 'Menyimpan…');
        const op = antrean[0];
        op.terkirim = true;
        const alamat = { kepala: '/kepala', baris: '/baris', hapus: '/baris/hapus', urut: '/urutkan' }[op.jenis];
        axios.post(ALAMAT + alamat, op.data, { timeout: 15000 }).then(() => {
            antrean.shift(); simpanLokal(); jeda = 0; waktuSimpan = new Date();
        }).catch(err => {
            const kode = err.response?.status;
            if (kode && kode >= 400 && kode < 500 && kode !== 408 && kode !== 419 && kode !== 429) {
                // ditolak server (data tidak valid / tidak berhak): buang & ambil ulang data dari server
                antrean.shift(); simpanLokal();
                Swal.fire({ icon: 'error', title: 'Perubahan ditolak', text: err.response?.data?.messages || err.response?.data?.message || 'Data tidak valid.', timer: 3500, showConfirmButton: false });
                muatUlang();
            } else {
                op.terkirim = false;
                jeda = Math.min((jeda || 1000) * 2, 15000);
                status('tunda', `${antrean.length} perubahan belum tersimpan, mencoba lagi…`);
                return new Promise(r => setTimeout(r, jeda));
            }
        }).finally(() => { jalan = false; if (antrean.length) proses(); else statusTersimpan(); });
    }
    window.addEventListener('online', proses);
    window.addEventListener('beforeunload', e => { if (antrean.length) { e.preventDefault(); e.returnValue = ''; } });
    function muatUlang() {
        return axios.get(ALAMAT + '/data').then(({ data: d }) => { st.kepala = d.kepala; st.baris = d.baris; isiKepala(); gambar(); });
    }

    // ===================== Daftar pembicara =====================
    function saran() {
        const nama = new Set();
        const opsi = [];
        const tambah = (n, label) => { if (n && !nama.has(n.toLowerCase())) { nama.add(n.toLowerCase()); opsi.push(`<option value="${esc(n)}">${esc(label || '')}</option>`); } };
        [...st.kepala.pimpinan, ...st.kepala.kehadiran].forEach(o => tambah(o.nama, 'hadir'));
        data.dpd.forEach(a => tambah(a.nama, a.provinsi || 'Anggota DPD'));
        data.narasumber.forEach(n => tambah(n, 'narasumber hari ini'));
        st.baris.filter(b => !b.anggota_dpd_id).forEach(b => tambah(b.nama, 'narasumber'));
        $('#upSaran').html(opsi.join(''));
    }
    function cepat() {
        if (!BOLEH) return;
        const urut = [...st.kepala.pimpinan.map(o => ({ ...o, pimpinan: true })), ...st.kepala.kehadiran];
        const unik = [];
        const lihat = new Set();
        urut.forEach(o => { const k = o.id ? 'i' + o.id : 'n' + o.nama.toLowerCase(); if (!lihat.has(k)) { lihat.add(k); unik.push(o); } });
        // banyak nama: tampilkan pimpinan + sebagian, sisanya lewat tombol "+N lainnya"
        const BATAS = 10;
        const tampil = st.cepatSemua || unik.length <= BATAS + 2 ? unik : unik.slice(0, BATAS);
        $('#upCepat').html(unik.length
            ? tampil.map((o, i) => `<button type="button" class="up-chip${o.pimpinan ? ' pimpinan' : ''}" data-i="${i}" title="Tambahkan ${esc(o.nama)}">${o.pimpinan ? '<i class="mdi mdi-star-outline"></i>' : ''}${esc(o.nama)}</button>`).join('')
              + (tampil.length < unik.length ? `<button type="button" class="up-chip lebih" id="upLebih">+${unik.length - tampil.length} lainnya</button>`
                : (st.cepatSemua && unik.length > BATAS + 2 ? '<button type="button" class="up-chip lebih" id="upLebih">Ringkas</button>' : ''))
            : '<span class="up-cepat-kosong"><i class="mdi mdi-lightbulb-on-outline"></i> Isi pimpinan & kehadiran di kolom Kepala rapat agar namanya muncul di sini sebagai tombol sekali klik.</span>');
        $('#upCepat').data('orang', unik);
    }
    function gambar() {
        const $ol = $('#upBaris').empty();
        st.baris.forEach((b, i) => {
            const sisip = st.sisip === b.kunci;
            $ol.append(`<li class="up-baris${sisip ? ' sisip' : ''}" data-kunci="${esc(b.kunci)}" ${BOLEH ? 'draggable="true"' : ''}>
                <span class="up-no">${i + 1}.</span>
                ${BOLEH ? '<span class="up-grip" title="Seret untuk memindah" aria-hidden="true"><i class="mdi mdi-drag-vertical"></i></span>' : ''}
                <input type="text" class="up-nama-isi" value="${esc(b.nama)}" title="${esc(b.nama)}" list="upSaran" maxlength="500" aria-label="Nama pembicara no. ${i + 1}" ${BOLEH ? '' : 'readonly'}>
                <input type="text" class="up-ket-isi" value="${esc(b.keterangan || '')}" maxlength="255" placeholder="${BOLEH ? 'ket.' : ''}" aria-label="Keterangan no. ${i + 1}" ${BOLEH ? '' : 'readonly'}>
                <span class="up-jam" title="Jam dicatat">${b.jam ? esc(b.jam.replace(':', '.')) : ''}</span>
                ${BOLEH ? `<span class="up-aksi-baris">
                    <button type="button" class="up-ikon" data-aksi="sisip" title="Sisipkan pembicara setelah baris ini" aria-label="Sisipkan setelah no. ${i + 1}"><i class="mdi mdi-table-row-plus-after"></i></button>
                    <button type="button" class="up-ikon" data-aksi="naik" title="Naik" aria-label="Naikkan no. ${i + 1}" ${i === 0 ? 'disabled' : ''}><i class="mdi mdi-arrow-up"></i></button>
                    <button type="button" class="up-ikon" data-aksi="turun" title="Turun" aria-label="Turunkan no. ${i + 1}" ${i === st.baris.length - 1 ? 'disabled' : ''}><i class="mdi mdi-arrow-down"></i></button>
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
        const b = { kunci: kunciBaru(), nama, anggota_dpd_id: dpd ? dpd.id : null, keterangan: (ket || '').trim() || null, jam: jamKini().slice(0, 5) };
        const idx = st.baris.findIndex(x => x.kunci === st.sisip);
        const setelah = idx >= 0 ? st.sisip : (st.baris.length ? st.baris[st.baris.length - 1].kunci : null);
        idx >= 0 ? st.baris.splice(idx + 1, 0, b) : st.baris.push(b);
        if (idx >= 0) st.sisip = b.kunci; // sisipan berikutnya di bawah baris baru
        gambar();
        antre({ jenis: 'baris', data: { kunci: b.kunci, nama: b.nama, anggota_dpd_id: b.anggota_dpd_id, keterangan: b.keterangan, jam: jamKini(), setelah } });
        const $baru = $(`#upBaris li[data-kunci="${b.kunci}"]`).addClass('baru');
        if ($baru[0]) $baru[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
    const kirimUrut = () => antre({ jenis: 'urut', data: { kunci: st.baris.map(b => b.kunci) } });

    if (BOLEH) {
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
            b.nama = nama;
            b.keterangan = $li.find('.up-ket-isi').val().trim() || null;
            const dpd = cocokDpd(nama);
            b.anggota_dpd_id = dpd ? dpd.id : null;
            antre({ jenis: 'baris', data: { kunci: b.kunci, nama: b.nama, anggota_dpd_id: b.anggota_dpd_id, keterangan: b.keterangan } });
            saran();
        });
        $('#upBaris').on('keydown', 'input', function(e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } });
        $('#upBaris').on('click', '.up-ikon', function() {
            const kunci = $(this).closest('li').data('kunci');
            const i = st.baris.findIndex(x => x.kunci === kunci);
            const aksi = $(this).data('aksi');
            if (aksi === 'sisip') { st.sisip = st.sisip === kunci ? null : kunci; gambar(); $('#upNama').trigger('focus'); return; }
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
              let ke = st.baris.findIndex(x => x.kunci === target) + (atas ? 0 : 1);
              st.baris.splice(ke, 0, b);
              gambar();
              kirimUrut();
          });
    }

    // ===================== Kepala rapat =====================
    const ISI_PILIH = { pimpinan: '#upPimpinan', kehadiran: '#upKehadiran' };
    function gambarPilih(kunci) {
        const $w = $(ISI_PILIH[kunci]);
        const daftar = st.kepala[kunci];
        const idCari = kunci === 'pimpinan' ? 'upPimpinanCari' : 'upKehadiranCari';
        $w.html(`<ol class="up-pilih-isi">${daftar.map((o, i) => `<li><span>${esc(o.nama)}</span>${BOLEH ? `<button type="button" data-i="${i}" aria-label="Hapus ${esc(o.nama)}"><i class="mdi mdi-close"></i></button>` : ''}</li>`).join('') || (BOLEH ? '' : '<li class="kosong">-</li>')}</ol>
            ${BOLEH ? `<input type="text" id="${idCari}" list="upSaranDpd" placeholder="Ketik nama anggota, Enter…" maxlength="255">` : ''}`);
        if (kunci === 'kehadiran') $('#upHadirHitung').text(daftar.length ? daftar.length + ' orang' : '');
    }
    function isiKepala() {
        $(`input[name="upSifat"][value="${st.kepala.sifat_rapat || 'Terbuka'}"]`).prop('checked', true);
        $('#upMulai').val(st.kepala.waktu_mulai || '');
        $('#upSelesai').val(st.kepala.waktu_selesai || '');
        $('#upSekretaris').val(st.kepala.sekretaris_rapat || '');
        gambarPilih('pimpinan'); gambarPilih('kehadiran'); cepat(); saran();
    }
    let tundaKepala;
    function simpanKepala(segera) {
        clearTimeout(tundaKepala);
        const kirim = () => antre({ jenis: 'kepala', data: {
            sifat_rapat: $('input[name="upSifat"]:checked').val() || 'Terbuka',
            waktu_mulai: $('#upMulai').val() || null, waktu_selesai: $('#upSelesai').val() || null,
            sekretaris_rapat: $('#upSekretaris').val().trim() || null,
            pimpinan: st.kepala.pimpinan.map(o => o.id ? String(o.id) : 'nama:' + o.nama),
            kehadiran: st.kepala.kehadiran.map(o => o.id ? String(o.id) : 'nama:' + o.nama),
        } });
        segera ? kirim() : (tundaKepala = setTimeout(kirim, 700));
    }
    if (BOLEH) {
        $('body').append(`<datalist id="upSaranDpd">${data.dpd.map(a => `<option value="${esc(a.nama)}">${esc(a.provinsi || '')}</option>`).join('')}</datalist>`);
        $('input[name="upSifat"], #upMulai, #upSelesai').on('change', () => simpanKepala(true));
        $('#upSekretaris').on('input', () => simpanKepala(false)).on('change', () => simpanKepala(true));
        $('.up-kini').on('click', function() { $('#' + $(this).data('untuk')).val(jamKini().slice(0, 5)).trigger('change'); });
        $('.up-pilih').on('keydown', 'input', function(e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const kunci = $(this).closest('.up-pilih').data('kunci');
            const nama = this.value.trim().replace(/\s+/g, ' ');
            if (!nama) return;
            const dpd = cocokDpd(nama);
            const o = dpd ? { id: dpd.id, nama: dpd.nama } : { id: null, nama };
            const sama = x => (o.id && x.id === o.id) || x.nama.toLowerCase() === o.nama.toLowerCase();
            if (!st.kepala[kunci].some(sama)) st.kepala[kunci].push(o);
            // pimpinan otomatis tercatat hadir
            if (kunci === 'pimpinan' && !st.kepala.kehadiran.some(sama)) st.kepala.kehadiran.push(o);
            const id = this.id;
            isiKepala();
            $('#' + id).trigger('focus');
            simpanKepala(true);
        }).on('change', 'input', function() {
            // pilih dari daftar saran (tanpa Enter) juga langsung ditambahkan bila cocok master
            if (cocokDpd(this.value)) $(this).trigger($.Event('keydown', { key: 'Enter' }));
        }).on('click', 'button[data-i]', function() {
            const kunci = $(this).closest('.up-pilih').data('kunci');
            st.kepala[kunci].splice($(this).data('i'), 1);
            isiKepala();
            simpanKepala(true);
        });
    }

    isiKepala();
    gambar();
    if (antrean.length) {
        antrean.forEach(o => o.terkirim = false);
        status('tunda', `${antrean.length} perubahan dari sesi sebelumnya sedang dikirim…`);
        proses();
        // setelah antrean lama terkirim, tampilkan data terbaru dari server
        const tunggu = setInterval(() => { if (!antrean.length) { clearInterval(tunggu); muatUlang(); } }, 800);
    } else {
        statusTersimpan();
    }
    if (BOLEH) setTimeout(() => $('#upNama').trigger('focus'), 200);
})();
</script>
@endpush
