<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — Layanan Service Elektronik &amp; Tracking Status</title>
    <meta name="description" content="Ajukan service perangkat elektronik secara online dan pantau statusnya real-time.">
    <script src="{{ asset('theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('ui-extras.css') }}?v={{ @filemtime(public_path('ui-extras.css')) }}">
</head>
<body>
<div class="aurora"><i></i><i></i><i></i></div>
<canvas class="particles"></canvas>


{{-- ===== NAVBAR ===== --}}
<header class="sticky top-0 z-40 topbar">
    <div class="max-w-7xl mx-auto px-4 lg:px-8 h-16 lp-bar">

        {{-- LOGO E-SERVICE TRACKING --}}
        <a href="{{ route('home') }}"
           class="flex items-center shrink-0 no-underline"
           aria-label="E-Service Tracking - Beranda">

            <svg viewBox="0 0 340 100"
                 xmlns="http://www.w3.org/2000/svg"
                 style="width:190px; height:auto; display:block;">

                <defs>
                    {{-- GRADIENT BIRU --}}
                    <linearGradient id="esBlue"
                        x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#38e5ff"/>
                        <stop offset="50%" stop-color="#168aff"/>
                        <stop offset="100%" stop-color="#304cff"/>
                    </linearGradient>

                    {{-- EFEK CAHAYA --}}
                    <filter id="esGlow"
                            x="-50%" y="-50%"
                            width="200%" height="200%">
                        <feGaussianBlur stdDeviation="3"
                                        result="blur"/>
                        <feMerge>
                            <feMergeNode in="blur"/>
                            <feMergeNode in="SourceGraphic"/>
                        </feMerge>
                    </filter>
                </defs>

                {{-- SMARTPHONE --}}
                <g transform="rotate(12 48 48)"
                   filter="url(#esGlow)">

                    <rect x="12" y="7"
                          width="65" height="86"
                          rx="13"
                          fill="#071b55"
                          stroke="url(#esBlue)"
                          stroke-width="4"/>

                    <rect x="19" y="15"
                          width="51" height="68"
                          rx="7"
                          fill="#0a2877"/>

                    {{-- HURUF E --}}
                    <path d="M29 38 H60 L54 46 H35
                             L31 53 H57 L51 61 H27"
                          fill="none"
                          stroke="#ffffff"
                          stroke-width="7"
                          stroke-linejoin="round"/>

                    <path d="M32 73 H55"
                          stroke="#38dfff"
                          stroke-width="2"
                          stroke-linecap="round"/>
                </g>

                {{-- ORBIT TRACKING --}}
                <ellipse cx="47" cy="53"
                         rx="55" ry="19"
                         transform="rotate(-17 47 53)"
                         fill="none"
                         stroke="url(#esBlue)"
                         stroke-width="4"
                         filter="url(#esGlow)"/>

                {{-- TITIK CAHAYA --}}
                <circle cx="91" cy="37" r="5"
                        fill="#38e5ff"
                        filter="url(#esGlow)"/>

                {{-- PIXEL DIGITAL --}}
                <rect x="83" y="2"
                      width="7" height="7"
                      fill="#168aff"/>

                <rect x="96" y="10"
                      width="9" height="9"
                      fill="#38e5ff"/>

                <rect x="81" y="19"
                      width="6" height="6"
                      fill="#168aff"/>
                
                {{-- NAMA BRAND --}}
                <text x="112" y="53"
                    font-family="Arial, sans-serif"
                    font-size="36"
                    font-weight="800"
                    font-style="italic"
                    fill="var(--fg, #172033)">
                    <tspan fill="#38caff">E-</tspan>Service
                </text>

                {{-- TAGLINE --}}
                <text x="115" y="82"
                    font-family="Arial, sans-serif"
                    font-size="10"
                    font-weight="bold"
                    letter-spacing="2.2"
                    fill="#38caff">
                    TRACK • SERVICE • SOLUTION
                </text>

            </svg>

        </a>

        {{-- MENU NAVIGASI --}}
        <nav class="lp-nav" aria-label="Menu utama">

            <a class="nav-link !py-2" href="#statistik">
                Statistik
            </a>

            <a class="nav-link !py-2" href="#cara-kerja">
                Cara Kerja
            </a>

            <a class="nav-link !py-2" href="#layanan">
                Layanan
            </a>

            <a class="nav-link !py-2" href="#kontak">
                Kontak
            </a>

        </nav>

        {{-- TOMBOL GANTI TEMA --}}
        <div class="lp-right">

            <button class="btn btn-sm"
                    data-theme-toggle
                    aria-label="Ganti tema">

                <x-icon name="sun" class="w-4 h-4" />
                <x-icon name="moon" class="w-4 h-4" />

            </button>

        </div>

    </div>
</header>

