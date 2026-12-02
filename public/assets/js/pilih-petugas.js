/**
 * Pilih petugas (banyak orang): kotak isian bergaya kolom form + panel nama yang bisa diklik.
 *
 * Markup:
 *   <div class="agf-multi" data-ikon="mdi-microphone-outline" data-judul="Perekam" data-placeholder="Pilih perekam">
 *     <select id="perekam" multiple hidden> <option value="12" selected>Nama</option> ... </select>
 *   </div>
 *
 * <select multiple> tetap sumber nilai ($('#perekam').val() = array ID). Skrip lain (tanda cuti)
 * boleh mengubah option (disabled / teks); tampilan ikut diperbarui otomatis.
 */
(function () {
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // nama asli tanpa penanda "(cuti)" yang ditambahkan skrip tanda cuti
    const namaOpsi = (o) => (o.dataset.label !== undefined ? o.dataset.label : o.textContent).trim();
    const cutiOpsi = (o) => o.dataset.label !== undefined;

    function init(root) {
        if (root.dataset.siap) return;
        const sel = root.querySelector('select[multiple]');
        if (!sel) return;
        root.dataset.siap = '1';

        const ikon = root.dataset.ikon || 'mdi-account-multiple-outline';
        const judul = root.dataset.judul || '';
        const ph = root.dataset.placeholder || 'Pilih pegawai';

        root.insertAdjacentHTML('beforeend',
            `<div class="agf-input agf-multi-box" tabindex="-1">
                <i class="mdi ${ikon}"></i>
                <div class="agf-multi-isi"><input type="text" class="agf-multi-cari" autocomplete="off" aria-label="Cari ${esc(judul)}"></div>
            </div>
            <div class="agf-multi-panel" role="listbox" aria-multiselectable="true" aria-label="${esc(judul)}">
                ${judul ? `<p class="agf-multi-judul">${esc(judul)}</p>` : ''}
                <div class="agf-multi-opsi"></div>
            </div>`);

        const box = root.querySelector('.agf-multi-box');
        const isi = root.querySelector('.agf-multi-isi');
        const cari = root.querySelector('.agf-multi-cari');
        const panel = root.querySelector('.agf-multi-panel');
        const wadahOpsi = root.querySelector('.agf-multi-opsi');
        if (sel.id) cari.id = sel.id + '_cari';

        const ubah = () => sel.dispatchEvent(new Event('change', { bubbles: true }));

        const render = () => {
            const mati = sel.disabled;
            root.classList.toggle('mati', mati);
            cari.disabled = mati;
            const opsi = Array.from(sel.options);
            const dipilih = opsi.filter((o) => o.selected);

            // chip terpilih di dalam kotak
            isi.querySelectorAll('.agf-multi-tag').forEach((t) => t.remove());
            dipilih.forEach((o) => {
                const t = document.createElement('span');
                t.className = 'agf-multi-tag' + (cutiOpsi(o) ? ' cuti' : '');
                t.dataset.value = o.value;
                if (cutiOpsi(o)) t.title = 'Cuti pada tanggal rapat';
                t.innerHTML = `${esc(namaOpsi(o))}${mati ? '' : '<button type="button" aria-label="Hapus">&times;</button>'}`;
                isi.insertBefore(t, cari);
            });
            cari.placeholder = dipilih.length ? '' : (mati ? '' : ph);

            // daftar nama di panel
            const q = cari.value.trim().toLowerCase();
            const tampil = opsi.filter((o) => !q || namaOpsi(o).toLowerCase().includes(q));
            wadahOpsi.innerHTML = tampil.length
                ? tampil.map((o) => {
                    const kunci = !o.selected && o.disabled;
                    return `<button type="button" role="option" aria-selected="${o.selected}" data-value="${esc(o.value)}"
                        class="agf-multi-chip${o.selected ? ' pilih' : ''}${kunci ? ' kunci' : ''}"
                        ${kunci ? 'disabled title="Cuti pada tanggal rapat"' : ''}>${esc(namaOpsi(o))}</button>`;
                }).join('')
                : '<span class="agf-multi-kosong">Tidak ada nama yang cocok.</span>';
        };

        const buka = () => {
            if (sel.disabled) return;
            document.querySelectorAll('.agf-multi.buka').forEach((m) => m !== root && m.classList.remove('buka'));
            const baru = !root.classList.contains('buka');
            root.classList.add('buka');
            // Panel di bawah layar (mis. modal di HP): gulir secukupnya agar terlihat
            if (baru) setTimeout(() => {
                const r = panel.getBoundingClientRect();
                if (r.bottom > window.innerHeight || r.top < 0) panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }, 160); // setelah transisi buka selesai
        };
        const tutup = () => { root.classList.remove('buka'); if (cari.value) { cari.value = ''; render(); } };
        const alih = (value) => {
            const o = Array.from(sel.options).find((x) => x.value === value);
            if (!o || (o.disabled && !o.selected)) return;
            o.selected = !o.selected;
            render(); ubah();
        };

        box.addEventListener('click', (e) => {
            const x = e.target.closest('.agf-multi-tag button');
            if (x) { e.stopPropagation(); alih(x.parentElement.dataset.value); return; }
            buka(); cari.focus();
        });
        cari.addEventListener('focus', buka);
        cari.addEventListener('input', () => { buka(); render(); });
        cari.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { tutup(); }
            else if (e.key === 'Enter') {
                e.preventDefault();
                const b = wadahOpsi.querySelector('.agf-multi-chip:not(.kunci)');
                if (b) { alih(b.dataset.value); cari.value = ''; render(); }
            } else if (e.key === 'Backspace' && !cari.value) {
                const akhir = Array.from(sel.options).filter((o) => o.selected).pop();
                if (akhir) { akhir.selected = false; render(); ubah(); }
            } else if (e.key === 'Tab') { tutup(); }
        });
        wadahOpsi.addEventListener('click', (e) => {
            const b = e.target.closest('.agf-multi-chip');
            if (b && !b.disabled) { alih(b.dataset.value); cari.focus(); }
        });
        document.addEventListener('pointerdown', (e) => { if (!root.contains(e.target)) tutup(); });

        // option diubah skrip lain (mis. tanda cuti) -> tampilan diperbarui
        new MutationObserver(render).observe(sel, { subtree: true, childList: true, attributes: true, characterData: true });
        sel.addEventListener('change', render);
        render();
    }

    const scan = (n) => {
        if (n.nodeType !== 1) return;
        if (n.matches('.agf-multi')) init(n);
        n.querySelectorAll && n.querySelectorAll('.agf-multi').forEach(init);
    };
    const mulai = () => {
        scan(document.body);
        new MutationObserver((muts) => muts.forEach((m) => m.addedNodes.forEach(scan))).observe(document.body, { childList: true, subtree: true });
    };
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', mulai) : mulai();
    window.PilihPetugas = { init };
})();
