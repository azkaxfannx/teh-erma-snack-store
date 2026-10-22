@props(['title' => 'Kasir', 'appBar' => true])
{{-- Layout layar kasir tablet: layar penuh tanpa header toko, tidak diindeks mesin pencari. --}}
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#602A78">
    {{-- app kasir Android (app/lib/inti/jembatan.dart): login atau logout di satu tab memuat ulang tab lain, dan layar
         tablet tidak padam selama layar kasir terbuka. Di browser kedua meta ini tidak berefek apa pun --}}
    <meta name="teherma:akun" content="{{ \App\Support\Aplikasi::sidikAkun(auth()->user()) }}">
    <meta name="teherma:layar-menyala" content="aktif">
    <meta name="teherma:judul" content="{{ $title }}">
    @unless ($appBar)
        <meta name="teherma:app-bar" content="sembunyi">
    @endunless
    <title>{{ $title }} | {{ \App\Support\Settings::storeName() }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    @include('partials.ketikan-awal')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-cream-200 text-primary antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
