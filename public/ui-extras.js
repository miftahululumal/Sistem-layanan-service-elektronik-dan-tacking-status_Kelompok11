/* Tambahan interaksi: tombol mata password & penyaringan merek per kategori.
   Tanpa pustaka luar / inline script (aman untuk CSP). */
(() => {
    'use strict';
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];

    /* ---------- tombol mata di semua kolom password ---------- */
    const EYE = '<svg class="on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>'
        + '<svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6 0 10 7 10 7a17 17 0 0 1-3.2 4"/><path d="M6.6 6.6C3.9 8.3 2 12 2 12s4 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    $$('input[type="password"]').forEach((input) => {
        if (input.closest('.pw-wrap')) return;

        const wrap = document.createElement('span');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-toggle';
        btn.setAttribute('aria-label', 'Tampilkan password');
        btn.setAttribute('aria-pressed', 'false');
        btn.innerHTML = EYE;                       // konstanta di atas (bukan input pengguna)
        wrap.appendChild(btn);

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('shown', show);
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            input.focus({ preventScroll: true });
        });

        // pastikan password tersembunyi lagi sebelum dikirim / saat halaman dikembalikan dari cache
        input.form?.addEventListener('submit', () => { input.type = 'password'; });
    });

    /* ---------- merek hanya yang sesuai kategori yang dipilih ---------- */
    $$('select[data-brand-filter]').forEach((brandSel) => {
        const form = brandSel.closest('form');
        const catSel = form && form.querySelector('select[name="category_id"]');
        if (!catSel) return;

        const apply = () => {
            const cat = catSel.value;
            let lostSelection = false;

            [...brandSel.options].forEach((opt) => {
                const cats = opt.dataset.cats;
                if (cats === undefined) { opt.hidden = false; opt.disabled = false; return; }   // placeholder & "Lainnya"
                const ok = !!cat && cats !== '' && cats.split(',').includes(cat);
                opt.hidden = !ok;
                opt.disabled = !ok;
                if (!ok && opt.selected) lostSelection = true;
            });

            if (lostSelection) {
                brandSel.value = '';
                brandSel.dispatchEvent(new Event('change', { bubbles: true }));     // agar kolom "Lainnya" ikut menyesuaikan
            }

            const first = brandSel.options[0];
            if (first && first.dataset.cats === undefined && first.value === '') {
                first.textContent = cat ? '- tidak diketahui -' : '- pilih kategori dulu -';
            }
        };

        catSel.addEventListener('change', apply);
        apply();
    });
})();
