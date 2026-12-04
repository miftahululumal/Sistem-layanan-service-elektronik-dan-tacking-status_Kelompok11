<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('code') · {{ config('app.name') }}</title>
<script src="{{ asset('theme-init.js') }}"></script>
@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body>
<div class="aurora"><i></i><i></i><i></i></div><canvas class="particles"></canvas>
<main class="min-h-screen grid place-items-center p-6 text-center">
    <div class="glass p-10 max-w-lg fade-up">
        <p class="font-display text-8xl font-bold text-gradient float">@yield('code')</p>
        <h1 class="text-2xl font-bold mt-4">@yield('title')</h1>
        <p class="text-muted mt-2">@yield('message')</p>
        <div class="flex justify-center gap-3 mt-7"><a class="btn btn-primary" href="{{ url('/') }}">Ke Beranda</a><a class="btn" href="javascript:history.back()">Kembali</a></div>
    </div>
</main>
</body></html>
