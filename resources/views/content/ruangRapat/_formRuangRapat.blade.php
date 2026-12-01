{{-- Form tambah / ubah ruang rapat. $ruang = null untuk tambah. --}}
@php
    $r = $ruang ?? null;
    $dipakai = $r ? \App\Models\Risalah::where('ruang_rapat_id', $r->id)->count() : 0;
    // Pilihan cepat gedung: bawaan + yang sudah pernah dipakai
    $gedungList = collect(['A', 'B', 'MPR/DPD RI'])
        ->merge(\App\Models\RuangRapat::whereNotNull('gedung')->where('gedung', '!=', '-')->distinct()->pluck('gedung'))
        ->map(fn ($g) => trim($g))->filter()->unique(fn ($g) => mb_strtolower($g))->values();
@endphp

<div class="agf-form" id="formRuangRapat" data-id="{{ $r?->id }}">
    @if ($r)
    <div class="agf-intro">
        <span class="agf-ikon kontak"><i class="mdi mdi-map-marker-outline"></i></span>
        <div>
            <strong>{{ $r->nama }}</strong>
            <small>Dipakai di {{ $dipakai }} risalah · diperbarui {{ $r->updated_at?->locale('id')->diffForHumans() }}</small>
        </div>
    </div>
    @endif

    <section class="agf-sec">
        <header>
            <span class="agf-ikon identitas"><i class="mdi mdi-door-open"></i></span>
            <div><h6>Data Ruang Rapat</h6><small>Tempat pelaksanaan rapat</small></div>
        </header>

        <div class="agf-field">
            <label for="nama">Nama ruangan <b>*</b></label>
            <div class="agf-input">
                <i class="mdi mdi-door"></i>
                <input type="text" id="nama" placeholder="mis. Ruang Sriwijaya" value="{{ $r?->nama }}" autocomplete="off" maxlength="255" required>
            </div>
            @if ($r && $dipakai)
            <small class="agf-bantu">Nama baru otomatis ikut diperbarui di {{ $dipakai }} risalah terkait.</small>
            @endif
        </div>

        <div class="agf-baris agf-baris-gedung">
            <div class="agf-field">
                <label for="gedung">Gedung <b>*</b></label>
                <div class="agf-input">
                    <i class="mdi mdi-office-building-marker-outline"></i>
                    <input type="text" id="gedung" list="gedung_options" placeholder="Pilih atau ketik gedung" value="{{ $r?->gedung }}" autocomplete="off" required>
                </div>
                <datalist id="gedung_options">
                    @foreach ($gedungList as $g)<option value="{{ $g }}">@endforeach
                </datalist>
            </div>
            <div class="agf-field">
                <label for="lantai">Lantai</label>
                <div class="agf-input">
                    <i class="mdi mdi-stairs"></i>
                    <input type="text" id="lantai" placeholder="mis. 2" value="{{ $r?->lantai }}" inputmode="numeric" maxlength="10" autocomplete="off">
                </div>
            </div>
        </div>
        <div class="agf-chip" id="gedungChip" aria-label="Pilihan cepat gedung">
            @foreach ($gedungList as $g)
            <button type="button" data-gedung="{{ $g }}" @class(['aktif' => $r && mb_strtolower($r->gedung) === mb_strtolower($g)])>{{ $g }}</button>
            @endforeach
        </div>
    </section>

    <div class="btn-modal">
        <button type="button" class="btn agf-btn-batal" id="cancle"><i class="mdi mdi-close"></i> Batal</button>
        <button type="submit" id="store" class="btn agf-btn-simpan"><i class="mdi mdi-content-save-outline"></i> {{ $r ? 'Simpan Perubahan' : 'Tambah Ruang Rapat' }}</button>
    </div>
</div>

<script>
    (function() {
        const $f = $('#formRuangRapat'), id = $f.data('id') || null;
        const tandaiChip = () => {
            const v = $('#gedung').val().trim().toLowerCase();
            $('#gedungChip button').each(function() { $(this).toggleClass('aktif', $(this).data('gedung').toString().toLowerCase() === v); });
        };
        $('#gedungChip').on('click', 'button', function() {
            $('#gedung').val($(this).data('gedung')).trigger('input');
            $('#lantai').trigger('focus');
        });
        $('#gedung').on('input', tandaiChip);
        $f.on('input', 'input', function() { $(this).closest('.agf-field').removeClass('salah'); });

        $('#store').on('click', function() {
            const data = { nama: $('#nama').val().trim(), gedung: $('#gedung').val().trim(), lantai: $('#lantai').val().trim() };
            if (id) data.id = id;
            const kosong = ['nama', 'gedung'].filter(k => !data[k]);
            kosong.forEach(k => $('#' + k).closest('.agf-field').addClass('salah'));
            if (kosong.length) {
                $('#' + kosong[0]).trigger('focus');
                return Swal.fire({ icon: 'warning', title: 'Lengkapi isian', text: 'Kolom bertanda * wajib diisi.', showConfirmButton: false, timer: 3000 });
            }
            const $btn = $(this).prop('disabled', true);
            axios.post('/store-ruang-rapat', data)
                .then(() => Swal.fire({ icon: 'success', title: 'Berhasil', text: id ? 'Ruang rapat berhasil diperbarui.' : 'Ruang rapat baru berhasil ditambahkan.', showConfirmButton: false, timer: 1800 })
                    .then(() => location.reload()))
                .catch(err => {
                    $btn.prop('disabled', false);
                    const d = err.response?.data || {};
                    Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: d.messages || d.message || 'Terjadi kesalahan, coba lagi.', showConfirmButton: false, timer: 3500 });
                });
        });
        $('#cancle').on('click', () => $('#myModal').modal('hide'));
        setTimeout(() => $('#nama').trigger('focus'), 350);
    })();
</script>
