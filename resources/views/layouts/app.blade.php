<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <script src="{{ asset('theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('ui-extras.css') }}?v={{ @filemtime(public_path('ui-extras.css')) }}">
    @stack('head')
</head>
<body>
    <div class="aurora"><i></i><i></i><i></i></div>
    <canvas class="particles"></canvas>
    @include('partials.sidebar')
    <div class="main-shell">
        <header class="topbar no-print">
            <div class="flex items-center gap-3 px-4 lg:px-8 h-16">
                <button class="btn btn-sm lg:hidden" data-sidebar-open aria-label="Menu"><x-icon name="menu" /></button>
                <p class="font-display font-semibold hidden sm:block">@yield('heading', 'Dashboard')</p>
                <div class="ml-auto flex items-center gap-2">
                    <button class="btn btn-sm" data-theme-toggle aria-label="Ganti tema"><x-icon name="sun" class="w-4 h-4" /><x-icon name="moon" class="w-4 h-4" /></button>
                    @php $n = auth()->user()->unreadNotificationsCount(); @endphp
                    <div class="bell-wrap {{ $n > 0 ? 'has-unread' : '' }}">
                        <a class="btn btn-sm" href="{{ route('notifications.index') }}" aria-label="Notifikasi{{ $n > 0 ? ', '.$n.' belum dibaca' : '' }}"><x-icon name="bell" class="w-4 h-4" /></a>
                        @if ($n > 0)<span class="bell-badge" aria-hidden="true">{{ $n > 99 ? '99+' : $n }}</span>@endif
                    </div>
                    <div class="relative" data-dropdown>
                        <button class="btn btn-sm" data-dropdown-trigger><span class="w-6 h-6 rounded-lg bg-gradient-brand grid place-items-center text-white text-xs font-bold">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="hidden sm:inline max-w-[120px] truncate">{{ auth()->user()->name }}</span></button>
                        <div class="dropdown-menu glass">
                            <a href="{{ route('profile.edit') }}"><x-icon name="user" class="w-4 h-4" />Profil &amp; Keamanan</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout" class="w-4 h-4" />Keluar</button></form>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <main class="p-4 lg:p-8 max-w-7xl mx-auto">
            @yield('content')
        </main>
    </div>
    @include('partials.flash')
    <script src="{{ asset('ui-extras.js') }}?v={{ @filemtime(public_path('ui-extras.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
