{{--
    Soundbox web: HP atau tablet yang selalu menyala di dekat kasir. Token perangkat dibuat di panel (menu Soundbox),
    ditempel sekali di sini, disimpan di localStorage. Halaman menanyakan event tiap 2 detik dan membacakannya dengan
    suara Indonesia. Browser hanya mengizinkan suara sesudah disentuh, jadi ada tombol "Mulai dengarkan".
--}}
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#602A78">
    {{-- app kasir Android: layar tidak padam selama soundbox terbuka (Wake Lock API tidak ada di Android WebView). Suara
         dibacakan TextToSpeech Android lewat jembatan speechSynthesis app (app/lib/inti/jembatan.dart) --}}
    <meta name="teherma:layar-menyala" content="aktif">
    {{-- layar penuh ungu: app bar native tidak digambar, status bar mengikuti warna halaman --}}
    <meta name="teherma:app-bar" content="sembunyi">
    <title>Soundbox | {{ \App\Support\Settings::storeName() }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    @vite(['resources/css/app.css'])
</head>
<body class="h-full bg-primary text-white antialiased">
    <main class="min-h-full flex flex-col items-center justify-center gap-6 p-6 text-center">
        <img src="{{ asset('img/logo-192.png') }}" alt="" class="size-20 rounded-full">

        {{-- 1. pasang token --}}
        <section id="langkah-token" class="w-full max-w-sm space-y-4" hidden>
            <h1 class="heading-sm">Pasang soundbox</h1>
            <p class="text-white/85">Buka panel admin, menu Soundbox, buat perangkat, lalu tempel token-nya di sini.</p>
            {{-- satu kolom wajib (heuristic STANDAR U): bintang di label, kosong ditahan dengan kalimat di bawah kolom --}}
            <form id="form-token" class="space-y-3 text-left" novalidate>
                <label for="token" class="label !text-white">Token perangkat<x-shop.tanda penanda="wajib" class="!text-accent-200" /></label>
                <input id="token" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="sbx_..." class="field font-mono" required aria-required="true" aria-describedby="pesan-token">
                <button type="submit" class="button button-primary-solid w-full"><span class="relative z-[1]">Sambungkan</span></button>
            </form>
            <p id="pesan-token" class="text-sm text-accent-200" role="alert"></p>
        </section>

        {{-- 2. aktifkan suara --}}
        <section id="langkah-mulai" class="w-full max-w-sm space-y-4" hidden>
            <h1 class="heading-sm" id="nama-perangkat">Soundbox</h1>
            <p class="text-white/85">Ketuk tombol di bawah supaya HP boleh mengeluarkan suara. Biarkan halaman ini terbuka dan HP tetap menyala.</p>
            <button type="button" id="tombol-mulai" class="button button-primary-solid w-full"><span class="relative z-[1]">Mulai dengarkan</span></button>
        </section>

        {{-- 3. mendengarkan --}}
        <section id="langkah-dengar" class="w-full max-w-md space-y-5" hidden>
            <div class="flex items-center justify-center gap-3">
                <span id="lampu" class="size-3 rounded-full bg-[#3bbfad]"></span>
                <p id="status" class="font-bold">Mendengarkan</p>
            </div>
            <p id="teks-terakhir" class="heading-sm min-h-[3.5rem]" aria-live="polite">Menunggu pembayaran masuk...</p>
            <div class="flex flex-wrap justify-center gap-3">
                <button type="button" id="tombol-tes" class="button button-white button-sm"><span class="relative z-[1]">Tes suara</span></button>
                <button type="button" id="tombol-lepas" class="rounded-full px-4 py-2 text-sm underline underline-offset-4">Ganti token</button>
            </div>
            <ol id="riwayat" class="text-left rounded-2xl bg-white/10 divide-y divide-white/10 text-sm"></ol>
        </section>
    </main>

    <script>
        (() => {
            const KUNCI = 'soundbox.token.v1';
            const api = { events: @js(route('soundbox.events')), test: @js(route('soundbox.test')) };
            const el = (id) => document.getElementById(id);
            let token = null, terakhir = 0, berjalan = false, kunciLayar = null, suara = null, gagal = 0;
            try { token = localStorage.getItem(KUNCI); } catch (e) {}

            function tampil(langkah) {
                for (const id of ['langkah-token', 'langkah-mulai', 'langkah-dengar']) el(id).hidden = id !== langkah;
            }

            function pilihSuara() {
                const daftar = window.speechSynthesis ? speechSynthesis.getVoices() : [];
                suara = daftar.find((v) => v.lang === 'id-ID') || daftar.find((v) => v.lang && v.lang.startsWith('id')) || null;
            }
            if (window.speechSynthesis) { pilihSuara(); speechSynthesis.onvoiceschanged = pilihSuara; }

            function bunyi() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const o = ctx.createOscillator(), g = ctx.createGain();
                    o.frequency.value = 880; g.gain.value = 0.15;
                    o.connect(g); g.connect(ctx.destination); o.start(); o.stop(ctx.currentTime + 0.18);
                } catch (e) {}
            }

            function ucapkan(teks) {
                if (!window.speechSynthesis) return;
                const u = new SpeechSynthesisUtterance(teks);
                u.lang = 'id-ID'; u.rate = 1; if (suara) u.voice = suara;
                speechSynthesis.speak(u);
            }

            async function minta(url, opsi = {}) {
                return fetch(url, { ...opsi, headers: { Accept: 'application/json', Authorization: 'Bearer ' + token, ...(opsi.headers || {}) } });
            }

            function isiRiwayat(daftar) {
                el('riwayat').innerHTML = '';
                for (const e of daftar) {
                    const li = document.createElement('li');
                    li.className = 'flex justify-between gap-3 px-4 py-2';
                    const kiri = document.createElement('span'); kiri.textContent = e.text;
                    const kanan = document.createElement('span'); kanan.className = 'text-white/70 shrink-0'; kanan.textContent = e.at || '';
                    li.append(kiri, kanan);
                    el('riwayat').append(li);
                }
            }

            async function periksa() {
                if (!berjalan) return;
                try {
                    const res = await minta(api.events + '?after=' + terakhir);
                    if (res.status === 401) { lepas('Token tidak valid atau perangkat dinonaktifkan.'); return; }
                    const data = await res.json();
                    if (terakhir > 0) {
                        for (const e of data.events) { bunyi(); ucapkan(e.text); el('teks-terakhir').textContent = e.text; }
                    }
                    terakhir = Math.max(terakhir, data.latest_id || 0);
                    isiRiwayat(data.recent || []);
                    gagal = 0;
                    el('lampu').className = 'size-3 rounded-full bg-[#3bbfad]';
                    el('status').textContent = 'Mendengarkan';
                } catch (e) {
                    gagal++;
                    el('lampu').className = 'size-3 rounded-full bg-[#ff6a39]';
                    el('status').textContent = 'Terputus, mencoba lagi...';
                }
                setTimeout(periksa, gagal > 5 ? 10000 : 2000);
            }

            async function kunciLayarNyala() {
                try { if ('wakeLock' in navigator) kunciLayar = await navigator.wakeLock.request('screen'); } catch (e) {}
            }
            document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && berjalan) kunciLayarNyala(); });

            async function cekToken() {
                const res = await minta(api.events + '?after=0');
                if (!res.ok) throw new Error('Token tidak valid atau perangkat dinonaktifkan.');
                const data = await res.json();
                el('nama-perangkat').textContent = data.device ? data.device.name : 'Soundbox';
                terakhir = data.latest_id || 0;
            }

            function lepas(pesan) {
                berjalan = false;
                try { localStorage.removeItem(KUNCI); } catch (e) {}
                token = null;
                el('pesan-token').textContent = pesan || '';
                tampil('langkah-token');
            }

            el('form-token').addEventListener('submit', async (ev) => {
                ev.preventDefault();
                token = el('token').value.trim();
                if (!token) {
                    el('token').setAttribute('aria-invalid', 'true');
                    el('pesan-token').textContent = 'Tempel token perangkat dulu. Token dibuat di panel admin, menu Soundbox.';
                    el('token').focus();
                    return;
                }
                el('token').removeAttribute('aria-invalid');
                el('pesan-token').textContent = 'Menyambungkan...';
                try {
                    await cekToken();
                    try { localStorage.setItem(KUNCI, token); } catch (e) {}
                    el('pesan-token').textContent = '';
                    tampil('langkah-mulai');
                } catch (e) { el('pesan-token').textContent = e.message; }
            });

            el('tombol-mulai').addEventListener('click', () => {
                ucapkan('Soundbox aktif.');
                kunciLayarNyala();
                berjalan = true;
                tampil('langkah-dengar');
                periksa();
            });

            el('tombol-tes').addEventListener('click', async () => {
                try { await minta(api.test, { method: 'POST' }); } catch (e) {}
            });
            el('tombol-lepas').addEventListener('click', () => lepas(''));

            if (token) {
                cekToken().then(() => tampil('langkah-mulai')).catch((e) => lepas(e.message));
            } else {
                tampil('langkah-token');
            }
        })();
    </script>
</body>
</html>
