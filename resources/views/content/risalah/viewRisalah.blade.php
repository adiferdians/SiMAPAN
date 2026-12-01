@php
    $statusClass = [
        'Risalah Validasi' => 'ht-status-validasi',
        'Risalah Sementara' => 'ht-status-sementara',
        'Transkripsi' => 'ht-status-transkripsi',
        'Perekaman' => 'ht-status-perekaman',
    ];
    $tgl = \Carbon\Carbon::parse($risalah->tgl)->locale('id');
    $bolehHapusSemua = auth()->user()?->role === 'admin';
    $bolehIsi = $risalah->bolehIsiPenyelesaianOleh(auth()->user());
    $fmt = fn ($d) => $d ? $d->locale('id')->isoFormat('D MMMM YYYY') : '-';
    $sudahValidasi = $risalah->status === \App\Models\Risalah::STATUS_VALIDASI;
    $ketValidasi = $risalah->tgl_validasi ? 'Divalidasi ' . $risalah->tgl_validasi->locale('id')->isoFormat('D MMM YYYY') : '';
@endphp
<div class="risalah-detail">
    {{-- Ringkasan --}}
    <div class="rd-head">
        <div>
            <h4 class="rd-title">{{ $risalah->rapat }}</h4>
            <div class="rd-sub">
                <span><i class="mdi mdi-calendar-blank-outline"></i> {{ $tgl->isoFormat('dddd, D MMMM YYYY') }}</span>
                <span><i class="mdi mdi-clock-outline"></i> {{ $risalah->jam }} WIB</span>
                <span><i class="mdi mdi-map-marker-outline"></i> {{ $risalah->tempat }}</span>
            </div>
        </div>
        <span class="ht-status {{ $statusClass[$risalah->status] ?? 'ht-status-belum' }}">{{ $risalah->status }}</span>
    </div>

    <div class="rd-grid">
        <div><span>Unit Kerja</span><strong>{{ $risalah->unit_kerja ?: '-' }}</strong></div>
        <div><span>Masa Sidang</span><strong>{{ $risalah->masa_sidang ?: '-' }}</strong></div>
        <div><span>Perekam</span><strong>{{ $risalah->petugasPeran('perekam')->pluck('nama')->implode(', ') ?: '-' }}</strong></div>
        <div><span>Transkrip</span><strong>{{ $risalah->transkrip ?: '-' }}</strong></div>
        <div><span>Editor</span><strong>{{ $risalah->editor ?: '-' }}</strong></div>
    </div>

    <div class="rd-section">
        <h6>Agenda</h6>
        <div class="rd-agenda">{!! $risalah->agenda !!}</div>
    </div>

    {{-- Hasil risalah: data penyelesaian + lampiran PDF / Word --}}
    <div class="rd-section">
        <h6>Hasil Risalah</h6>

        <div class="rp-box" id="penyelesaian">
            @if ($bolehIsi)
            <div class="rp-grid">
                <div>
                    <label for="rpSelesai"><i class="mdi mdi-file-check-outline"></i> Tanggal selesai</label>
                    <input type="date" class="form-control" id="rpSelesai" min="{{ $risalah->tgl }}" value="{{ $risalah->tgl_selesai?->format('Y-m-d') }}">
                </div>
                <div>
                    <label for="rpDurasi"><i class="mdi mdi-timer-outline"></i> Durasi rapat</label>
                    <div class="rp-durasi">
                        <input type="number" class="form-control" id="rpDurasi" min="1" max="1440" step="1" inputmode="numeric" placeholder="0" value="{{ $risalah->durasi_menit }}">
                        <span>menit</span>
                    </div>
                    <small class="rp-terbaca" id="rpDurasiTeks">{{ $risalah->durasi_menit ? \App\Models\Risalah::durasiTerbaca($risalah->durasi_menit) : '' }}</small>
                </div>
                <div class="rp-lebar">
                    <label for="rpValidator_cari"><i class="mdi mdi-check-decagram-outline"></i> Validator <span class="rp-ket">bisa lebih dari 1 orang</span></label>
                    @php $idVal = $risalah->petugasPeran('validator')->pluck('anggota_id')->filter()->map(fn ($i) => (int) $i)->all(); @endphp
                    <div class="agf-multi" data-ikon="mdi-check-decagram-outline" data-judul="Validator"
                         data-placeholder="{{ $sudahValidasi ? 'Pilih validator' : 'Terisi otomatis saat status menjadi Risalah Validasi' }}">
                        <select id="rpValidator" multiple hidden @disabled(! $sudahValidasi)>
                            @foreach ($pegawai as $p)
                            <option value="{{ $p->id }}" @selected(in_array((int) $p->id, $idVal, true))>{{ $p->nama }}</option>
                            @endforeach
                            @foreach ($risalah->petugasPeran('validator')->whereNull('anggota_id') as $teks)
                            <option value="nama:{{ $teks->nama }}" selected>{{ $teks->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <small class="rp-terbaca" id="rpValidasiTeks">{{ $ketValidasi }}</small>
                </div>
            </div>
            <div class="rp-aksi">
                <small><i class="mdi mdi-information-outline"></i> Tanggal selesai &amp; validator terisi otomatis saat status diubah; bisa dikoreksi manual.</small>
                <button type="button" class="btn btn-primary btn-sm" id="rpSimpan"><i class="mdi mdi-content-save-outline"></i> Simpan</button>
            </div>
            @else
            <div class="rp-grid rp-baca">
                <div><span><i class="mdi mdi-file-check-outline"></i> Tanggal selesai</span><strong>{{ $fmt($risalah->tgl_selesai) }}</strong></div>
                <div><span><i class="mdi mdi-check-decagram-outline"></i> Validator</span><strong>{{ $risalah->validator ?: '-' }}</strong>@if ($ketValidasi)<small class="rp-terbaca">{{ $ketValidasi }}</small>@endif</div>
                <div><span><i class="mdi mdi-timer-outline"></i> Durasi rapat</span><strong>{{ \App\Models\Risalah::durasiTerbaca($risalah->durasi_menit) }}</strong></div>
            </div>
            @endif
        </div>

        <p class="rp-sub">File hasil risalah <small>PDF atau Word (.docx), maks. 20 MB</small></p>
        <ul class="lampiran-list" id="lampiranList">
            @forelse ($risalah->lampirans as $l)
            <li data-id="{{ $l->id }}">
                <i class="mdi {{ $l->ekstensi === 'pdf' ? 'mdi-file-pdf-box lp-pdf' : 'mdi-file-word-box lp-doc' }}"></i>
                <div class="lp-info">
                    <a href="{{ url('/risalah/lampiran/' . $l->id . '/unduh') }}" download>{{ $l->nama_asli }}</a>
                    <small>{{ $l->ukuranTerbaca() }} · {{ $l->nama_pengunggah ?: '-' }} · {{ $l->created_at->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</small>
                </div>
                <a class="btn btn-action btn-outline-secondary" href="{{ url('/risalah/lampiran/' . $l->id . '/unduh') }}" download title="Unduh" aria-label="Unduh {{ $l->nama_asli }}"><i class="mdi mdi-download"></i></a>
                @if ($bolehHapusSemua || (int) $l->anggota_id === (int) auth()->id())
                <button type="button" class="btn btn-action btn-outline-danger lp-hapus" data-id="{{ $l->id }}" title="Hapus" aria-label="Hapus {{ $l->nama_asli }}"><i class="mdi mdi-delete-outline"></i></button>
                @endif
            </li>
            @empty
            <li class="lp-empty">Belum ada file hasil risalah.</li>
            @endforelse
        </ul>

        <label class="lampiran-drop" for="lampiranFile">
            <input type="file" id="lampiranFile" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" hidden>
            <i class="mdi mdi-cloud-upload-outline"></i>
            <span><strong>Pilih file</strong> atau seret ke sini</span>
            <small>PDF / DOCX · maks. 20 MB</small>
            <div class="lampiran-progress"><div></div></div>
        </label>
    </div>

    {{-- Riwayat status --}}
    <div class="rd-section">
        <h6>Riwayat Status</h6>
        @if ($risalah->statusLogs->isEmpty())
        <p class="rd-muted">Belum ada riwayat perubahan status.</p>
        @else
        <ol class="status-timeline" id="statusTimeline">
            @foreach ($risalah->statusLogs->sortBy('id') as $log)
            <li @class(['terkini' => $loop->last])>
                <span class="st-dot"></span>
                <div class="st-isi">
                    <strong>{{ $log->status_baru }}</strong>
                    <small class="st-dari">{{ $log->status_lama ? 'dari ' . $log->status_lama : 'Dibuat' }}</small>
                    <small>{{ $log->nama_pengubah ?: 'Sistem' }}</small>
                    <small>{{ $log->created_at->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</small>
                </div>
            </li>
            @endforeach
        </ol>
        @endif
    </div>
</div>
<div class="btn-modal">
    <button class="btn btn-secondary" id="cancle">Tutup</button>
</div>

<script>
    $('#cancle').click(function() {
        $('#myModal').modal('hide');
    });

    (function() {
        const risalahId = {{ $risalah->id }};
        const maksByte = 20 * 1024 * 1024;
        const $drop = $('.lampiran-drop');
        const $bar = $drop.find('.lampiran-progress > div');

        const unggah = (file) => {
            if (!file) return;
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!['pdf', 'docx'].includes(ext)) {
                return Swal.fire({ icon: 'error', title: 'Format tidak didukung', text: 'Hanya file PDF (.pdf) atau Word (.docx).' });
            }
            if (file.size > maksByte) {
                return Swal.fire({ icon: 'error', title: 'File terlalu besar', text: 'Ukuran maksimal 20 MB.' });
            }
            const fd = new FormData();
            fd.append('file', file);
            $drop.addClass('uploading');
            axios.post(`/risalah/${risalahId}/lampiran`, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
                onUploadProgress: e => e.total && $bar.css('width', Math.round(e.loaded * 100 / e.total) + '%'),
            }).then(res => {
                const l = res.data.data;
                const ikon = l.ekstensi === 'pdf' ? 'mdi-file-pdf-box lp-pdf' : 'mdi-file-word-box lp-doc';
                const $li = $(`<li data-id="${l.id}"><i class="mdi ${ikon}"></i><div class="lp-info"><a download></a><small></small></div>
                    <a class="btn btn-action btn-outline-secondary" download title="Unduh" aria-label="Unduh"><i class="mdi mdi-download"></i></a>
                    <button type="button" class="btn btn-action btn-outline-danger lp-hapus" data-id="${l.id}" title="Hapus" aria-label="Hapus"><i class="mdi mdi-delete-outline"></i></button></li>`);
                $li.find('.lp-info a').attr('href', l.url).text(l.nama);
                $li.find('.lp-info small').text(`${l.ukuran} · ${l.pengunggah || '-'} · ${l.waktu}`);
                $li.children('a.btn').attr('href', l.url);
                $('#lampiranList .lp-empty').remove();
                $('#lampiranList').prepend($li);
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'File hasil risalah diunggah.', position: 'top-end', showConfirmButton: false, timer: 1800 });
            }).catch(err => {
                const d = err.response?.data;
                Swal.fire({ icon: 'error', title: 'Gagal mengunggah', text: d?.messages || d?.message || (err.response?.status === 413 ? 'File melebihi batas ukuran server.' : 'Terjadi kesalahan.') });
            }).finally(() => {
                $drop.removeClass('uploading');
                $bar.css('width', '0');
                $('#lampiranFile').val('');
            });
        };

        $('#lampiranFile').on('change', function() { unggah(this.files[0]); });
        $drop.on('dragover', e => { e.preventDefault(); $drop.addClass('dragover'); })
             .on('dragleave drop', () => $drop.removeClass('dragover'))
             .on('drop', e => { e.preventDefault(); unggah(e.originalEvent.dataTransfer.files[0]); });

        $('#lampiranList').on('click', '.lp-hapus', function() {
            const id = $(this).data('id');
            const $li = $(this).closest('li');
            Swal.fire({ title: 'Hapus file ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', reverseButtons: true })
                .then(r => {
                    if (!r.isConfirmed) return;
                    axios.post(`/risalah/lampiran/${id}/hapus`).then(() => {
                        $li.slideUp(200, () => {
                            $li.remove();
                            if (!$('#lampiranList li').length) $('#lampiranList').append('<li class="lp-empty">Belum ada file hasil risalah.</li>');
                        });
                    }).catch(err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.response?.data?.message || 'Tidak dapat menghapus file.' }));
                });
        });
    })();

    // ===== Data penyelesaian risalah =====
    (function() {
        const $btn = $('#rpSimpan');
        if (!$btn.length) return;
        const teksDurasi = m => {
            m = parseInt(m, 10);
            if (!m || m < 1) return '';
            const j = Math.floor(m / 60), s = m % 60;
            return [j ? `${j} jam` : '', s ? `${s} menit` : ''].filter(Boolean).join(' ');
        };
        $('#rpDurasi').on('input', function() { $('#rpDurasiTeks').text(teksDurasi(this.value)); });
        $btn.on('click', function() {
            $btn.prop('disabled', true);
            const kirim = {
                tgl_selesai: $('#rpSelesai').val() || null,
                durasi_menit: $('#rpDurasi').val() || null,
            };
            if (!$('#rpValidator').prop('disabled')) kirim.validator = $('#rpValidator').val() || [];
            axios.post('/risalah/{{ $risalah->id }}/penyelesaian', kirim).then(({ data }) => {
                const tv = data?.data?.tgl_validasi;
                $('#rpValidasiTeks').text(tv ? 'Divalidasi ' + new Date(tv).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '');
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Data penyelesaian disimpan.', timer: 1800, showConfirmButton: false });
            })
              .catch(err => {
                  const d = err.response?.data;
                  Swal.fire({ icon: 'error', title: 'Gagal', text: d?.messages || d?.message || 'Terjadi kesalahan.' });
              })
              .finally(() => $btn.prop('disabled', false));
        });
    })();

    // Riwayat status mendatar: geser ke entri terbaru (kanan)
    (function() { const t = document.getElementById('statusTimeline'); if (t) t.scrollLeft = t.scrollWidth; })();
</script>
