<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <script src="{{ asset('theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('ui-extras.css') }}?v={{ @filemtime(public_path('ui-extras.css')) }}">
</head>
<body>
    <div class="aurora"><i></i><i></i><i></i></div>
    <canvas class="particles"></canvas>
    <div class="min-h-screen grid lg:grid-cols-2">
        {{-- Panel kiri: scene 3D --}}
        <section class="hidden lg:flex flex-col justify-between p-12 relative">
            {{-- LOGO E-SERVICE POJOK KIRI ATAS --}}
            <a href="{{ route('home') }}"
            class="flex items-center w-fit no-underline"
            aria-label="E-Service">

                <svg viewBox="0 0 340 100"
                    xmlns="http://www.w3.org/2000/svg"
                    style="width:250px; max-width:100%; height:auto; display:block;">

                    <defs>
                        <linearGradient id="guestEsBlue"
                            x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#38e5ff"/>
                            <stop offset="50%" stop-color="#168aff"/>
                            <stop offset="100%" stop-color="#304cff"/>
                        </linearGradient>

                        <filter id="guestEsGlow">
                            <feGaussianBlur stdDeviation="3" result="blur"/>
                            <feMerge>
                                <feMergeNode in="blur"/>
                                <feMergeNode in="SourceGraphic"/>
                            </feMerge>
                        </filter>
                    </defs>

                    {{-- SMARTPHONE --}}
                    <g transform="rotate(12 48 48)"
                    filter="url(#guestEsGlow)">
                        <rect x="12" y="7" width="65" height="86"
                            rx="13" fill="#071b55"
                            stroke="url(#guestEsBlue)" stroke-width="4"/>

                        <rect x="19" y="15" width="51" height="68"
                            rx="7" fill="#0a2877"/>

                        {{-- HURUF E --}}
                        <path d="M29 38 H60 L54 46 H35
                                L31 53 H57 L51 61 H27"
                            fill="none" stroke="#ffffff"
                            stroke-width="7" stroke-linejoin="round"/>

                        <path d="M32 73 H55"
                            stroke="#38dfff" stroke-width="2"
                            stroke-linecap="round"/>
                    </g>

                    {{-- ORBIT --}}
                    <ellipse cx="47" cy="53" rx="55" ry="19"
                            transform="rotate(-17 47 53)"
                            fill="none" stroke="url(#guestEsBlue)"
                            stroke-width="4"
                            filter="url(#guestEsGlow)"/>

                    <circle cx="91" cy="37" r="5"
                            fill="#38e5ff" filter="url(#guestEsGlow)"/>

                    {{-- PIXEL --}}
                    <rect x="83" y="2" width="7" height="7" fill="#168aff"/>
                    <rect x="96" y="10" width="9" height="9" fill="#38e5ff"/>
                    <rect x="81" y="19" width="6" height="6" fill="#168aff"/>

                    {{-- NAMA BRAND --}}
                    <text x="112" y="53"
                        font-family="Arial, sans-serif"
                        font-size="36" font-weight="800"
                        font-style="italic" fill="#ffffff">
                        <tspan fill="#38caff">E-</tspan>Service
                    </text>

                    {{-- TAGLINE --}}
                    <text x="115" y="82"
                        font-family="Arial, sans-serif"
                        font-size="10" font-weight="bold"
                        letter-spacing="2.2" fill="#38caff">
                        TRACK • SERVICE • SOLUTION
                    </text>

                </svg>
            </a>

            <div class="grid place-items-center py-10">
                <div class="relative" style="width:230px;height:230px">
                    <div class="orbit"><div class="slot" style="--a:0deg"><span class="chip"><x-icon name="wrench" class="w-5 h-5" /></span></div><div class="slot" style="--a:120deg"><span class="chip"><x-icon name="cpu" class="w-5 h-5" /></span></div><div class="slot" style="--a:240deg"><span class="chip"><x-icon name="shield" class="w-5 h-5" /></span></div></div>
                    <div class="orbit rev"><div class="slot" style="--a:60deg"><span class="chip"><x-icon name="ticket" class="w-5 h-5" /></span></div><div class="slot" style="--a:200deg"><span class="chip"><x-icon name="star" class="w-5 h-5" /></span></div></div>
                    <div class="scene float"><div class="cube">
                        <div class="face f1"><x-icon name="laptop" /></div><div class="face f2"><x-icon name="printer" /></div><div class="face f3"><x-icon name="tv" /></div>
                        <div class="face f4"><x-icon name="speaker" /></div><div class="face f5"><x-icon name="monitor" /></div><div class="face f6"><x-icon name="phone" /></div>
                    </div></div>
                </div>
            </div>
            <div>
                <h2 class="text-4xl font-bold leading-tight">Pantau service perangkat Anda,<br><span class="text-gradient">real-time &amp; transparan.</span></h2>
                <p class="text-muted mt-3 max-w-md">Dari penerimaan unit, diagnosis, persetujuan biaya, hingga siap diambil — semua tercatat dalam satu tiket.</p>
            </div>
        </section>
        {{-- Panel kanan: form --}}
        <section class="flex items-center justify-center p-5 sm:p-10">
            <div class="w-full max-w-md fade-up">
                <div class="flex items-center justify-between mb-6 lg:hidden">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 font-display font-bold"><span class="w-9 h-9 rounded-xl bg-gradient-brand grid place-items-center text-white"><x-icon name="zap" class="w-5 h-5" /></span>E-Service</a>
                </div>
                <div class="glass p-7 sm:p-9 tilt">
                    @yield('content')
                </div>
                <div class="flex items-center justify-between mt-5 text-sm text-muted">
                    <a href="{{ route('home') }}" class="hover:text-fg">&larr; Beranda</a>
                </div>
            </div>
        </section>
    </div>
    @include('partials.flash')
    <script src="{{ asset('ui-extras.js') }}?v={{ @filemtime(public_path('ui-extras.js')) }}" defer></script>
</body>
</html>
