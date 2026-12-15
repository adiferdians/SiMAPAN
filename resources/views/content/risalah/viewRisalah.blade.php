{{-- Panel detail risalah (panel samping di halaman Risalah): lihat + ubah per bagian.
     Dimuat lewat GET /viewRisalah/{id}; fungsi rdMuat / rdTutup ada di halaman risalah. --}}
@php
    $r = $risalah;
    $saya = auth()->user();
    $admin = (bool) $saya?->isAdmin();
    $tgl = \Carbon\Carbon::parse($r->tgl)->locale('id');
    $fmt = fn ($d) => $d ? $d->locale('id')->isoFormat('D MMM YYYY') : '–';
    $bolehIsi = $r->bolehIsiPenyelesaianOleh($saya);
    $sudahValidasi = $r->status === \App\Models\Risalah::STATUS_VALIDASI;

    // Tahap status
    $semua = \App\Models\Risalah::STATUS_SEMUA;
    $tahap = \App\Models\Risalah::tahap($r->status ?: \App\Models\Risalah::STATUS_BELUM);
    $labelTahap = ['Belum', 'Perekaman', 'Transkripsi', 'Sementara', 'Validasi'];
    $kelasStatus = ['Belum Terlaksana' => 'belum', 'Perekaman' => 'rekam', 'Transkripsi' => 'transkrip', 'Risalah Sementara' => 'sementara', 'Risalah Validasi' => 'validasi'];
    $berikut = $semua[$tahap + 1] ?? null;
    $adaPerekam = $r->petugasPeran('perekam')->isNotEmpty();
    // Sama seperti dropdown status lama: pilihan Risalah Validasi hanya untuk admin
    $bolehUbahStatus = fn ($st) => $admin || $st !== \App\Models\Risalah::STATUS_VALIDASI;
    $alasanTahan = null;
    if ($berikut && ! $bolehUbahStatus($berikut)) {
        $alasanTahan = 'Menunggu validasi admin';
    } elseif ($berikut && \App\Models\Risalah::wajibPerekam($berikut) && ! $adaPerekam) {
        $alasanTahan = 'Isi perekam dulu';
    }
    $mundur = $tahap > 0 && $bolehUbahStatus($semua[$tahap - 1]) ? array_reverse(array_slice($semua, 0, $tahap)) : [];

    // Petugas
    $peran = ['perekam' => ['Perekam', 'mdi-microphone-outline'], 'transkrip' => ['Transkrip', 'mdi-keyboard-outline'], 'editor' => ['Editor', 'mdi-file-document-edit-outline']];
    $perekamWajib = \App\Models\Risalah::wajibPerekam($r->status);
    $namaPeran = fn ($p) => $r->petugasPeran($p)->pluck('nama')->implode(', ');
    $tempatAda = $ruang->contains(fn ($x) => $x->nama === $r->tempat);

    // Pesan WA
    $waPesan = "Teman-teman, menginformasikan kegiatan Perekaman *{$r->rapat}* pada:\n\n"
        . 'Hari/Tgl : ' . $tgl->isoFormat('dddd, DD MMM YYYY') . "\n"
        . 'Perekam : ' . ($namaPeran('perekam') ?: '-') . "\n"
        . "Pukul : {$r->jam} WIB s.d. Selesai.\n"
        . "Tempat : {$r->tempat}\n\n"
        . "Agenda :\n" . trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], "\n", (string) $r->agenda))));
@endphp