<main>
{{-- ===== HERO ===== --}}
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-12 pb-20 grid lg:grid-cols-2 gap-10 items-center">
    <div>
        <span class="badge badge-sky fade-up"><span class="live-dot"></span>&nbsp;Sistem tracking real-time</span>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold leading-[1.05] mt-5 fade-up" style="--d:1">Teknologi Cerdas <span class="text-gradient">untuk Servis Berkualitas.</span></h1>
        <p class="text-muted text-lg mt-5 max-w-xl fade-up" style="--d:2">Ajukan service online atau datang langsung. Setiap perangkat mendapat nomor tiket unik — pantau diagnosis, estimasi biaya, progres perbaikan, hingga siap diambil dari satu dashboard.</p>
        <div class="flex flex-wrap gap-3 mt-8 fade-up" style="--d:3">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary px-6 py-3">Buka Dashboard <x-icon name="arrow-right" class="w-4 h-4" /></a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primary px-6 py-3">Mulai Sekarang <x-icon name="arrow-right" class="w-4 h-4" /></a>
                <a href="{{ route('login') }}" class="btn px-6 py-3">Saya sudah punya akun</a>
            @endauth
        </div>
        <div class="flex flex-wrap gap-5 mt-8 text-sm text-muted fade-up" style="--d:4">
            <span class="flex items-center gap-2"><x-icon name="shield" class="w-4 h-4 text-emerald-400" />Data aman &amp; terenkripsi</span>
            <span class="flex items-center gap-2"><x-icon name="eye" class="w-4 h-4 text-sky-400" />Transparan tiap tahap</span>
            <span class="flex items-center gap-2"><x-icon name="clock" class="w-4 h-4 text-amber-400" />Notifikasi otomatis</span>
        </div>
    </div>

    {{-- scene 3D berputar --}}
    <div class="relative grid place-items-center min-h-[460px] fade-up" style="--d:2">
        <div class="relative" style="width:230px;height:230px">
            <div class="orbit">
                <div class="slot" style="--a:0deg"><span class="chip"><x-icon name="wrench" class="w-5 h-5" /></span></div>
                <div class="slot" style="--a:90deg"><span class="chip"><x-icon name="cpu" class="w-5 h-5" /></span></div>
                <div class="slot" style="--a:180deg"><span class="chip"><x-icon name="shield" class="w-5 h-5" /></span></div>
                <div class="slot" style="--a:270deg"><span class="chip"><x-icon name="zap" class="w-5 h-5" /></span></div>
            </div>
            <div class="orbit rev">
                <div class="slot" style="--a:45deg"><span class="chip"><x-icon name="ticket" class="w-5 h-5" /></span></div>
                <div class="slot" style="--a:165deg"><span class="chip"><x-icon name="star" class="w-5 h-5" /></span></div>
                <div class="slot" style="--a:285deg"><span class="chip"><x-icon name="clipboard" class="w-5 h-5" /></span></div>
            </div>
            <div class="scene float">
                <div class="cube">
                    <div class="face f1"><x-icon name="laptop" /></div><div class="face f2"><x-icon name="printer" /></div><div class="face f3"><x-icon name="tv" /></div>
                    <div class="face f4"><x-icon name="speaker" /></div><div class="face f5"><x-icon name="monitor" /></div><div class="face f6"><x-icon name="phone" /></div>
                </div>
            </div>
        </div>
        {{-- kartu tiket melayang --}}
        <div class="glass p-4 absolute left-0 top-6 w-56 float tilt hidden sm:block" style="--d:1;--r:-3deg">
            <div class="flex items-center justify-between"><span class="text-[11px] text-muted">TIKET</span><span class="badge badge-blue">Diperbaiki</span></div>
            <p class="font-display font-bold mt-1">SRV-20261125-007</p>
            <div class="progress mt-3"><span data-w="72" style="width:72%"></span></div>
        </div>
        <div class="glass p-4 absolute right-0 bottom-10 w-52 float tilt hidden sm:block" style="--d:3;--r:3deg">
            <div class="flex items-center gap-3"><span class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 grid place-items-center"><x-icon name="check" /></span><div><p class="text-xs text-muted">Estimasi disetujui</p><p class="font-bold">Rp 350.000</p></div></div>
        </div>
    </div>
</section>

{{-- ===== STATISTIK (kartu ala dashboard) ===== --}}
<section id="statistik" class="max-w-7xl mx-auto px-4 lg:px-8 pb-20">
    <div class="glass p-5 md:p-7 reveal scanline">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-xl font-bold flex items-center gap-2"><span class="live-dot"></span> Ringkasan Layanan</h2>
            <span class="text-xs text-muted">Data agregat, diperbarui otomatis</span>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
            <x-stat label="Service Selesai" :value="$stats['done']" icon="check" tint="#10b981" hint="berhasil diperbaiki" :d="1" />
            <x-stat label="Teknisi" :value="$stats['technicians']" icon="wrench" tint="#f59e0b" hint="siap membantu" :d="2" />
            <x-stat label="Rating Rata-rata" :value="$stats['rating']" icon="star" tint="#e879f9" suffix=" / 5" :decimals="1" hint="dari ulasan pelanggan" :d="3" />
        </div>
    </div>
</section>

