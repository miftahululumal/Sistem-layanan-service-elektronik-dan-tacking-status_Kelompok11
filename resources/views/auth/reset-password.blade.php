@extends('layouts.guest')
@section('title', 'Reset Password')
@section('content')
    <h1 class="text-3xl font-bold">Atur ulang password</h1>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4 mt-6">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field label="Email" name="email" type="email" :value="$request->email" required autofocus />
        <x-field label="Password baru" name="password" type="password" required autocomplete="new-password" />
        <x-field label="Ulangi password" name="password_confirmation" type="password" required autocomplete="new-password" />
        <button class="btn btn-primary w-full py-3" type="submit">Simpan password</button>
    </form>
@endsection
