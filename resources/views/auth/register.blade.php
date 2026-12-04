@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
    <h1 class="text-3xl font-bold">Buat akun baru</h1>
    <p class="text-muted text-sm mt-1 mb-6">Daftar sebagai pelanggan untuk mengajukan &amp; melacak service.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-field label="Nama lengkap" name="name" required autofocus autocomplete="name" />
        <x-field label="Email (wajib Gmail)" name="email" type="email" required autocomplete="username" placeholder="nama@gmail.com" pattern="[A-Za-z0-9._]{6,30}@[Gg][Mm][Aa][Ii][Ll]\.[Cc][Oo][Mm]" title="Gunakan alamat Gmail, contoh: nama@gmail.com" hint="Hanya alamat @gmail.com yang dapat dipakai untuk mendaftar." />
        <x-field label="No. telepon / WhatsApp" name="phone" type="tel" required placeholder="08xxxxxxxxxx" />
        <x-field label="Alamat (opsional)" name="address" type="textarea" rows="2" />
        <div class="grid sm:grid-cols-2 gap-4">
            <x-field label="Password" name="password" type="password" required autocomplete="new-password" />
            <x-field label="Ulangi password" name="password_confirmation" type="password" required autocomplete="new-password" />
        </div>
        <p class="text-xs text-muted">Min. 8 karakter, kombinasi huruf besar, huruf kecil, dan angka.</p>
        <button class="btn btn-primary w-full py-3" type="submit">Daftar sekarang <x-icon name="arrow-right" class="w-4 h-4" /></button>
    </form>

    <p class="text-sm text-muted text-center mt-6">Sudah punya akun? <a href="{{ route('login') }}" class="text-brand2 font-semibold hover:underline">Masuk</a></p>
@endsection
