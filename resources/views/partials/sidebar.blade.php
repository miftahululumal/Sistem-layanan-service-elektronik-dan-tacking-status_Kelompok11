@php
    $u = auth()->user();
    $menus = match ($u->role->value) {
        'customer' => [
            ['customer.dashboard', 'Dashboard', 'grid', 'customer.dashboard'],
            ['customer.service-orders.create', 'Ajukan Service', 'plus', 'customer.service-orders.create'],
            ['customer.service-orders.index', 'Tiket Saya', 'ticket', 'customer.service-orders.index|customer.tracking.*'],
            ['customer.bills.index', 'Tagihan', 'card', 'customer.bills.*'],
            ['customer.payments.index', 'Pembayaran', 'wallet', 'customer.payments.*'],
            ['customer.devices.index', 'Perangkat Saya', 'laptop', 'customer.devices.*'],
        ],
        'admin' => [
            ['admin.dashboard', 'Dashboard', 'grid', 'admin.dashboard'],
            ['admin.service-orders.index', 'Order Service', 'ticket', 'admin.service-orders.index|admin.service-orders.show|admin.service-orders.receipt'],
            ['admin.service-orders.create', 'Catat Offline', 'plus', 'admin.service-orders.create'],
            ['admin.customers.index', 'Pelanggan', 'users', 'admin.customers.*'],
            ['admin.technicians.index', 'Teknisi', 'wrench', 'admin.technicians.*'],
            ['admin.categories.index', 'Kategori', 'tag', 'admin.categories.*'],
            ['admin.brands.index', 'Merek', 'cpu', 'admin.brands.*'],
            ['admin.service-types.index', 'Jenis Layanan', 'list', 'admin.service-types.*'],
            ['admin.payments.index', 'Pembayaran', 'wallet', 'admin.payments.*'],
            ['admin.payment-channels.index', 'Metode Bayar', 'card', 'admin.payment-channels.*'],
            ['admin.reports.index', 'Laporan', 'chart', 'admin.reports.*'],
        ],
        'technician' => [
            ['technician.dashboard', 'Dashboard', 'grid', 'technician.dashboard'],
            ['technician.tasks.index', 'Tugas Saya', 'wrench', 'technician.tasks.*'],
        ],
        'owner' => [
            ['owner.dashboard', 'Dashboard', 'grid', 'owner.dashboard'],
            ['owner.reports.index', 'Laporan', 'chart', 'owner.reports.*|owner.orders.*'],
        ],
    };
    $unread = $u->unreadNotificationsCount();
    $pendingPay = $u->role->value === 'admin' ? \App\Models\Payment::where('payment_status', 'pending')->count() : 0;
    // lencana angka pada menu
    $badges = [];
    if ($u->role->value === 'admin') {
        $badges['admin.payments.index'] = $pendingPay;
    }
    if ($u->role->value === 'customer' && $u->customer) {
        $badges['customer.bills.index'] = \App\Support\Billing::unpaidOrders($u->customer)->count();          // tagihan belum lunas
        $badges['customer.payments.index'] = $u->notifications()->where('type', 'payment')->whereNull('read_at')->count();   // kabar pembayaran baru
    }
@endphp
<div class="overlay" id="overlay"></div>
<aside class="sidebar" id="sidebar">
    
<a href="{{ route('dashboard') }}"
   class="flex items-center px-1 shrink-0"
   style="text-decoration:none;">

    <svg viewBox="0 0 340 128"
         xmlns="http://www.w3.org/2000/svg"
         style="width:215px;height:auto;max-width:100%;display:block;">

        <defs>
            <linearGradient id="logoBlue" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#35e5ff"/>
                <stop offset="55%" stop-color="#168aff"/>
                <stop offset="100%" stop-color="#354cff"/>
            </linearGradient>

            <filter id="logoGlow">
                <feGaussianBlur stdDeviation="3" result="blur"/>
                <feMerge>
                    <feMergeNode in="blur"/>
                    <feMergeNode in="SourceGraphic"/>
                </feMerge>
            </filter>
        </defs>

        <!-- Smartphone miring -->
        <g transform="rotate(9 72 62)">
            <rect x="27" y="10" width="87" height="105"
                  rx="15"
                  fill="#071b53"
                  fill-opacity=".65"
                  stroke="url(#logoBlue)"
                  stroke-width="5"
                  filter="url(#logoGlow)"/>

            <rect x="35" y="18" width="71" height="89"
                  rx="10"
                  fill="#102b70"
                  fill-opacity=".8"/>

            
            <!-- Huruf E putih yang jelas -->
            <text x="70" y="77"
                text-anchor="middle"
                font-family="Arial, sans-serif"
                font-size="57"
                font-weight="900"
                font-style="italic"
                fill="#ffffff"
                stroke="#ffffff"
                stroke-width="1">
                E
            </text>

        </g>

        <!-- Orbit neon -->
        <path d="M8 79 C35 34 107 36 119 56
                 C133 81 63 104 17 91"
              fill="none"
              stroke="url(#logoBlue)"
              stroke-width="4"
              stroke-linecap="round"
              filter="url(#logoGlow)"/>

        <!-- Pixel -->
        <rect x="116" y="12" width="7" height="7" fill="#168aff"/>
        <rect x="130" y="26" width="9" height="9" fill="#35dcff"/>

        <!-- Cahaya orbit -->
        <circle cx="120" cy="54" r="5" fill="#35dcff"
                filter="url(#logoGlow)"/>

        <!-- Nama E-Service -->
        <text x="145" y="65"
              font-family="Arial, sans-serif"
              font-size="37"
              font-weight="bold"
              font-style="italic"
              fill="#35c5ff">E-</text>

        <text x="188" y="65"
                font-family="Arial, sans-serif"
                font-size="37"
                font-weight="bold"
                font-style="italic"
                fill="var(--fg, #172033)">Service</text>

        <!-- Tagline -->
        <text x="145" y="91"
              font-family="Arial, sans-serif"
              font-size="9"
              font-weight="bold"
              letter-spacing="2.3"
              fill="#35c5ff">
            TRACK • SERVICE • SOLUTION
        </text>

        <!-- Garis dekorasi -->
        <circle cx="282" cy="99" r="2" fill="#35c5ff"/>
        <circle cx="310" cy="84" r="2" fill="#35c5ff"/>

    </svg>

</a>

    <div class="glass !rounded-2xl p-3 flex items-center gap-3">
        <span class="w-10 h-10 rounded-xl bg-gradient-brand grid place-items-center text-white font-bold">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
        <div class="min-w-0"><p class="text-sm font-semibold truncate">{{ $u->name }}</p><p class="text-xs text-muted">{{ $u->role->label() }}</p></div>
    </div>
    <nav class="flex-1 overflow-y-auto space-y-1 -mx-1 px-1">
        @foreach ($menus as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs(...explode('|', $pattern)) ? 'active' : '' }}"><x-icon :name="$icon" />{{ $label }}@if (($badges[$route] ?? 0) > 0)<span class="dot">{{ $badges[$route] }}</span>@endif</a>
        @endforeach
        <div class="divider"></div>
        <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"><x-icon name="bell" />Notifikasi @if ($unread)<span class="dot">{{ $unread }}</span>@endif</a>
        <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"><x-icon name="user" />Profil &amp; Keamanan</a>
    </nav>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-link w-full" type="submit"><x-icon name="logout" />Keluar</button></form>
</aside>
