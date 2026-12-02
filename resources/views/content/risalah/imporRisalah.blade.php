<div class="imp-wrap" id="impWrap">
    {{-- Langkah 1: unggah --}}
    <div id="impLangkah1">
        <p class="export-desc mb-3">
            Unggah rekap Excel <b>Data Petugas Perekaman</b> (.xlsx, maks. 5 MB). Sheet pertama dibaca; baris pertama
            harus berisi judul kolom: Unit kerja, Tanggal, Waktu, Tempat, Perekam 1, Perekam 2, Transkrip, Editor, Rapat,
            Agenda, Progress, Keterangan Hasil, Tanggal Selesai, Validasi, Durasi. Data belum disimpan sebelum Anda menekan Simpan.
        </p>
        <label class="imp-zona" id="impZona" tabindex="0">
            <input type="file" id="impFile" accept=".xlsx" hidden>
            <i class="mdi mdi-file-excel-outline"></i>
            <span class="imp-zona-judul">Tarik file ke sini atau klik untuk memilih</span>
            <span class="imp-zona-sub" id="impZonaSub">Format .xlsx</span>
        </label>
    </div>

    {{-- Langkah 2: pratinjau --}}
    <div id="impLangkah2" class="d-none">
        <div class="imp-file">
            <i class="mdi mdi-file-excel"></i>
            <span id="impNamaFile" class="text-truncate"></span>
            <button type="button" class="imp-ganti" id="impGanti"><i class="mdi mdi-swap-horizontal"></i> Ganti file</button>
        </div>

        <div class="imp-ringkas" id="impRingkas"></div>

        <div class="imp-sec" id="impSecNama">
            <div class="imp-sec-judul">
                <span><i class="mdi mdi-account-search-outline"></i> Pencocokan nama petugas</span>
                <small>Nama yang tidak dipetakan tetap disimpan sebagai teks (tidak masuk Kinerja).</small>
            </div>
            <div class="imp-nama" id="impNama"></div>
        </div>

        <div class="imp-sec d-none" id="impSecMaster">
            <div class="imp-sec-judul"><span><i class="mdi mdi-database-plus-outline"></i> Data master</span></div>
            <div id="impMaster"></div>
        </div>

        <div class="imp-sec">
            <div class="imp-sec-judul">
                <span><i class="mdi mdi-table-eye"></i> Pratinjau jadwal</span>
                <small><span class="imp-tanda"></span> = nama belum cocok &nbsp;·&nbsp; baris abu-abu = sudah ada, dilewati</small>
            </div>
            <div class="imp-tabel">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Baris</th><th>Tanggal</th><th>Unit kerja</th><th>Rapat</th><th>Tempat</th><th>Status</th>
                            <th>Perekam</th><th>Transkrip</th><th>Editor</th><th>Validator</th><th>Durasi</th>
                        </tr>
                    </thead>
                    <tbody id="impBaris"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="imp-muat d-none" id="impMuat"><i class="mdi mdi-loading mdi-spin"></i> <span>Membaca file…</span></div>
</div>

<div class="btn-modal">
    <button type="button" id="store" class="btn btn-primary" disabled><i class="mdi mdi-content-save-outline"></i> Simpan</button>
    <button type="button" class="btn btn-warning" id="cancle">Batal</button>
</div>

