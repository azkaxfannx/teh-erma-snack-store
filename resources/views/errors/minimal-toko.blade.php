{{-- Kerangka halaman error mandiri: tanpa database, tanpa Vite, supaya tetap tampil saat penyebab error-nya justru di sana. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Teh Erma Snack</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
               font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #fbf6ee; color: #602a78; }
        main { max-width: 32rem; text-align: center; }
        img { width: 96px; height: 96px; border-radius: 9999px; }
        h1 { font-size: 2rem; line-height: 1.15; margin: 24px 0 12px; }
        p { font-size: 1rem; line-height: 1.7; margin: 0 0 24px; }
        a.tombol { display: inline-block; padding: 14px 24px; border: 2px solid #602a78; border-radius: 9999px; background: #ffb55c;
                   color: #602a78; font-weight: 700; text-decoration: none; box-shadow: -2px 6px #602a78; margin: 4px; }
        a.tombol:hover, a.tombol:focus-visible { background: #602a78; color: #fff; box-shadow: none; transform: translate(-2px, 6px); }
    </style>
</head>
<body>
    <main>
        <img src="/img/logo-192.png" alt="Teh Erma Snack">
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        @yield('actions')
    </main>
</body>
</html>
