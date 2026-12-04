@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
    <h1 class="text-3xl font-bold">Lupa password?</h1>
    <p class="text-muted text-sm mt-1 mb-6">Masukkan email Anda, kami kirim tautan untuk mengatur ulang password.</p>
    @if (session('status'))<div class="badge badge-emerald mb-4">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-field label="Email" name="email" type="email" required autofocus />
        <button class="btn btn-primary w-full py-3" type="submit">Kirim tautan reset</button>
    </form>
    <p class="text-sm text-center mt-6"><a href="{{ route('login') }}" class="text-brand2 hover:underline">&larr; Kembali masuk</a></p>
@endsection
