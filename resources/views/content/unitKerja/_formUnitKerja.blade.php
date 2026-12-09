{{-- Form tambah / ubah unit kerja. $unit = null untuk tambah. --}}
@php
    $u = $unit ?? null;
    $dipakai = $u ? \App\Models\Risalah::where('unit_kerja_id', $u->id)->count() : 0;
@endphp

<div class="agf-form" id="formUnitKerja" data-id="{{ $u?->id }}">
    @if ($u)
    <div class="agf-intro">
        <span class="agf-ikon kontak"><i class="mdi mdi-office-building-outline"></i></span>
        <div>
            <strong>{{ $u->nama }}</strong>
            <small>Dipakai di {{ $dipakai }} risalah · diperbarui {{ $u->updated_at?->locale('id')->diffForHumans() }}</small>
        </div>
    </div>
    @endif

    <section class="agf-sec">
        <header>
            <span class="agf-ikon identitas"><i class="mdi mdi-domain"></i></span>
            <div><h6>Data Unit Kerja</h6><small>Alat kelengkapan / unit penyelenggara rapat</small></div>
        </header>

        <div class="agf-field">
            <label for="nama">Nama unit kerja <b>*</b></label>
            <div class="agf-input">
                <i class="mdi mdi-office-building-outline"></i>
                <input type="text" id="nama" placeholder="mis. Komite I, Panitia Musyawarah, BULD" value="{{ $u?->nama }}" autocomplete="off" maxlength="255" required>
            </div>
            @if ($u && $dipakai)
            <small class="agf-bantu">Nama baru otomatis ikut diperbarui di {{ $dipakai }} risalah terkait.</small>
            @endif
        </div>

        <div class="agf-field">
            <label for="alkelUnit">Alat kelengkapan</label>
            <div class="agf-input">
                <i class="mdi mdi-sitemap-outline"></i>
                <select id="alkelUnit">
                    <option value="">— bukan alat kelengkapan —</option>
                    @foreach ($alkel ?? [] as $k)<option value="{{ $k->id }}" @selected($u?->alat_kelengkapan_id === $k->id)>{{ $k->nama }}{{ $k->singkatan ? ' (' . $k->singkatan . ')' : '' }}</option>@endforeach
                </select>
            </div>
            <small class="agf-bantu">Dipakai untuk menyarankan pimpinan &amp; anggota saat mencatat Daftar Urut Pembicara rapat unit ini.</small>
        </div>

        <div class="agf-field">
            <label for="deskripsi">Deskripsi <b>*</b> <span class="agf-hitung" id="deskripsiHitung"></span></label>
            <div class="agf-input agf-area">
                <i class="mdi mdi-text-box-outline"></i>
                <textarea id="deskripsi" rows="3" maxlength="500" placeholder="mis. Komite yang membidangi otonomi daerah, pemerintahan, dan hukum" required>{{ $u?->deskripsi }}</textarea>
            </div>
        </div>
    </section>

    <div class="btn-modal">
        <button type="button" class="btn agf-btn-batal" id="cancle"><i class="mdi mdi-close"></i> Batal</button>
        <button type="submit" id="store" class="btn agf-btn-simpan"><i class="mdi mdi-content-save-outline"></i> {{ $u ? 'Simpan Perubahan' : 'Tambah Unit Kerja' }}</button>
    </div>
</div>

<script>
    (function() {
        const $f = $('#formUnitKerja'), id = $f.data('id') || null;
        const hitung = () => $('#deskripsiHitung').text(`${$('#deskripsi').val().length}/500`);
        $('#deskripsi').on('input', hitung); hitung();
        $f.on('input', 'input, textarea', function() { $(this).closest('.agf-field').removeClass('salah'); });

        $('#store').on('click', function() {
            const data = { nama: $('#nama').val().trim(), deskripsi: $('#deskripsi').val().trim(), alat_kelengkapan_id: $('#alkelUnit').val() || null };
            if (id) data.id = id;
            const kosong = ['nama', 'deskripsi'].filter(k => !data[k]);
            kosong.forEach(k => $('#' + k).closest('.agf-field').addClass('salah'));
            if (kosong.length) {
                $('#' + kosong[0]).trigger('focus');
                return Swal.fire({ icon: 'warning', title: 'Lengkapi isian', text: 'Kolom bertanda * wajib diisi.', showConfirmButton: false, timer: 3000 });
            }
            const $btn = $(this).prop('disabled', true);
            axios.post('/store-unit-kerja', data)
                .then(() => Swal.fire({ icon: 'success', title: 'Berhasil', text: id ? 'Unit kerja berhasil diperbarui.' : 'Unit kerja baru berhasil ditambahkan.', showConfirmButton: false, timer: 1800 })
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
