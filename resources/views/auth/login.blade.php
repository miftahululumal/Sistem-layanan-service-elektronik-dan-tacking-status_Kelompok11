@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
    <h1 class="text-3xl font-bold">Selamat datang</h1>
    <p class="text-muted text-sm mt-1 mb-6">Masuk untuk melihat dashboard sesuai peran Anda.</p>

    @if (session('status'))<div class="badge badge-emerald mb-4">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4" autocomplete="on">
        @csrf
        <x-field label="Email" name="email" type="email" required autofocus autocomplete="username" placeholder="nama@email.com" />
        <x-field label="Password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••" />
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-muted cursor-pointer"><input type="checkbox" name="remember" class="accent-indigo-500"> Ingat saya</label>
            <a href="{{ route('password.request') }}" class="text-brand2 hover:underline">Lupa password?</a>
        </div>
        <button class="btn btn-primary w-full py-3" type="submit">Masuk <x-icon name="arrow-right" class="w-4 h-4" /></button>
    </form>

    <p class="text-sm text-muted text-center mt-6">Belum punya akun? <a href="{{ route('register') }}" class="text-brand2 font-semibold hover:underline">Daftar sebagai pelanggan</a></p>
@endsection