<script>
    (function() {
        const csrf = $('meta[name="csrf-token"]').attr('content');
        const esc = s => $('<div>').text(s ?? '').html();
        const tglID = s => new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        const STATUS = {
            'Belum Terlaksana': 'imp-st-abu', 'Perekaman': 'imp-st-biru', 'Transkripsi': 'imp-st-kuning',
            'Risalah Sementara': 'imp-st-ungu', 'Risalah Validasi': 'imp-st-hijau'
        };
        let token = null, data = null, timer = null;

        const muat = (on, teks) => {
            $('#impMuat').toggleClass('d-none', !on).find('span').text(teks || 'Membaca file…');
            $('#store').prop('disabled', on || !data || data.baris.every(b => b.duplikat));
        };
        const gagal = err => {
            const pesan = err?.response?.data?.message
                || Object.values(err?.response?.data?.errors || {})[0]?.[0]
                || 'Terjadi kesalahan. Coba lagi.';
            Swal.fire('Gagal', pesan, 'error');
        };

        // ---------- Langkah 1: unggah ----------
        function kirimFile(file) {
            if (!file) return;
            if (!/\.xlsx$/i.test(file.name)) return Swal.fire('Format salah', 'File harus berformat .xlsx.', 'error');
            if (file.size > 5 * 1024 * 1024) return Swal.fire('Terlalu besar', 'Ukuran file maksimal 5 MB.', 'error');
            const fd = new FormData();
            fd.append('file', file);
            $('#impNamaFile').text(file.name);
            pratinjau(fd);
        }
        $('#impFile').on('change', function() { kirimFile(this.files[0]); this.value = ''; });
        $('#impZona')
            .on('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('#impFile').click(); } })
            .on('dragover dragenter', e => { e.preventDefault(); $('#impZona').addClass('seret'); })
            .on('dragleave drop', e => { e.preventDefault(); $('#impZona').removeClass('seret'); })
            .on('drop', e => kirimFile(e.originalEvent.dataTransfer.files[0]));
        $('#impGanti').on('click', () => {
            token = null; data = null;
            $('#impLangkah2').addClass('d-none'); $('#impLangkah1').removeClass('d-none');
            muat(false);
        });

        // ---------- Pratinjau ----------
        function petaSaatIni() {
            const peta = {};
            // kirim hanya pilihan manual (bukan hasil cocok otomatis)
            $('#impNama select').each(function() {
                if (this.value && this.value !== String($(this).data('auto') || '')) peta[$(this).data('panggilan')] = this.value;
            });
            return peta;
        }

        function pratinjau(fd) {
            if (!fd) {
                fd = new FormData();
                fd.append('token', token);
            }
            Object.entries(petaSaatIni()).forEach(([k, v]) => fd.append(`peta[${k}]`, v));
            muat(true);
            axios.post('/risalah/impor/pratinjau', fd, { headers: { 'X-CSRF-TOKEN': csrf } })
                .then(({ data: d }) => {
                    token = d.token; data = d;
                    $('#impLangkah1').addClass('d-none'); $('#impLangkah2').removeClass('d-none');
                    gambar();
                })
                .catch(gagal)
                .finally(() => muat(false));
        }

        function gambar() {
            const baru = data.baris.filter(b => !b.duplikat).length;
            const dup = data.baris.length - baru;
            const belum = data.nama.filter(n => !n.id).length;
            const chip = (ikon, teks, kelas = '') => `<span class="imp-chip ${kelas}"><i class="mdi ${ikon}"></i>${teks}</span>`;
            $('#impRingkas').html(
                chip('mdi-calendar-check', `<b>${baru}</b> jadwal akan disimpan`, 'ok') +
                (dup ? chip('mdi-content-duplicate', `<b>${dup}</b> sudah ada (dilewati)`) : '') +
                (belum ? chip('mdi-account-alert-outline', `<b>${belum}</b> nama belum cocok`, 'warn') : chip('mdi-account-check-outline', 'Semua nama cocok', 'ok')) +
                (data.lewat ? chip('mdi-table-row-remove', `${data.lewat} baris tanpa tanggal dilewati`) : '')
            );
            $('#store').html(`<i class="mdi mdi-content-save-outline"></i> Simpan ${baru} jadwal`);

            // Nama: yang belum cocok di atas
            const opsi = data.anggota.map(a => `<option value="${a.id}">${esc(a.nama)}${a.status === 'nonaktif' ? ' (nonaktif)' : ''}</option>`).join('');
            const urut = [...data.nama].sort((a, b) => (!!a.id - !!b.id));
            $('#impNama').html(urut.map(n => {
                const ket = n.id
                    ? `<span class="imp-ket ok"><i class="mdi mdi-check-circle"></i>${n.sumber === 'peta' ? 'dipilih' : 'otomatis'}</span>`
                    : `<span class="imp-ket warn"><i class="mdi mdi-alert-circle"></i>${n.ambigu.length ? 'ambigu: ' + esc(n.ambigu.join(' / ')) : 'tidak ditemukan'}</span>`;
                return `<div class="imp-nama-baris ${n.id ? '' : 'belum'}">
                    <span class="imp-panggilan">${esc(n.panggilan)}</span>
                    <i class="mdi mdi-arrow-right"></i>
                    <select class="form-select form-select-sm" data-panggilan="${esc(n.panggilan)}" data-auto="${n.sumber === 'otomatis' && n.id ? n.id : ''}">
                        ${n.id ? '' : '<option value="">— biarkan sebagai teks —</option>'}${opsi}
                    </select>${ket}</div>`;
            }).join(''));
            $('#impNama select').each(function(i) { this.value = urut[i].id || ''; });

            // Master
            const m = data.master;
            const daftar = (judul, isi, ket) => isi.length ? `<div class="imp-master"><b>${judul}</b> <small>${ket}</small><div>${isi.map(x => `<span class="imp-pil">${esc(x)}</span>`).join('')}</div></div>` : '';
            $('#impMaster').html(
                daftar('Unit kerja baru', m.unit, 'akan dibuat di master unit kerja') +
                daftar('Tempat di luar master ruang', m.ruang, 'disimpan sebagai teks, tanpa master baru')
            );
            $('#impSecMaster').toggleClass('d-none', !m.unit.length && !m.ruang.length);

            // Tabel jadwal
            const orang = p => p ? `<span class="${p.cocok ? '' : 'imp-belum'}">${esc(p.teks)}</span>` : '<span class="text-muted">–</span>';
            $('#impBaris').html(data.baris.map(b => `
                <tr class="${b.duplikat ? 'imp-dup' : ''}" title="${b.duplikat ? 'Jadwal ini sudah ada di database, dilewati' : esc(b.catatan.join('; '))}">
                    <td>${b.no}${b.catatan.length ? ' <i class="mdi mdi-information-outline text-warning"></i>' : ''}</td>
                    <td class="text-nowrap">${tglID(b.tgl)}<br><small>${esc(b.jam)}</small></td>
                    <td>${esc(b.unit)}${b.unit_baru ? ' <span class="imp-pil kecil">baru</span>' : ''}</td>
                    <td>${esc(b.rapat)}</td>
                    <td>${esc(b.tempat)}${b.ruang_teks ? ' <span class="imp-pil kecil abu">teks</span>' : ''}</td>
                    <td><span class="imp-st ${STATUS[b.status] || ''}">${esc(b.status)}</span>${b.duplikat ? '<br><span class="imp-pil kecil abu">sudah ada</span>' : ''}</td>
                    <td>${orang(b.perekam)}</td><td>${orang(b.transkrip)}</td><td>${orang(b.editor)}</td><td>${orang(b.validator)}</td>
                    <td class="text-nowrap">${b.durasi ? b.durasi + ' mnt' : '–'}</td>
                </tr>`).join(''));
        }

        // Ganti pemetaan -> baca ulang (tanpa unggah ulang)
        $('#impNama').on('change', 'select', () => {
            clearTimeout(timer);
            timer = setTimeout(() => pratinjau(), 250);
        });

        // ---------- Simpan ----------
        $('#store').on('click', function() {
            if (!token) return;
            const baru = data.baris.filter(b => !b.duplikat).length;
            const belum = data.nama.filter(n => !n.id).length;
            Swal.fire({
                title: `Simpan ${baru} jadwal?`,
                html: (belum ? `<b>${belum}</b> nama belum cocok dan akan disimpan sebagai teks.<br>` : '') +
                    (data.master.unit.length ? `${data.master.unit.length} unit kerja baru akan dibuat.<br>` : '') +
                    'Pastikan pratinjau sudah benar.',
                icon: 'question', showCancelButton: true, confirmButtonText: 'Simpan', cancelButtonText: 'Periksa lagi'
            }).then(r => {
                if (!r.isConfirmed) return;
                muat(true, 'Menyimpan…');
                $('#store').html('<i class="mdi mdi-loading mdi-spin"></i> Menyimpan…');
                axios.post('/risalah/impor/simpan', { token, peta: petaSaatIni() }, { headers: { 'X-CSRF-TOKEN': csrf } })
                    .then(({ data: h }) => {
                        $('#myModal').modal('hide');
                        Swal.fire({
                            icon: 'success', title: 'Impor selesai',
                            html: `${h.dibuat} jadwal disimpan` + (h.duplikat ? `, ${h.duplikat} dilewati karena sudah ada` : '') + '.' +
                                (h.unit_baru.length ? `<br>Unit kerja baru: ${esc(h.unit_baru.join(', '))}` : '')
                        }).then(() => location.reload());
                    })
                    .catch(err => { gagal(err); muat(false); gambar(); });
            });
        });

        $('#cancle').on('click', () => $('#myModal').modal('hide'));
    })();
</script>
