@extends('layouts.app')
@section('title', 'Profil')
@section('heading', 'Profil & Keamanan')
@section('content')
<x-page-head title="Profil & Keamanan" />
<div class="grid lg:grid-cols-2 gap-6">
    <form method="POST" action="{{ route('profile.update') }}" class="glass p-6 space-y-4">
        @csrf @method('PATCH')
        <h3 class="font-semibold">Data Akun</h3>
        <x-field label="Nama" name="name" :value="$user->name" required />
        <x-field label="Email" name="email" type="email" :value="$user->email" required />
        @if ($profile)
            <x-field label="Telepon" name="phone" :value="$profile->phone" />
            @if ($user->customer)<x-field label="Alamat" name="address" type="textarea" :value="$profile->address" />@endif
        @endif
        <button class="btn btn-primary" type="submit">Simpan</button>
    </form>
    <form method="POST" action="{{ route('password.update') }}" class="glass p-6 space-y-4 h-fit">
        @csrf @method('PUT')
        <h3 class="font-semibold flex items-center gap-2"><x-icon name="lock" class="w-5 h-5 text-brand2" />Ubah Password</h3>
        <div><label class="label">Password saat ini</label><input class="input" type="password" name="current_password" autocomplete="current-password" required>@if ($errors->updatePassword->has('current_password'))<p class="err">{{ $errors->updatePassword->first('current_password') }}</p>@endif</div>
        <div><label class="label">Password baru</label><input class="input" type="password" name="password" autocomplete="new-password" required>@if ($errors->updatePassword->has('password'))<p class="err">{{ $errors->updatePassword->first('password') }}</p>@endif</div>
        <div><label class="label">Ulangi password baru</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password" required></div>
        <button class="btn btn-primary" type="submit">Perbarui Password</button>
    </form>
</div>
@endsection