{{-- ===== CARA KERJA ===== --}}
<section id="cara-kerja" class="max-w-7xl mx-auto px-4 lg:px-8 pb-24">
    <div class="text-center max-w-2xl mx-auto mb-12 reveal">
        <h2 class="text-3xl md:text-4xl font-bold">Alur yang <span class="text-gradient">jelas</span> dari awal sampai selesai</h2>
        <p class="text-muted mt-3">Empat langkah sederhana, semua terpantau lewat nomor tiket.</p>
    </div>
    <div class="grid md:grid-cols-4 gap-5 relative">
        @foreach ([['user', 'Daftar & Login', 'Buat akun pelanggan, tambahkan perangkat Anda.'], ['ticket', 'Ajukan Service', 'Pilih layanan, tulis keluhan, unggah foto. Tiket unik langsung terbit.'], ['clipboard', 'Diagnosis & Estimasi', 'Teknisi memeriksa, Anda menyetujui estimasi biaya dari akun.'], ['package', 'Siap Diambil', 'Pantau progres hingga unit siap diambil. Beri ulasan Anda.']] as $i => [$ic, $t, $d])
            <div class="glass p-6 reveal glass-hover tilt" style="--d: {{ $i }}">
                <div class="flex items-center justify-between mb-4"><span class="w-12 h-12 rounded-2xl bg-gradient-brand text-white grid place-items-center"><x-icon :name="$ic" class="w-6 h-6" /></span><span class="font-display text-5xl font-bold text-muted/30">0{{ $i + 1 }}</span></div>
                <h3 class="font-semibold text-lg">{{ $t }}</h3>
                <p class="text-sm text-muted mt-1.5">{{ $d }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== LAYANAN / KATEGORI ===== --}}
<section id="layanan" class="max-w-7xl mx-auto px-4 lg:px-8 pb-24">
    <div class="text-center max-w-2xl mx-auto mb-10 reveal">
        <h2 class="text-3xl md:text-4xl font-bold">Berbagai perangkat, <span class="text-gradient">satu tempat</span></h2>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @php $iconMap = ['laptop' => 'laptop', 'komputer' => 'monitor', 'printer' => 'printer', 'tv' => 'tv', 'televisi' => 'tv', 'monitor' => 'monitor', 'audio' => 'speaker', 'hp' => 'phone', 'ponsel' => 'phone']; @endphp
        @forelse ($categories as $i => $c)
            <div class="glass p-5 text-center reveal glass-hover tilt" style="--d: {{ $i % 4 }}">
                <span class="w-14 h-14 mx-auto rounded-2xl bg-surface2 text-brand2 grid place-items-center mb-3"><x-icon :name="$iconMap[strtolower($c->name)] ?? 'cpu'" class="w-7 h-7" /></span>
                <p class="font-semibold">{{ $c->name }}</p>
                @if ($c->description)<p class="text-xs text-muted mt-1">{{ \Illuminate\Support\Str::limit($c->description, 50) }}</p>@endif
            </div>
        @empty
            <p class="col-span-full text-center text-muted">Kategori perangkat akan tampil di sini.</p>
        @endforelse
    </div>
</section>

{{-- ===== TESTIMONI (marquee) ===== --}}
@if ($reviews->isNotEmpty())
<section class="pb-24">
    <div class="text-center mb-8 reveal"><h2 class="text-3xl font-bold">Kata <span class="text-gradient">pelanggan</span></h2></div>
    <div class="marquee reveal">
        <div class="marquee-track">
            @foreach ($reviews->concat($reviews) as $r)
                <div class="glass p-5 w-80 shrink-0">
                    <div class="flex gap-0.5 text-amber-400 mb-2">@for ($s = 0; $s < $r->rating; $s++)<x-icon name="star" class="w-4 h-4" />@endfor</div>
                    <p class="text-sm">{{ \Illuminate\Support\Str::limit($r->comment, 120) }}</p>
                    <p class="text-xs text-muted mt-3">— {{ \Illuminate\Support\Str::before($r->customer->name, ' ') }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== CTA ===== --}}
<section class="max-w-5xl mx-auto px-4 lg:px-8 pb-24">
    <div class="glass p-10 md:p-14 text-center reveal relative overflow-hidden">
        <h2 class="text-3xl md:text-4xl font-bold">Siap memantau service Anda?</h2>
        <p class="text-muted mt-3">Daftar gratis dan dapatkan tiket pertama Anda dalam hitungan menit.</p>
        <div class="flex justify-center gap-3 mt-7">
            @auth<a href="{{ route('dashboard') }}" class="btn btn-primary px-7 py-3">Buka Dashboard</a>@else<a href="{{ route('register') }}" class="btn btn-primary px-7 py-3">Daftar Gratis</a><a href="{{ route('login') }}" class="btn px-7 py-3">Masuk</a>@endauth
        </div>
    </div>
</section>
</main>

@include('partials.footer')
<script src="{{ asset('ui-extras.js') }}?v={{ @filemtime(public_path('ui-extras.js')) }}" defer></script>
</body>
</html>
