/* Pembayaran manual: pilih metode, salin nomor, dropzone bukti, alasan penolakan. Tanpa pustaka luar / inline script (aman untuk CSP). */
(() => {
    'use strict';
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];

    const toast = (msg) => {
        let wrap = $('.toast-wrap');
        if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
        const t = document.createElement('div');
        t.className = 'toast glass';
        t.textContent = msg;                                   // textContent => aman dari XSS
        wrap.appendChild(t);
        setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 450); }, 5200);
    };

    /* ---------- form pembayaran pelanggan ---------- */
    const form = $('.pm-form');
    if (form) {
        const steps = $$('.pm-steps li', form);
        const details = $$('.pm-detail', form);
        const fields = $('.pm-fields', form);

        const setStep = (n) => steps.forEach((li, i) => {
            li.classList.toggle('done', i + 1 < n);
            li.classList.toggle('active', i + 1 === n);
        });

        const cashBox = $('.pm-cash', form);

        // blok yang tertutup dinonaktifkan agar tidak ikut divalidasi/dikirim
        const setOpen = (box, open) => {
            if (!box) return;
            box.classList.toggle('open', open);
            $$('input, select, textarea, button', box).forEach((el) => { el.disabled = !open; });
        };

        const sync = () => {
            const sel = $('input[name="payment_channel_id"]:checked', form);
            details.forEach((d) => d.classList.toggle('open', !!sel && d.dataset.for === sel.value));
            const needsProof = !!sel && sel.closest('.pm-opt').dataset.proof === '1';
            const isCash = !!sel && !needsProof;
            setOpen(fields, needsProof);
            setOpen(cashBox, isCash);
            setStep(!sel ? 1 : 2);
            return sel;
        };

        form.addEventListener('change', (e) => {
            if (e.target.name === 'payment_channel_id') {
                const sel = sync();
                if (sel) $('.pm-detail.open', form)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
        sync();

        // pindah ke langkah 3 saat mulai mengisi bukti
        form.addEventListener('input', (e) => { if (e.target.closest('.pm-fields') && $('.pm-drop input')?.files?.length) setStep(3); });

        // dropzone
        const drop = $('.pm-drop', form);
        if (drop) {
            const input = $('input[type=file]', drop), img = $('img', drop), nm = $('.pm-fname', form);
            const OK = ['image/jpeg', 'image/png', 'image/webp'];
            const show = (file) => {
                if (!file) { drop.classList.remove('has-file'); if (nm) nm.textContent = ''; return; }
                if (!OK.includes(file.type)) { toast('Format harus JPG, PNG, atau WEBP.'); input.value = ''; return show(null); }
                if (file.size > 4 * 1024 * 1024) { toast('Ukuran gambar maksimal 4 MB.'); input.value = ''; return show(null); }
                if (img.dataset.url) URL.revokeObjectURL(img.dataset.url);
                img.dataset.url = URL.createObjectURL(file);
                img.src = img.dataset.url;
                drop.classList.add('has-file');
                if (nm) nm.textContent = `${file.name} · ${(file.size / 1024).toFixed(0)} KB`;
                setStep(3);
            };
            input.addEventListener('change', () => show(input.files[0]));
            ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('drag'); }));
            ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('drag'); }));
            drop.addEventListener('drop', (e) => {
                if (e.dataTransfer?.files?.length) { input.files = e.dataTransfer.files; show(input.files[0]); }
            });
        }

        // tombol kirim: tampilkan status mengunggah
        form.addEventListener('submit', (event) => {
            const b = (event.submitter && event.submitter.classList.contains('pm-submit')) ? event.submitter : $('.pm-submit:not([disabled])', form);
            const label = b && b.querySelector('span');
            if (b && label) setTimeout(() => { b.disabled = true; label.textContent = 'Mengirim…'; }, 0);
        });

        // bila ada galat validasi dari server, gulir ke formulir
        if ($('.err', form)) form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    /* ---------- QRIS dinamis: QRIS statis toko + nominal => QR baru (nominal terkunci di aplikasi pembayar) ---------- */
    const crc16 = (s) => {
        let c = 0xFFFF;
        for (let i = 0; i < s.length; i++) {
            c ^= s.charCodeAt(i) << 8;
            for (let b = 0; b < 8; b++) c = (c & 0x8000) ? ((c << 1) ^ 0x1021) & 0xFFFF : (c << 1) & 0xFFFF;
        }
        return c.toString(16).toUpperCase().padStart(4, '0');
    };
    const tlv = (tag, val) => tag + String(val.length).padStart(2, '0') + val;
    const toDynamicQris = (staticPayload, amount) => {
        const body = staticPayload.trim().slice(0, -8);              // buang "6304" + CRC lama
        const items = [];
        for (let i = 0; i < body.length;) {
            const tag = body.slice(i, i + 2), len = parseInt(body.slice(i + 2, i + 4), 10);
            if (!/^\d{2}$/.test(tag) || Number.isNaN(len) || i + 4 + len > body.length) return null;
            items.push([tag, body.slice(i + 4, i + 4 + len)]);
            i += 4 + len;
        }
        const out = items.filter(([t]) => t !== '54' && t !== '63').map(([t, v]) => [t, t === '01' ? '12' : v]);
        out.push(['54', String(Math.round(amount))]);
        out.sort((a, b) => (a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : 0));
        const raw = out.map(([t, v]) => tlv(t, v)).join('') + '6304';
        return raw + crc16(raw);
    };
    const drawQris = (box, amount) => {
        if (typeof window.qrcode !== 'function' || !(amount >= 1)) { box.textContent = ''; return; }
        const payload = toDynamicQris(box.dataset.qris || '', amount);
        if (!payload) { box.textContent = 'QRIS tidak dapat dibuat. Hubungi admin.'; return; }
        const qr = window.qrcode(0, 'M');
        qr.addData(payload);
        qr.make();
        box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });   // SVG hasil pustaka (hanya angka), aman dari XSS
    };
    $$('[data-qris]').forEach((box) => {
        const label = box.closest('.pm-detail')?.querySelector('[data-qris-amount]');
        const amountInput = $('input[name="amount"]');
        const fmt = (n) => 'Rp ' + n.toLocaleString('id-ID');
        const update = () => {
            const v = amountInput ? parseInt(amountInput.value, 10) : NaN;
            const amt = v >= 1 ? v : parseInt(box.dataset.amount, 10);
            drawQris(box, amt);
            if (label) label.textContent = fmt(amt);
        };
        update();
        if (amountInput) amountInput.addEventListener('input', update);
    });

    /* ---------- salin nomor rekening ---------- */
    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-copy]');
        if (!b) return;
        e.preventDefault();
        const text = b.dataset.copy;
        try { await navigator.clipboard.writeText(text); }
        catch (_) {
            const ta = document.createElement('textarea');
            ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); } catch (__) { /* abaikan */ }
            ta.remove();
        }
        const old = b.dataset.label || b.textContent;
        b.dataset.label = old;
        b.classList.add('copied');
        b.textContent = 'Tersalin ✓';
        setTimeout(() => { b.classList.remove('copied'); b.textContent = old; }, 1800);
    });

    /* ---------- admin: alasan penolakan cepat ---------- */
    document.addEventListener('click', (e) => {
        const c = e.target.closest('[data-fill]');
        if (!c) return;
        e.preventDefault();
        const ta = $('textarea[name="reason"]');
        if (ta) { ta.value = c.dataset.fill; ta.focus(); }
    });

    /* ---------- admin: tampilkan isian sesuai tipe metode ---------- */
    $$('select[data-type-select]').forEach((sel) => {
        const f = sel.closest('form');
        const apply = () => $$('[data-types]', f).forEach((el) => el.classList.toggle('hidden', !el.dataset.types.split(',').includes(sel.value)));
        sel.addEventListener('change', apply);
        apply();
    });
})();
