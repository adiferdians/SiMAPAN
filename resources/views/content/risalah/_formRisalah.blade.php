{{-- Form tambah / ubah risalah. $risalah = null untuk tambah. ID kolom dipertahankan
     (#tgl, #perekam_1, ...) karena dipakai skrip global: kalender, tanda cuti, cek bentrok. --}}
@php
    $r = $risalah ?? null;
    // Petugas terpilih per peran: ID anggota + nama teks lama (tanpa ID) agar tidak hilang saat disimpan
    $terpilih = fn (string $peran) => $r ? $r->petugasPeran($peran) : collect();
    $kelasStatus = ['Belum Terlaksana' => 'belum', 'Perekaman' => 'rekam', 'Transkripsi' => 'transkrip', 'Risalah Sementara' => 'sementara', 'Risalah Validasi' => 'validasi'];
    $tempatAda = $r && $ruang->contains(fn ($x) => $x->nama === $r->tempat);
@endphp

<div class="agf-form agf-risalah" id="formRisalah" data-id="{{ $r?->id }}">
    @if ($r)
    <input type="hidden" id="id" value="{{ $r->id }}">
    <input type="hidden" id="status" value="{{ $r->status }}">
    <div class="agf-intro">
        <span class="agf-ikon kontak"><i class="mdi mdi-book-open-page-variant-outline"></i></span>
        <div>
            <strong>{{ $r->rapat }}</strong>
            <small>{{ $r->unit_kerja }} · {{ \Carbon\Carbon::parse($r->tgl)->locale('id')->isoFormat('dddd, D MMMM YYYY') }} · {{ $r->masa_sidang }}</small>
        </div>
        <span class="agf-status {{ $kelasStatus[$r->status] ?? 'belum' }}">{{ $r->status ?: 'Belum Terlaksana' }}</span>
    </div>
    @endif

    <div class="agf-grid">
        {{-- Waktu & tempat --}}
        <section class="agf-sec">
            <header>
                <span class="agf-ikon identitas"><i class="mdi mdi-calendar-clock-outline"></i></span>
                <div><h6>Waktu & Tempat</h6><small>Penyelenggara, jadwal, dan lokasi rapat</small></div>
            </header>

            <div class="agf-field">
                <label for="unit_kerja">Unit kerja <b>*</b></label>
                <div class="agf-input agf-pilih">
                    <i class="mdi mdi-office-building-outline"></i>
                    <select id="unit_kerja" required>
                        <option value="" disabled @selected(! $r)>Pilih unit kerja</option>
                        @foreach ($unit as $item)
                        <option value="{{ $item->id }}" @selected($r && ($r->unit_kerja_id ? (int) $r->unit_kerja_id === (int) $item->id : $r->unit_kerja === $item->nama))>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="agf-baris">
                <div class="agf-field">
                    <label for="tgl">Tanggal <b>*</b></label>
                    <div class="agf-input agf-tgl">
                        <i class="mdi mdi-calendar-blank-outline"></i>
                        <input type="date" id="tgl" value="{{ $r ? date('Y-m-d', strtotime($r->tgl)) : ($tanggal ?? '') }}" data-placeholder="Pilih tanggal" required>
                    </div>
                </div>
                <div class="agf-field">
                    <label for="jam">Jam mulai <b>*</b></label>
                    <div class="agf-input">
                        <i class="mdi mdi-clock-outline"></i>
                        <input type="time" id="jam" step="300" inputmode="numeric" value="{{ $r ? substr((string) $r->jam, 0, 5) : '' }}" required>
                    </div>
                </div>
            </div>

            <div class="agf-field">
                <label for="tempat">Ruang rapat <b>*</b></label>
                <div class="agf-input">
                    <i class="mdi mdi-map-marker-outline"></i>
                    <input type="text" id="tempat" list="gedung_options" placeholder="Pilih ruang atau ketik lokasi lain" value="{{ $r?->tempat }}" autocomplete="off" required>
                </div>
                <datalist id="gedung_options">
                    @foreach ($ruang as $item)<option value="{{ $item->nama }}">@endforeach
                </datalist>
                <small class="agf-bantu">{{ $r && ! $tempatAda && $r->tempat ? 'Lokasi di luar daftar ruang rapat.' : 'Lokasi di luar daftar (mis. Zoom) boleh diketik langsung.' }}</small>
            </div>
        </section>

        {{-- Petugas --}}
        <section class="agf-sec">
            <header>
                <span class="agf-ikon akses"><i class="mdi mdi-account-group-outline"></i></span>
                <div><h6>Petugas</h6><small>Klik kolom untuk memilih; pegawai yang cuti / dinas luar pada tanggal rapat tidak dapat dipilih</small></div>
            </header>

            {{-- Perekam boleh menyusul selama status Belum Terlaksana; tahap berikutnya wajib --}}
            @php $perekamWajib = \App\Models\Risalah::wajibPerekam($risalah?->status); @endphp
            @foreach ([['perekam', 'Perekam', 'mdi-microphone-outline', $perekamWajib, $perekamWajib ? 'Pilih perekam' : 'Pilih perekam (boleh menyusul)'],
                       ['transkrip', 'Transkrip', 'mdi-keyboard-outline', false, 'Pilih transkriptor'],
                       ['editor', 'Editor', 'mdi-file-document-edit-outline', false, 'Pilih editor']] as [$k, $label, $ikon, $wajib, $ph])
            @php
                $pilihan = $terpilih($k);
                $idPilih = $pilihan->pluck('anggota_id')->filter()->map(fn ($i) => (int) $i)->all();
            @endphp
            <div class="agf-field">
                <label for="{{ $k }}_cari">{{ $label }} @if ($wajib)<b>*</b>@endif <span class="agf-hitung">bisa lebih dari 1 orang</span></label>
                <div class="agf-multi" data-ikon="{{ $ikon }}" data-judul="{{ $label }}" data-placeholder="{{ $ph }}">
                    <select id="{{ $k }}" multiple hidden>
                        @foreach ($anggota as $item)
                        <option value="{{ $item->id }}" @selected(in_array((int) $item->id, $idPilih, true))>{{ $item->nama }}</option>
                        @endforeach
                        @foreach ($pilihan->whereNull('anggota_id') as $teks)
                        <option value="nama:{{ $teks->nama }}" selected>{{ $teks->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @endforeach
        </section>

        {{-- Rapat & agenda --}}
        <section class="agf-sec agf-lebar">
            <header>
                <span class="agf-ikon kontak"><i class="mdi mdi-text-box-outline"></i></span>
                <div><h6>Rapat & Agenda</h6><small>Jenis rapat dan pokok bahasan</small></div>
            </header>

            <div class="agf-field">
                <label for="rapat">Rapat <b>*</b></label>
                <div class="agf-input">
                    <i class="mdi mdi-forum-outline"></i>
                    <input type="text" id="rapat" list="daftarRapat" placeholder="mis. Rapat Pleno, Rapat Kerja, RDP, RDPU" value="{{ $r?->rapat }}" autocomplete="off" required>
                </div>
                <datalist id="daftarRapat">
                    @foreach (['Rapat Pleno', 'Rapat Kerja', 'Rapat Dengar Pendapat', 'Rapat Dengar Pendapat Umum', 'Rapat Pimpinan', 'Rapat Konsultasi', 'Rapat Panitia Kerja', 'Sidang Paripurna'] as $j)
                    <option value="{{ $j }}">
                    @endforeach
                </datalist>
            </div>

            <div class="agf-field agf-agenda">
                <label for="agenda">Agenda <b>*</b></label>
                <div id="agenda">{!! $r?->agenda !!}{{-- aman: dibersihkan HtmlAman di model Risalah --}}</div>
            </div>
        </section>
    </div>

    <div class="btn-modal">
        <button type="button" class="btn agf-btn-batal" id="cancle"><i class="mdi mdi-close"></i> Batal</button>
        <button type="button" class="btn agf-btn-simpan" id="store"><i class="mdi mdi-content-save-outline"></i> {{ $r ? 'Simpan Perubahan' : 'Tambah Risalah' }}</button>
    </div>
</div>

<script>
    (function() {
        const $f = $('#formRisalah'), id = $f.data('id') || null;
        window.quill = new Quill('#agenda', {
            theme: 'snow',
            placeholder: 'Tuliskan agenda rapat…',
            modules: { toolbar: [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['clean']] },
        });
        const quill = window.quill;

        // Jam dibulatkan ke 5 menit terdekat
        $('#jam').on('change', function() {
            if (!this.value) return;
            let [h, m] = this.value.split(':').map(Number);
            m = Math.round(m / 5) * 5;
            if (m === 60) { m = 0; h = (h + 1) % 24; }
            this.value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
        });

        $f.on('input change', 'input, select', function() { $(this).closest('.agf-field').removeClass('salah'); });
        quill.on('text-change', () => $('.agf-agenda').removeClass('salah'));

        $('#store').on('click', function() {
            const v = s => ($(s).val() || '').toString().trim();
            const agendaKosong = quill.getText().trim() === '';
            const data = {
                unit_kerja_id: v('#unit_kerja'), tgl: v('#tgl'), jam: v('#jam'), tempat: v('#tempat'),
                perekam: $('#perekam').val() || [], transkrip: $('#transkrip').val() || [], editor: $('#editor').val() || [],
                rapat: v('#rapat'), agenda: agendaKosong ? '' : quill.root.innerHTML,
            };
            if (id) data.status = $('#status').val();

            // Tandai kolom wajib yang kosong
            const wajib = { unit_kerja_id: '#unit_kerja', tgl: '#tgl', jam: '#jam', tempat: '#tempat', rapat: '#rapat' };
            if (@json($perekamWajib)) wajib.perekam = '#perekam'; // Belum Terlaksana: perekam boleh menyusul
            const kosong = Object.keys(wajib).filter(k => Array.isArray(data[k]) ? !data[k].length : !data[k]);
            kosong.forEach(k => $(wajib[k]).closest('.agf-field').addClass('salah'));
            if (agendaKosong) $('.agf-agenda').addClass('salah');
            if (kosong.length || agendaKosong) {
                return Swal.fire({ icon: 'warning', title: 'Lengkapi isian', text: 'Kolom bertanda * wajib diisi.', showConfirmButton: false, timer: 3000 });
            }

            const $btn = $(this).prop('disabled', true);
            simpanRisalah(id ? '/storeRisalah/' + id : '/storeRisalah', data)
                .then(() => Swal.fire({
                    icon: 'success', title: 'Berhasil',
                    text: id ? 'Data risalah berhasil diperbarui.' : 'Risalah baru berhasil ditambahkan.',
                    showConfirmButton: false, timer: 1800,
                }).then(() => location.reload()))
                .catch(err => {
                    $btn.prop('disabled', false);
                    if (err?.dibatalkan) return;
                    const d = err.response?.data || {};
                    Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: d.messages || d.message || 'Terjadi kesalahan sistem.', showConfirmButton: false, timer: 3500 });
                });
        });

        $('#cancle').on('click', () => $('#myModal').modal('hide'));
    })();
</script>
