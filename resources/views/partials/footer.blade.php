
@php
    $c = config('contact');
    $compact = $compact ?? false;

    $wa = preg_replace('/\D/', '', (string) ($c['whatsapp'] ?? ''));
    if (str_starts_with($wa, '0')) { $wa = '62'.substr($wa, 1); }

    $handle = function ($v) {
        $v = ltrim(trim((string) $v), '@');

        return preg_match('/^[A-Za-z0-9._]{1,50}$/', $v) ? $v : null;
    };

    $ig = $handle($c['instagram'] ?? null);
    $xx = $handle($c['x'] ?? null);
    $fbRaw = trim((string) ($c['facebook'] ?? ''));
    $fb = preg_match('/^[A-Za-z0-9.\-]{1,80}$/', $fbRaw) ? $fbRaw : null;

    $waText = rawurlencode('Halo '.config('app.name').', saya ingin bertanya tentang service.');
    $hasAny = $wa || $ig || $fb || $xx;
@endphp

<footer class="ft {{ $compact ? 'compact' : '' }}" id="kontak">
    <div class="ft-in">
        <div class="ft-grid">

            {{-- BRAND --}}
            <div>
                
                {{-- LOGO FOOTER E-SERVICE --}}
                <div class="ft-brand">

                    <svg class="ft-logo-svg"
                        viewBox="0 0 340 100"
                        xmlns="http://www.w3.org/2000/svg">

                        <defs>
                            <linearGradient id="footerEsBlue"
                                x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#38e5ff"/>
                                <stop offset="50%" stop-color="#168aff"/>
                                <stop offset="100%" stop-color="#304cff"/>
                            </linearGradient>

                            <filter id="footerEsGlow">
                                <feGaussianBlur stdDeviation="3" result="blur"/>
                                <feMerge>
                                    <feMergeNode in="blur"/>
                                    <feMergeNode in="SourceGraphic"/>
                                </feMerge>
                            </filter>
                        </defs>

                        {{-- SMARTPHONE --}}
                        <g transform="rotate(12 48 48)"
                        filter="url(#footerEsGlow)">

                            <rect x="12" y="7"
                                width="65" height="86"
                                rx="13"
                                fill="#071b55"
                                stroke="url(#footerEsBlue)"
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
                                stroke="url(#footerEsBlue)"
                                stroke-width="4"
                                filter="url(#footerEsGlow)"/>

                        {{-- CAHAYA --}}
                        <circle cx="91" cy="37" r="5"
                                fill="#38e5ff"
                                filter="url(#footerEsGlow)"/>

                        {{-- PIXEL DIGITAL --}}
                        <rect x="83" y="2" width="7" height="7"
                            fill="#168aff"/>

                        <rect x="96" y="10" width="9" height="9"
                            fill="#38e5ff"/>

                        <rect x="81" y="19" width="6" height="6"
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

                </div>


                <p>Layanan service perangkat elektronik dengan pelacakan status yang transparan, dari penerimaan unit sampai siap diambil.</p>

            </div>

            {{-- INFORMASI --}}
            <div>
                <h4>Informasi</h4>
                <ul>
                    @if (! empty($c['address']))
                        <li>
                            <x-icon name="home" />
                            <span>{{ $c['address'] }}</span>
                        </li>
                    @endif

                    @if (! empty($c['hours']))
                        <li>
                            <x-icon name="clock" />
                            <span>{{ $c['hours'] }}</span>
                        </li>
                    @endif

                    @if (! empty($c['email']))
                        <li>
                            <x-icon name="mail" />
                            <span>{{ $c['email'] }}</span>
                        </li>
                    @endif

                    @if (empty($c['address']) && empty($c['hours']) && empty($c['email']))
                        <li>
                            <x-icon name="home" />
                            <span>Kunjungi toko kami untuk informasi lebih lanjut.</span>
                        </li>
                    @endif
                </ul>
            </div>

            {{-- SOSIAL MEDIA --}}
            <div>
                <h4>Ada pertanyaan? Chat kami</h4>

                @if ($hasAny)
                    <div class="ft-social">

                        {{-- WHATSAPP --}}
                        @if ($wa)
                            <a class="ft-btn wa"
                               href="https://wa.me/{{ $wa }}?text={{ $waText }}"
                               target="_blank"
                               rel="noopener noreferrer">

                                <i>
                                    <svg viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.8"
                                         stroke-linecap="round"
                                         stroke-linejoin="round">
                                        <path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.7-1.2A9 9 0 1 0 12 3z"/>
                                        <path d="M8.7 9c.2 2.7 2.6 5 5.3 5.3l1.2-1.3-1.9-1-.8.7a3.4 3.4 0 0 1-1.6-1.6l.7-.8-1-1.9z"/>
                                    </svg>
                                </i>

                                <span>
                                    WhatsApp
                                    <small>Balasan tercepat</small>
                                </span>
                            </a>
                        @endif

                        {{-- INSTAGRAM --}}
                        @if ($ig)
                            <a class="ft-btn ig"
                               href="https://instagram.com/{{ $ig }}"
                               target="_blank"
                               rel="noopener noreferrer">

                                <i>
                                    <svg viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.8">
                                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                                        <circle cx="12" cy="12" r="4"/>
                                        <circle cx="17.3" cy="6.7" r=".9"
                                                fill="currentColor"
                                                stroke="none"/>
                                    </svg>
                                </i>

                                <span>
                                    Instagram
                                    <small>{{ '@'.$ig }}</small>
                                </span>
                            </a>
                        @endif

                        {{-- FACEBOOK --}}
                        @if ($fb)
                            <a class="ft-btn fb"
                               href="https://facebook.com/{{ $fb }}"
                               target="_blank"
                               rel="noopener noreferrer">

                                <i>
                                    <svg viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.8"
                                         stroke-linecap="round"
                                         stroke-linejoin="round">
                                        <path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.6c0-.4.2-.6.6-.6z"/>
                                    </svg>
                                </i>

                                <span>
                                    Facebook
                                    <small>{{ $fb }}</small>
                                </span>
                            </a>
                        @endif

                        {{-- X TWITTER --}}
                        @if ($xx)
                            <a class="ft-btn xx"
                               href="https://x.com/{{ $xx }}"
                               target="_blank"
                               rel="noopener noreferrer">

                                <i>
                                    <svg viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor"
                                         stroke-width="2"
                                         stroke-linecap="round">
                                        <path d="M4 4l16 16"/>
                                        <path d="M20 4 4 20"/>
                                    </svg>
                                </i>

                                <span>
                                    X (Twitter)
                                    <small>{{ '@'.$xx }}</small>
                                </span>
                            </a>
                        @endif

                    </div>

                @else
                    <p>Hubungi kami langsung di toko untuk bertanya.</p>

                    @if (auth()->check() && auth()->user()->role->value === 'admin')
                        <p class="ft-hint">
                            Admin: isi <b>CONTACT_WHATSAPP</b>,
                            <b>CONTACT_INSTAGRAM</b>,
                            <b>CONTACT_FACEBOOK</b>, dan <b>CONTACT_X</b>
                            di file <b>.env</b> agar tombol chat muncul di sini.
                        </p>
                    @endif
                @endif
            </div>

        </div>

        {{-- COPYRIGHT --}}
        <p class="ft-copy">
            &copy; {{ date('Y') }} {{ config('app.name') }}
            — Sistem Layanan Service Elektronik &amp; Tracking Status.
        </p>

    </div>
</footer>