<div class="rdp" id="rdp" data-id="{{ $r->id }}" data-status="{{ $r->status }}">
    {{-- ===== Header ===== --}}
    <header class="rdp-head">
        <div class="rdp-head-atas">
            <div class="rdp-judul">
                <small>{{ $r->unit_kerja }} · {{ $tgl->isoFormat('ddd, D MMM YYYY') }} · {{ substr((string) $r->jam, 0, 5) }}</small>
                <h2 id="rdpJudul">{{ $r->rapat }}</h2>
            </div>
            <button type="button" class="rdp-tutup" id="rdpTutup" aria-label="Tutup panel detail"><i class="mdi mdi-close"></i></button>
        </div>

        <ol class="rdp-tahap" aria-label="Tahap status: {{ $r->status }}">
            @foreach ($semua as $i => $st)
            <li @class(['lewat' => $i < $tahap, 'kini' => $i === $tahap]) @if ($i === $tahap) aria-current="step" @endif>
                <span></span>{{ $labelTahap[$i] }}
            </li>
            @endforeach
        </ol>

        <div class="rdp-aksi">
            @if ($berikut)
            <button type="button" class="btn rdp-lanjut" data-status="{{ $berikut }}" @disabled($alasanTahan)>
                Lanjut ke {{ $berikut === \App\Models\Risalah::STATUS_VALIDASI ? 'Validasi' : $berikut }} <i class="mdi mdi-arrow-right"></i>
            </button>
            @else
            <span class="rdp-selesai"><i class="mdi mdi-check-decagram"></i> Risalah tervalidasi</span>
            @endif
            @if ($admin)
            <a class="btn rdp-btn-garis" target="_blank" rel="noopener" href="https://api.whatsapp.com/send?text={{ urlencode($waPesan) }}">
                <i class="mdi mdi-share-variant-outline"></i> Bagikan
            </a>
            @endif
            @if ($mundur || $admin)
            <div class="dropdown">
                <button type="button" class="btn rdp-btn-garis rdp-lain" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Aksi lain">
                    <i class="mdi mdi-dots-vertical"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-sm">
                    @foreach ($mundur as $st)
                    <button type="button" class="dropdown-item rdp-mundur" data-status="{{ $st }}"><i class="mdi mdi-undo-variant mr-2"></i> Mundur ke {{ $st }}</button>
                    @endforeach
                    @if ($admin)
                    @if ($mundur)<div class="dropdown-divider"></div>@endif
                    <button type="button" class="dropdown-item text-danger" id="rdpHapus"><i class="mdi mdi-delete-outline mr-2"></i> Hapus risalah</button>
                    @endif
                </div>
            </div>
            @endif
        </div>
        @if ($alasanTahan)
        <small class="rdp-tahan"><i class="mdi mdi-information-outline"></i> {{ $alasanTahan }}{{ $alasanTahan === 'Isi perekam dulu' ? ' (bagian Petugas) sebelum status dinaikkan.' : '.' }}</small>
        @endif
    </header>

    <div class="rdp-isi">
        {{-- ===== Info rapat ===== --}}
        <section class="rdp-sec" data-sec="info">
            <div class="rdp-sec-head">
                <h3>Info rapat</h3>
                <button type="button" class="rdp-ubah"><i class="mdi mdi-pencil-outline"></i> Ubah</button>
            </div>
            <dl class="rdp-baca">
                <dt>Waktu</dt><dd>{{ $tgl->isoFormat('dddd, D MMMM YYYY') }} · {{ substr((string) $r->jam, 0, 5) }} WIB</dd>
                <dt>Tempat</dt><dd>{{ $r->tempat ?: '–' }}</dd>
                <dt>Unit kerja</dt><dd>{{ $r->unit_kerja ?: '–' }}</dd>
                <dt>Rapat</dt><dd>{{ $r->rapat }}</dd>
                <dt>Masa sidang</dt><dd>{{ $r->masa_sidang ?: '–' }}</dd>
                <dt>Agenda</dt><dd class="rdp-agenda">{!! $r->agenda !!}{{-- aman: dibersihkan HtmlAman di model Risalah --}}</dd>
            </dl>

            <div class="rdp-form agf-form">
                <div class="agf-field">
                    <label for="rd_unit">Unit kerja <b>*</b></label>
                    <div class="agf-input agf-pilih">
                        <i class="mdi mdi-office-building-outline"></i>
                        @php $unitCocok = $unit->contains(fn ($u) => $r->unit_kerja_id ? (int) $r->unit_kerja_id === (int) $u->id : $r->unit_kerja === $u->nama); @endphp
                        <select id="rd_unit">
                            @unless ($unitCocok)
                            {{-- unit lama di luar data master: tetap terpilih apa adanya --}}
                            <option value="" data-nama="{{ $r->unit_kerja }}" selected>{{ $r->unit_kerja }} (di luar data master)</option>
                            @endunless
                            @foreach ($unit as $u)
                            <option value="{{ $u->id }}" @selected($r->unit_kerja_id ? (int) $r->unit_kerja_id === (int) $u->id : $r->unit_kerja === $u->nama)>{{ $u->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="agf-baris">
                    <div class="agf-field">
                        <label for="rd_tgl">Tanggal <b>*</b></label>
                        <div class="agf-input agf-tgl"><i class="mdi mdi-calendar-blank-outline"></i><input type="date" id="rd_tgl" value="{{ $tgl->format('Y-m-d') }}"></div>
                    </div>
                    <div class="agf-field">
                        <label for="rd_jam">Jam mulai <b>*</b></label>
                        <div class="agf-input"><i class="mdi mdi-clock-outline"></i><input type="time" id="rd_jam" step="300" value="{{ substr((string) $r->jam, 0, 5) }}"></div>
                    </div>
                </div>
                <div class="agf-field">
                    <label for="rd_tempat">Ruang rapat <b>*</b></label>
                    <div class="agf-input"><i class="mdi mdi-map-marker-outline"></i><input type="text" id="rd_tempat" list="rd_ruang" value="{{ $r->tempat }}" autocomplete="off"></div>
                    <datalist id="rd_ruang">@foreach ($ruang as $x)<option value="{{ $x->nama }}">@endforeach</datalist>
                    <small class="agf-bantu">{{ ! $tempatAda && $r->tempat ? 'Lokasi di luar daftar ruang rapat.' : 'Lokasi di luar daftar (mis. Zoom) boleh diketik langsung.' }}</small>
                </div>
                <div class="agf-field">
                    <label for="rd_rapat">Rapat <b>*</b></label>
                    <div class="agf-input"><i class="mdi mdi-forum-outline"></i><input type="text" id="rd_rapat" list="rd_jenis" value="{{ $r->rapat }}" autocomplete="off"></div>
                    <datalist id="rd_jenis">
                        @foreach (['Rapat Pleno', 'Rapat Kerja', 'Rapat Dengar Pendapat', 'Rapat Dengar Pendapat Umum', 'Rapat Pimpinan', 'Rapat Konsultasi', 'Rapat Panitia Kerja', 'Sidang Paripurna'] as $j)<option value="{{ $j }}">@endforeach
                    </datalist>
                </div>
                <div class="agf-field agf-agenda">
                    <label>Agenda <b>*</b></label>
                    <div id="rd_agenda"></div>
                    <textarea id="rd_agenda_asli" hidden>{{ $r->agenda }}</textarea>
                </div>
                <div class="rdp-form-aksi">
                    <button type="button" class="btn rdp-btn-garis rdp-batal">Batal</button>
                    <button type="button" class="btn rdp-simpan" data-sec="info"><i class="mdi mdi-content-save-outline"></i> Simpan info</button>
                </div>
            </div>
        </section>

        {{-- ===== Petugas ===== --}}
        <section class="rdp-sec" data-sec="petugas">
            <div class="rdp-sec-head">
                <h3>Petugas</h3>
                <button type="button" class="rdp-ubah"><i class="mdi mdi-pencil-outline"></i> Ubah</button>
            </div>
            <dl class="rdp-baca">
                @foreach ($peran as $k => [$label])
                <dt>{{ $label }}</dt><dd>{{ $namaPeran($k) ?: '–' }}</dd>
                @endforeach
            </dl>

            <div class="rdp-form agf-form">
                <small class="agf-bantu">Pegawai yang cuti / dinas luar pada tanggal rapat tidak dapat dipilih.</small>
                @foreach ($peran as $k => [$label, $ikon])
                @php
                    $wajib = $k === 'perekam' && $perekamWajib;
                    $pilihan = $r->petugasPeran($k);
                    $idPilih = $pilihan->pluck('anggota_id')->filter()->map(fn ($i) => (int) $i)->all();
                @endphp
                <div class="agf-field">
                    <label for="rd_{{ $k }}_cari">{{ $label }} @if ($wajib)<b>*</b>@endif <span class="agf-hitung">bisa lebih dari 1 orang</span></label>
                    <div class="agf-multi" data-ikon="{{ $ikon }}" data-judul="{{ $label }}" data-placeholder="{{ $k === 'perekam' && ! $wajib ? 'Pilih perekam (boleh menyusul)' : 'Pilih ' . strtolower($label) }}">
                        <select id="rd_{{ $k }}" multiple hidden data-wajib="{{ $wajib ? 1 : 0 }}">
                            @foreach ($anggota as $a)
                            <option value="{{ $a->id }}" @selected(in_array((int) $a->id, $idPilih, true))>{{ $a->nama }}</option>
                            @endforeach
                            @foreach ($pilihan->whereNull('anggota_id') as $teks)
                            <option value="nama:{{ $teks->nama }}" selected>{{ $teks->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @endforeach
                <div class="rdp-form-aksi">
                    <button type="button" class="btn rdp-btn-garis rdp-batal">Batal</button>
                    <button type="button" class="btn rdp-simpan" data-sec="petugas"><i class="mdi mdi-content-save-outline"></i> Simpan petugas</button>
                </div>
            </div>
        </section>

        {{-- ===== Hasil & penyelesaian ===== --}}
        <section class="rdp-sec" data-sec="hasil" id="penyelesaian">
            <div class="rdp-sec-head">
                <h3>Hasil &amp; penyelesaian</h3>
                @if ($bolehIsi)
                <button type="button" class="rdp-ubah"><i class="mdi mdi-pencil-outline"></i> Ubah</button>
                @endif
            </div>
            <div class="rdp-angka rdp-baca">
                <div><span>Durasi</span><strong>{{ $r->durasi_menit ? \App\Models\Risalah::durasiTerbaca($r->durasi_menit) : '–' }}</strong></div>
                <div><span>Selesai</span><strong>{{ $fmt($r->tgl_selesai) }}</strong></div>
                <div><span>Validasi</span><strong>{{ $fmt($r->tgl_validasi) }}</strong></div>
            </div>
            <p class="rdp-validator rdp-baca"><span>Validator</span> {{ $r->validator ?: '–' }}</p>

            @if ($bolehIsi)
            <div class="rdp-form agf-form">
                <div class="agf-baris">
                    <div class="agf-field">
                        <label for="rpSelesai">Tanggal selesai</label>
                        <div class="agf-input agf-tgl"><i class="mdi mdi-file-check-outline"></i><input type="date" id="rpSelesai" min="{{ $tgl->format('Y-m-d') }}" value="{{ $r->tgl_selesai?->format('Y-m-d') }}"></div>
                    </div>
                    <div class="agf-field">
                        <label for="rpDurasi">Durasi rapat (menit)</label>
                        <div class="agf-input"><i class="mdi mdi-timer-outline"></i><input type="number" id="rpDurasi" min="1" max="1440" step="1" inputmode="numeric" placeholder="0" value="{{ $r->durasi_menit }}"></div>
                        <small class="agf-bantu" id="rpDurasiTeks">{{ $r->durasi_menit ? \App\Models\Risalah::durasiTerbaca($r->durasi_menit) : '' }}</small>
                    </div>
                </div>
                <div class="agf-field">
                    @php $idVal = $r->petugasPeran('validator')->pluck('anggota_id')->filter()->map(fn ($i) => (int) $i)->all(); @endphp
                    <label for="rpValidator_cari">Validator <span class="agf-hitung">bisa lebih dari 1 orang</span></label>
                    <div class="agf-multi" data-ikon="mdi-check-decagram-outline" data-judul="Validator"
                         data-placeholder="{{ $sudahValidasi ? 'Pilih validator' : 'Terisi otomatis saat status menjadi Risalah Validasi' }}">
                        <select id="rpValidator" multiple hidden @disabled(! $sudahValidasi)>
                            @foreach ($pegawai as $p)
                            <option value="{{ $p->id }}" @selected(in_array((int) $p->id, $idVal, true))>{{ $p->nama }}</option>
                            @endforeach
                            @foreach ($r->petugasPeran('validator')->whereNull('anggota_id') as $teks)
                            <option value="nama:{{ $teks->nama }}" selected>{{ $teks->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <small class="agf-bantu"><i class="mdi mdi-information-outline"></i> Tanggal selesai &amp; validator terisi otomatis saat status naik; bisa dikoreksi di sini.</small>
                <div class="rdp-form-aksi">
                    <button type="button" class="btn rdp-btn-garis rdp-batal">Batal</button>
                    <button type="button" class="btn rdp-simpan" id="rpSimpan" data-sec="hasil"><i class="mdi mdi-content-save-outline"></i> Simpan</button>
                </div>
            </div>
            @endif

            <p class="rdp-sub">File hasil risalah <small>PDF / Word (.docx), maks. 20 MB</small></p>
            <ul class="lampiran-list" id="lampiranList">
                @forelse ($r->lampirans as $l)
                <li data-id="{{ $l->id }}">
                    <i class="mdi {{ $l->ekstensi === 'pdf' ? 'mdi-file-pdf-box lp-pdf' : 'mdi-file-word-box lp-doc' }}"></i>
                    <div class="lp-info">
                        <a href="{{ url('/risalah/lampiran/' . $l->id . '/unduh') }}" download>{{ $l->nama_asli }}</a>
                        <small>{{ $l->ukuranTerbaca() }} · {{ $l->nama_pengunggah ?: '-' }} · {{ $l->created_at->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</small>
                    </div>
                    <a class="btn btn-action btn-outline-secondary" href="{{ url('/risalah/lampiran/' . $l->id . '/unduh') }}" download title="Unduh" aria-label="Unduh {{ $l->nama_asli }}"><i class="mdi mdi-download"></i></a>
                    @if ($admin || (int) $l->anggota_id === (int) auth()->id())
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
        </section>

        {{-- ===== Riwayat status ===== --}}
        <section class="rdp-sec">
            <div class="rdp-sec-head"><h3>Riwayat status</h3></div>
            @if ($r->statusLogs->isEmpty())
            <p class="rdp-kosong">Belum ada riwayat perubahan status.</p>
            @else
            <ol class="rdp-riwayat" id="statusTimeline">
                @foreach ($r->statusLogs->sortBy('id') as $log)
                <li @class(['terkini' => $loop->last])>
                    <span class="rdp-titik {{ $kelasStatus[$log->status_baru] ?? 'belum' }}"></span>
                    <div>
                        <strong>{{ $log->status_baru }}</strong>
                        <small>{{ $log->status_lama ? 'dari ' . $log->status_lama : 'Dibuat' }} · {{ $log->nama_pengubah ?: 'Sistem' }} · {{ $log->created_at->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</small>
                    </div>
                </li>
                @endforeach
            </ol>
            @endif
        </section>

        {{-- ===== Riwayat perubahan isi (info rapat, petugas, penyelesaian, file hasil) ===== --}}
        <section class="rdp-sec">
            <div class="rdp-sec-head"><h3>Riwayat perubahan</h3></div>
            @if ($r->perubahans->isEmpty())
            <p class="rdp-kosong">Belum ada perubahan isi risalah.</p>
            @else
            <ol class="rdp-riwayat rdp-perubahan" id="perubahanTimeline">
                @foreach ($r->perubahans as $ubah)
                <li>
                    <span class="rdp-titik belum"></span>
                    <div>
                        <strong>{{ $ubah->label() }}</strong>
                        <span class="rdp-nilai">
                            @if ($ubah->kolom === 'lampiran')
                            {{ $ubah->nilai_baru !== null ? 'Diunggah: ' . $ubah->nilai_baru : 'Dihapus: ' . $ubah->nilai_lama }}
                            @elseif ($ubah->kolom === 'agenda')
                            Agenda diubah
                            @else
                            {{ $ubah->tampil($ubah->nilai_lama) }} &rarr; {{ $ubah->tampil($ubah->nilai_baru) }}
                            @endif
                        </span>
                        <small>{{ $ubah->nama_pengubah ?: 'Sistem' }} · {{ $ubah->created_at->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</small>
                    </div>
                </li>
                @endforeach
            </ol>
            @endif
        </section>
    </div>
</div>

<script>
    (function() {
        const id = {{ $r->id }};
        const $p = $('#rdp');
        const toast = (text) => Swal.fire({ icon: 'success', title: 'Berhasil', text, position: 'top-end', showConfirmButton: false, timer: 1600 });
        const gagal = (err, judul = 'Gagal') => {
            if (err?.dibatalkan) return;
            const d = err?.response?.data || {};
            Swal.fire({ icon: 'error', title: judul, text: d.messages || d.message || 'Terjadi kesalahan sistem.' });
        };

        $('#rdpTutup').on('click', () => window.rdTutup && window.rdTutup());

        // ---------- Ubah per bagian ----------
        let quill = null;
        $p.on('click', '.rdp-ubah', function() {
            const $sec = $(this).closest('.rdp-sec');
            if ($p.find('.rdp-sec.ubah').not($sec).length) {
                return Swal.fire({ icon: 'info', title: 'Selesaikan dulu', text: 'Simpan atau batalkan bagian yang sedang diubah.', timer: 2500, showConfirmButton: false });
            }
            $sec.addClass('ubah');
            const sec = $sec.data('sec');
            if (sec === 'info' && !quill) {
                quill = new Quill('#rd_agenda', {
                    theme: 'snow', placeholder: 'Tuliskan agenda rapat…',
                    modules: { toolbar: [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['clean']] },
                });
                quill.clipboard.dangerouslyPasteHTML($('#rd_agenda_asli').val() || '');
                quill.on('text-change', () => $('#rd_agenda').closest('.agf-field').removeClass('salah'));
            }
            if (sec === 'petugas' && window.tandaiCuti) window.tandaiCuti($('#rd_tgl').val(), '#rdp');
            // fokus ke kolom pertama, kecuali pemilih petugas (panel pilihannya akan menutupi tombol)
            if (sec === 'info') $('#rd_unit').trigger('focus');
            else if (sec === 'hasil') $('#rpSelesai').trigger('focus');
        });
        // Batal = muat ulang isi panel dari server (nilai kembali seperti tersimpan)
        $p.on('click', '.rdp-batal', () => window.rdMuat(id));
        $p.on('input change', 'input, select', function() { $(this).closest('.agf-field').removeClass('salah'); });

        $('#rd_jam').on('change', function() {
            if (!this.value) return;
            let [h, m] = this.value.split(':').map(Number);
            m = Math.round(m / 5) * 5;
            if (m === 60) { m = 0; h = (h + 1) % 24; }
            this.value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
        });

        // Info & petugas disimpan lewat endpoint yang sama (data lengkap; bagian lain berisi nilai tersimpan)
        $p.on('click', '.rdp-simpan[data-sec="info"], .rdp-simpan[data-sec="petugas"]', function() {
            const v = s => ($(s).val() || '').toString().trim();
            const agenda = quill ? (quill.getText().trim() === '' ? '' : quill.root.innerHTML) : $('#rd_agenda_asli').val();
            const data = {
                unit_kerja_id: v('#rd_unit'), unit_kerja: $('#rd_unit option:selected').data('nama') || '', tgl: v('#rd_tgl'), jam: v('#rd_jam'), tempat: v('#rd_tempat'),
                rapat: v('#rd_rapat'), agenda, status: $p.data('status'),
                perekam: $('#rd_perekam').val() || [], transkrip: $('#rd_transkrip').val() || [], editor: $('#rd_editor').val() || [],
            };
            const wajib = { unit_kerja_id: '#rd_unit', tgl: '#rd_tgl', jam: '#rd_jam', tempat: '#rd_tempat', rapat: '#rd_rapat', agenda: '#rd_agenda' };
            if ($('#rd_perekam').data('wajib') === 1) wajib.perekam = '#rd_perekam';
            if (!data.unit_kerja_id) delete data.unit_kerja_id; else delete data.unit_kerja;
            const kosong = Object.keys(wajib).filter(k => k === 'unit_kerja_id' ? !(data.unit_kerja_id || data.unit_kerja) : (Array.isArray(data[k]) ? !data[k].length : !data[k]));
            kosong.forEach(k => $(wajib[k]).closest('.agf-field').addClass('salah'));
            if (kosong.length) {
                return Swal.fire({ icon: 'warning', title: 'Lengkapi isian', text: 'Kolom bertanda * wajib diisi.', showConfirmButton: false, timer: 3000 });
            }
            const $b = $(this).prop('disabled', true);
            window.simpanRisalah('/storeRisalah/' + id, data)
                .then(() => { toast('Perubahan disimpan.'); window.rdMuat(id, true); })
                .catch(err => { $b.prop('disabled', false); gagal(err, 'Gagal menyimpan'); });
        });

        // ---------- Penyelesaian ----------
        const teksDurasi = m => {
            m = parseInt(m, 10);
            if (!m || m < 1) return '';
            const j = Math.floor(m / 60), s = m % 60;
            return [j ? `${j} jam` : '', s ? `${s} menit` : ''].filter(Boolean).join(' ');
        };
        $('#rpDurasi').on('input', function() { $('#rpDurasiTeks').text(teksDurasi(this.value)); });
        $('#rpSimpan').on('click', function() {
            const $b = $(this).prop('disabled', true);
            const kirim = { tgl_selesai: $('#rpSelesai').val() || null, durasi_menit: $('#rpDurasi').val() || null };
            if (!$('#rpValidator').prop('disabled')) kirim.validator = $('#rpValidator').val() || [];
            axios.post(`/risalah/${id}/penyelesaian`, kirim)
                .then(() => { toast('Data penyelesaian disimpan.'); window.rdMuat(id, true); })
                .catch(err => { $b.prop('disabled', false); gagal(err); });
        });

        // ---------- Status ----------
        const ubahStatus = (status, judul) => Swal.fire({
            title: judul, icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, ubah', cancelButtonText: 'Batal', reverseButtons: true,
        }).then(r => {
            if (!r.isConfirmed) return;
            axios.post('/risalah/changeStatus/' + id, { status })
                .then(() => { toast('Status menjadi ' + status + '.'); window.rdMuat(id, true); })
                .catch(err => gagal(err, 'Status tidak diubah'));
        });
        $p.on('click', '.rdp-lanjut', function() { ubahStatus($(this).data('status'), 'Naikkan status ke ' + $(this).data('status') + '?'); });
        $p.on('click', '.rdp-mundur', function() { ubahStatus($(this).data('status'), 'Mundurkan status ke ' + $(this).data('status') + '?'); });
        $('#rdpHapus').on('click', () => window.deleteRisalah && window.deleteRisalah(id));

        // ---------- Lampiran ----------
        const maksByte = 20 * 1024 * 1024;
        const $drop = $p.find('.lampiran-drop');
        const $bar = $drop.find('.lampiran-progress > div');
        const unggah = (file) => {
            if (!file) return;
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!['pdf', 'docx'].includes(ext)) return Swal.fire({ icon: 'error', title: 'Format tidak didukung', text: 'Hanya file PDF (.pdf) atau Word (.docx).' });
            if (file.size > maksByte) return Swal.fire({ icon: 'error', title: 'File terlalu besar', text: 'Ukuran maksimal 20 MB.' });
            const fd = new FormData();
            fd.append('file', file);
            $drop.addClass('uploading');
            axios.post(`/risalah/${id}/lampiran`, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
                onUploadProgress: e => e.total && $bar.css('width', Math.round(e.loaded * 100 / e.total) + '%'),
            }).then(() => { toast('File hasil risalah diunggah.'); window.rdMuat(id, true); })
              .catch(err => {
                  const d = err.response?.data;
                  Swal.fire({ icon: 'error', title: 'Gagal mengunggah', text: d?.messages || d?.message || (err.response?.status === 413 ? 'File melebihi batas ukuran server.' : 'Terjadi kesalahan.') });
              })
              .finally(() => { $drop.removeClass('uploading'); $bar.css('width', '0'); $('#lampiranFile').val(''); });
        };
        $('#lampiranFile').on('change', function() { unggah(this.files[0]); });
        $drop.on('dragover', e => { e.preventDefault(); $drop.addClass('dragover'); })
             .on('dragleave drop', () => $drop.removeClass('dragover'))
             .on('drop', e => { e.preventDefault(); unggah(e.originalEvent.dataTransfer.files[0]); });
        $('#lampiranList').on('click', '.lp-hapus', function() {
            const lid = $(this).data('id');
            Swal.fire({ title: 'Hapus file ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', reverseButtons: true })
                .then(r => r.isConfirmed && axios.post(`/risalah/lampiran/${lid}/hapus`)
                    .then(() => window.rdMuat(id, true))
                    .catch(err => gagal(err)));
        });
    })();
</script>
