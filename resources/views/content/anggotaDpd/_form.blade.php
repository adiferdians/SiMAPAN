{{-- Form tambah / ubah Anggota DPD. $a = null untuk tambah. --}}
<div class="agf-form" id="formDpd" data-id="{{ $a?->id }}">
    <section class="agf-sec">
        <header>
            <span class="agf-ikon identitas"><i class="mdi mdi-account-tie-outline"></i></span>
            <div><h6>Anggota DPD RI</h6><small>Nama ditulis lengkap dengan gelar, persis seperti di dokumen rapat</small></div>
        </header>
        <div class="agf-baris dpd-baris-no">
            <div class="agf-field">
                <label for="dpdNo">No anggota</label>
                <div class="agf-input"><i class="mdi mdi-pound"></i>
                    <input type="text" id="dpdNo" maxlength="10" autocomplete="off" placeholder="mis. B-27" value="{{ $a?->no_anggota }}">
                </div>
            </div>
        <div class="agf-field">
            <label for="dpdNama">Nama &amp; gelar <b>*</b></label>
            <div class="agf-input"><i class="mdi mdi-account-outline"></i>
                <input type="text" id="dpdNama" maxlength="255" autocomplete="off" placeholder="mis. Dr. dr. H. ANDI SOFYAN HASDAM, Sp.N." value="{{ $a?->nama }}">
            </div>
        </div>
        </div>
        <div class="agf-baris">
            <div class="agf-field">
                <label for="dpdProv">Provinsi</label>
                <div class="agf-input"><i class="mdi mdi-map-outline"></i><input type="text" id="dpdProv" maxlength="100" value="{{ $a?->provinsi }}" placeholder="mis. Kalimantan Timur"></div>
            </div>
            <div class="agf-field">
                <label for="dpdKet">Keterangan</label>
                <div class="agf-input"><i class="mdi mdi-text-short"></i><input type="text" id="dpdKet" maxlength="255" value="{{ $a?->keterangan }}" placeholder="opsional"></div>
            </div>
        </div>
        <div class="agf-field">
            <label class="d-flex align-items-center gap-2" style="font-weight:600">
                <input type="checkbox" id="dpdAktif" @checked($a ? $a->aktif : true)> Aktif (muncul sebagai pilihan saat mencatat)
            </label>
        </div>
    </section>
    <section class="agf-sec">
        <header>
            <span class="agf-ikon kontak"><i class="mdi mdi-sitemap-outline"></i></span>
            <div><h6>Alat kelengkapan · TS {{ $tahun }}</h6><small>Pilih jabatan pada alkel yang diikuti; kosongkan bila bukan anggota</small></div>
        </header>
        <div class="dpd-alkel-form" id="dpdAlkel" data-tahun="{{ $tahun }}">
            @foreach ($alkel as $k)
            <label class="dpd-alkel-pilih{{ isset($jabat[$k->id]) ? ' aktif' : '' }}">
                <span>{{ $k->nama }}@if ($k->singkatan) <small>{{ $k->singkatan }}</small>@endif</span>
                <select data-id="{{ $k->id }}" aria-label="Jabatan di {{ $k->nama }}">
                    <option value="">—</option>
                    @foreach (\App\Models\AlatKelengkapan::JABATAN as $j)<option value="{{ $j }}" @selected(($jabat[$k->id] ?? null) === $j)>{{ $j }}</option>@endforeach
                </select>
            </label>
            @endforeach
        </div>
    </section>
    <div class="btn-modal">
        <button type="button" class="btn agf-btn-batal" id="cancle"><i class="mdi mdi-close"></i> Batal</button>
        <button type="button" id="store" class="btn agf-btn-simpan"><i class="mdi mdi-content-save-outline"></i> {{ $a ? 'Simpan Perubahan' : 'Tambah Anggota' }}</button>
    </div>
</div>
<script>
    (function() {
        const id = $('#formDpd').data('id') || null;
        $('#store').on('click', function() {
            const alkel = $('#dpdAlkel select').toArray().filter(x => x.value).map(x => ({ id: +x.dataset.id, jabatan: x.value }));
            const data = { no_anggota: $('#dpdNo').val().trim(), tahun_sidang: $('#dpdAlkel').data('tahun'), alkel, nama: $('#dpdNama').val().trim(), provinsi: $('#dpdProv').val().trim(), keterangan: $('#dpdKet').val().trim(), aktif: $('#dpdAktif').is(':checked') ? 1 : 0 };
            if (id) data.id = id;
            if (!data.nama) {
                $('#dpdNama').closest('.agf-field').addClass('salah').end().trigger('focus');
                return Swal.fire({ icon: 'warning', title: 'Lengkapi isian', text: 'Nama wajib diisi.', showConfirmButton: false, timer: 2500 });
            }
            const $b = $(this).prop('disabled', true);
            axios.post('/store-anggota-dpd', data)
                .then(() => Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Data Anggota DPD disimpan.', showConfirmButton: false, timer: 1500 }).then(() => location.reload()))
                .catch(err => { $b.prop('disabled', false); Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: err.response?.data?.messages || 'Terjadi kesalahan.' }); });
        });
        $('#dpdAlkel').on('change', 'select', function() { $(this).closest('label').toggleClass('aktif', !!this.value); });
        $('#formDpd').on('input', 'input', function() { $(this).closest('.agf-field').removeClass('salah'); });
        $('#cancle').on('click', () => $('#myModal').modal('hide'));
        setTimeout(() => $('#dpdNama').trigger('focus'), 350);
    })();
</script>
