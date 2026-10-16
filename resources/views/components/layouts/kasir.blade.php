@props(['title' => 'Kasir'])
{{-- Layout layar kasir tablet: layar penuh tanpa header toko, tidak diindeks mesin pencari. --}}
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#602A78">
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
