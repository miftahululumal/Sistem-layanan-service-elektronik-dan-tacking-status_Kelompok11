/* E-Service Tracking — interaksi ringan tanpa framework (aman untuk CSP: tidak ada inline script / eval) */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- tema gelap / terang ---------- */
const applyTheme = (t) => {
    document.documentElement.setAttribute('data-theme', t);
    try { localStorage.setItem('theme', t); } catch (e) { /* storage dinonaktifkan */ }
};
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-theme-toggle]');
    if (b) applyTheme(document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
});

/* ---------- sidebar mobile ---------- */
const sb = $('#sidebar'), ov = $('#overlay');
const toggleSb = (open) => { sb?.classList.toggle('open', open); ov?.classList.toggle('open', open); };
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-sidebar-open]')) toggleSb(true);
    if (e.target.closest('[data-sidebar-close]') || e.target === ov) toggleSb(false);
});

/* ---------- dropdown ---------- */
document.addEventListener('click', (e) => {
    const dd = e.target.closest('[data-dropdown]');
    $$('[data-dropdown].open').forEach((d) => { if (d !== dd) d.classList.remove('open'); });
    if (dd && e.target.closest('[data-dropdown-trigger]')) dd.classList.toggle('open');
});
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { $$('[data-dropdown].open').forEach((d) => d.classList.remove('open')); toggleSb(false); } });

/* ---------- konfirmasi aksi ---------- */
document.addEventListener('submit', (e) => {
    const msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
});
/* cegah double-submit */
document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    $$('button[type=submit]', e.target).forEach((b) => setTimeout(() => { b.disabled = true; b.style.opacity = .6; }, 0));
});
window.addEventListener('pageshow', () => $$('button[type=submit]').forEach((b) => { b.disabled = false; b.style.opacity = ''; }));

/* ---------- toggle elemen (edit inline, panel) ---------- */
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle]');
    if (!t) return;
    e.preventDefault();
    $$(t.getAttribute('data-toggle')).forEach((el) => el.classList.toggle('hidden'));
});
/* tampilkan bagian form bila radio/select bernilai tertentu */
const syncShowIf = () => $$('[data-show-if]').forEach((el) => {
    const [name, val] = el.getAttribute('data-show-if').split('=');
    const ctl = $$(`[name="${name}"]`).find((c) => (c.type === 'radio' ? c.checked : true));
    const cur = ctl ? ctl.value : '';
    el.classList.toggle('hidden', val === '' ? cur !== '' : cur !== val);
});
document.addEventListener('change', syncShowIf);
syncShowIf();

/* ---------- toast otomatis hilang ---------- */
$$('.toast').forEach((t, i) => setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 450); }, 5200 + i * 600));

/* ---------- reveal on scroll + count-up + chart ---------- */
const fmt = (n, d = 0) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d }).format(n);
const countUp = (el) => {
    const to = parseFloat(el.dataset.count || '0'), d = parseInt(el.dataset.decimals || '0', 10);
    const pre = el.dataset.prefix || '', suf = el.dataset.suffix || '';
    if (reduce) { el.textContent = pre + fmt(to, d) + suf; return; }
    const t0 = performance.now(), dur = 1600;
    const tick = (t) => {
        const p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 4);
        el.textContent = pre + fmt(to * e, d) + suf;
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
};
const io = new IntersectionObserver((entries) => {
    entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const el = en.target;
        el.classList.add('in');
        if (el.hasAttribute('data-count')) countUp(el);
        $$('[data-count]', el).forEach(countUp);
        $$('.progress > span[data-w]', el).forEach((s) => { s.style.width = s.dataset.w + '%'; });
        $$('.donut .seg', el).forEach((c) => { c.style.strokeDasharray = c.dataset.dash; });
        const st = $('.stepper[data-p]', el); if (st) st.style.setProperty('--p', st.dataset.p);
        io.unobserve(el);
    });
}, { threshold: 0.18 });
$$('.reveal, [data-count], .bars, .donut').forEach((el) => io.observe(el));
$$('.progress > span[data-w]').forEach((s) => { const host = s.closest('.progress'); if (host && !host.closest('.reveal')) io.observe(host.parentElement); });
$$('.stepper[data-p]').forEach((s) => { if (!s.closest('.reveal')) io.observe(s); });
$$('.stepper[data-p]').forEach((s) => setTimeout(() => s.style.setProperty('--p', s.dataset.p), 350));

/* ---------- 3D tilt kartu mengikuti kursor ---------- */
if (!reduce && window.matchMedia('(hover: hover)').matches) {
    $$('.tilt').forEach((el) => {
        el.addEventListener('mousemove', (e) => {
            const r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
            el.style.transform = `perspective(900px) rotateY(${x * 12}deg) rotateX(${-y * 12}deg) translateZ(6px)`;
        });
        el.addEventListener('mouseleave', () => { el.style.transform = ''; });
    });
}
/* flip card untuk layar sentuh */
document.addEventListener('click', (e) => { const f = e.target.closest('.flip'); if (f && window.matchMedia('(hover: none)').matches) f.classList.toggle('flipped'); });

/* ---------- pratinjau gambar sebelum unggah ---------- */
document.addEventListener('change', (e) => {
    const inp = e.target.closest('input[type=file][data-preview]');
    if (!inp) return;
    const box = $(inp.dataset.preview);
    if (!box) return;
    box.innerHTML = '';
    [...inp.files].slice(0, 5).forEach((f) => {
        if (!f.type.startsWith('image/')) return;
        const img = document.createElement('img');
        img.className = 'img-thumb';
        img.src = URL.createObjectURL(f);
        img.onload = () => URL.revokeObjectURL(img.src);
        box.appendChild(img);
    });
});

/* ---------- partikel jaringan (kanvas latar) ---------- */
const cv = $('canvas.particles');
if (cv && !reduce) {
    const ctx = cv.getContext('2d');
    let w, h, pts = [], mouse = { x: -999, y: -999 };
    const N = () => Math.min(70, Math.floor((w * h) / 22000));
    const resize = () => {
        w = cv.width = window.innerWidth; h = cv.height = window.innerHeight;
        pts = Array.from({ length: N() }, () => ({ x: Math.random() * w, y: Math.random() * h, vx: (Math.random() - .5) * .35, vy: (Math.random() - .5) * .35 }));
    };
    window.addEventListener('resize', resize);
    window.addEventListener('mousemove', (e) => { mouse = { x: e.clientX, y: e.clientY }; });
    const col = () => getComputedStyle(document.documentElement).getPropertyValue('--brand-2').trim() || '#22d3ee';
    const loop = () => {
        ctx.clearRect(0, 0, w, h);
        const c = col();
        ctx.fillStyle = c;
        pts.forEach((p, i) => {
            p.x += p.vx; p.y += p.vy;
            if (p.x < 0 || p.x > w) p.vx *= -1;
            if (p.y < 0 || p.y > h) p.vy *= -1;
            const dm = Math.hypot(p.x - mouse.x, p.y - mouse.y);
            if (dm < 140) { p.x += (p.x - mouse.x) * .008; p.y += (p.y - mouse.y) * .008; }
            ctx.globalAlpha = .8; ctx.beginPath(); ctx.arc(p.x, p.y, 1.6, 0, 7); ctx.fill();
            for (let j = i + 1; j < pts.length; j++) {
                const q = pts[j], d = Math.hypot(p.x - q.x, p.y - q.y);
                if (d < 130) { ctx.globalAlpha = (1 - d / 130) * .35; ctx.strokeStyle = c; ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y); ctx.stroke(); }
            }
        });
        requestAnimationFrame(loop);
    };
    resize(); loop();
}
