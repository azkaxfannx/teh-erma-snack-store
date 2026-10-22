{{--
    Status pesanan untuk pembeli tamu. Status SELALU dari database (controller mengecek Status API Midtrans kalau masih
    menunggu), tidak pernah dari parameter redirect. Tombol bayar membuka popup Snap; sesudah popup ditutup halaman
    memeriksa status ringan tiap 4 detik selama 2 menit.
--}}
@php
    use App\Enums\OrderStatus;
    use App\Support\Money;
    $status = $order->status;
    $menunggu = $status === OrderStatus::PendingPayment;
    $batasBayar = $payment?->expires_at ?? $order->payment_due_at;
    $langkah = [
        ['Dibayar', $order->paid_at],
        ['Dikemas', $order->processed_at],
        $order->fulfillment === \App\Enums\Fulfillment::Pickup ? ['Diambil', $order->completed_at] : ['Dikirim', $order->shipped_at],
        ['Selesai', $order->completed_at],
    ];
    if ($order->fulfillment === \App\Enums\Fulfillment::Pickup) {
        unset($langkah[3]);
    }
    $waTanya = \App\Support\Phone::waLink($store['wa'], 'Halo '.$store['name'].', saya mau tanya soal pesanan '.$order->code.'.');
    // jadwal kirim (owner 22 Okt 2026: lunas sebelum jam cut-off dikirim hari itu juga); null kalau jadwalnya sudah lewat
    $jadwalKirim = in_array($status, [OrderStatus::Paid, OrderStatus::Processing], true)
        && $order->fulfillment !== \App\Enums\Fulfillment::Pickup && $order->paid_at
        ? \App\Support\ShippingSchedule::dispatchPhrase($order->paid_at) : null;
@endphp
<x-layouts.shop :title="'Pesanan '.$order->code" :noindex="true" :no-referrer="true" :ga-page-location="url('/pesanan/'.$order->code)">
    @if ($menunggu)
        <x-slot:head>
            <script src="{{ $snapJs }}" data-client-key="{{ $clientKey }}" defer></script>
        </x-slot:head>
    @endif

    <section class="container pt-12 pb-16 lg:pb-24"
             x-data="pesanan({ payUrl: @js(route('order.pay', [$order->code, $order->access_token])), statusUrl: @js(route('order.status', [$order->code, $order->access_token])), autoOpen: @js($menunggu && $justCreated && config('midtrans.is_production')) })">

        {{-- Kepala status --}}
        <div class="max-w-3xl mx-auto text-center space-y-4 pb-10">
            <p class="label">Pesanan {{ $order->code }} &middot; {{ $order->created_at->translatedFormat('d M Y, H.i') }} WIB</p>
            <h1 class="heading-lg">
                @switch($status)
                    @case(OrderStatus::PendingPayment) Tinggal bayar, ya @break
                    @case(OrderStatus::Paid) Pembayaran diterima @break
                    @case(OrderStatus::Processing) Pesananmu sedang dikemas @break
                    @case(OrderStatus::Shipped) Pesananmu dalam perjalanan @break
                    @case(OrderStatus::Completed) Pesanan selesai. Selamat ngemil! @break
                    @case(OrderStatus::Cancelled) Pesanan dibatalkan @break
                    @case(OrderStatus::Returned) Pesanan diretur @break
                    @default {{ $status->getLabel() }}
                @endswitch
            </h1>
            @if ($jadwalKirim)
                <p class="body-lg">Dijadwalkan dikirim {{ $jadwalKirim }}.</p>
            @endif
            @if ($justCreated)
                <p class="body-md rounded-2xl bg-accent-200 px-5 py-3 inline-block">Pesanan sudah tercatat. Simpan link halaman ini untuk cek status kapan saja.</p>
            @endif
        </div>

        <div class="grid lg:grid-cols-12 gap-gutter items-start">
            <div class="lg:col-span-7 space-y-8">
                {{-- Kotak bayar --}}
                @if ($menunggu)
                    <div class="rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5">
                        <div class="flex flex-wrap items-baseline justify-between gap-3">
                            <p class="text-lg font-medium">Total yang dibayar</p>
                            <p class="text-3xl font-bold tracking-tight">{{ Money::rupiah($order->total) }}</p>
                        </div>
                        @if ($batasBayar)
                            <p class="text-sm">Bayar sebelum <strong>{{ $batasBayar->translatedFormat('d M Y, H.i') }} WIB</strong>. Lewat dari itu pesanan batal otomatis dan stok dilepas.</p>
                        @endif
                        @if ($payment?->va_number)
                            <div class="rounded-2xl bg-cream-200 p-4 flex items-center justify-between gap-4" x-data="{ kabar: '' }">
                                <div>
                                    <p class="label !mb-1">{{ $payment->channelLabel() }}</p>
                                    <p class="text-xl font-bold tracking-wider tabular-nums">{{ $payment->va_number }}</p>
                                </div>
                                {{-- label tombol = hasil salin yang sebenarnya (salinTeks di app.js); gagal = salin manual dari angka di kiri --}}
                                <button type="button" class="button button-white button-sm" x-on:click="salinTeks(@js($payment->va_number)).then((ok) => { kabar = ok ? 'Tersalin' : 'Belum tersalin'; setTimeout(() => kabar = '', 2500) })">
                                    <span x-text="kabar || 'Salin'" aria-live="polite">Salin</span>
                                </button>
                            </div>
                        @endif
                        @unless (config('midtrans.is_production'))
                            {{-- Midtrans masih sandbox: pembayaran online belum bisa dibayar sungguhan, jadi jalan keluarnya WhatsApp --}}
                            <p class="text-sm rounded-2xl bg-accent-200 px-4 py-3">Pembayaran online sedang dalam proses aktivasi, jadi belum bisa menerima pembayaran sungguhan. Untuk membayar pesanan ini, <a href="{{ \App\Support\Phone::waLink($store['wa'], 'Halo '.$store['name'].', saya mau bayar pesanan '.$order->code.' ('.Money::rupiah($order->total).').') }}" target="_blank" rel="noopener" class="font-bold underline">chat kami lewat WhatsApp</a>.</p>
                        @endunless
                        <button type="button" class="button button-primary w-full !py-5" x-on:click="bayar()" x-bind:disabled="memuat">
                            <x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]" x-text="memuat ? 'Membuka pembayaran...' : 'Bayar sekarang'">Bayar sekarang</span><x-ikon name="sparkle" class="size-3" />
                        </button>
                        <p class="text-sm text-[#b42318]" x-show="pesan" x-text="pesan" role="alert" x-cloak></p>
                        <p class="text-sm text-center" x-show="memantau" x-cloak role="status">Mengecek status pembayaran...</p>
                        <p class="text-xs text-center">Pembayaran diproses Midtrans: QRIS, virtual account bank, atau e-wallet. Sudah bayar tapi status belum berubah? Tunggu sebentar lalu muat ulang halaman ini.</p>
                    </div>
                @endif

                {{-- Progres --}}
                @if ($status->isPaidLike())
                    <ol class="grid grid-cols-{{ count($langkah) }} gap-2" aria-label="Progres pesanan">
                        @foreach (array_values($langkah) as $i => [$nama, $waktu])
                            <li class="text-center space-y-2">
                                <span class="mx-auto size-10 rounded-full theme-border flex items-center justify-center {{ $waktu ? 'bg-accent' : 'bg-white opacity-40' }}">
                                    @if ($waktu)<x-ikon name="check" class="size-5" />@else<span class="font-bold">{{ $i + 1 }}</span>@endif
                                </span>
                                <span class="block text-sm font-bold">{{ $nama }}</span>
                                <span class="block text-xs text-night-sky-300">{{ $waktu?->translatedFormat('d M, H.i') ?? 'belum' }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @if ($order->tracking_number)
                    <div class="rounded-3xl bg-cream-500 p-6 flex flex-wrap items-center justify-between gap-4" x-data="{ kabar: '' }">
                        <div>
                            <p class="label !mb-1">Nomor resi {{ $order->courier_name }} {{ $order->courier_service }}</p>
                            <p class="text-xl font-bold tracking-wide">{{ $order->tracking_number }}</p>
                        </div>
                        <button type="button" class="button button-white button-sm" x-on:click="salinTeks(@js($order->tracking_number)).then((ok) => { kabar = ok ? 'Tersalin' : 'Belum tersalin'; setTimeout(() => kabar = '', 2500) })">
                            <span x-text="kabar || 'Salin resi'" aria-live="polite">Salin resi</span>
                        </button>
                    </div>
                @endif

                @if ($status === OrderStatus::Cancelled)
                    <div class="rounded-3xl bg-cream-500 p-6 space-y-2">
                        @if ($order->cancel_reason)<p><strong>Alasan:</strong> {{ $order->cancel_reason }}</p>@endif
                        @if ($paidPayment)
                            <p>Pembayaranmu sudah kami terima, jadi dananya kami kembalikan sesuai <a href="{{ route('page.fixed', 'kebijakan-pengembalian') }}" class="font-bold underline">Kebijakan Pengembalian</a>.</p>
                        @else
                            <p>Belum ada pembayaran yang masuk untuk pesanan ini. Mau pesan lagi? <a href="{{ route('products.index') }}" class="font-bold underline">Lihat camilan</a>.</p>
                        @endif
                    </div>
                @endif

                {{-- Barang --}}
                <div class="space-y-4">
                    <h2 class="heading-xs">Isi pesanan</h2>
                    <ul class="divide-y-2 divide-cream-500 border-y-2 border-cream-500">
                        @foreach ($order->items as $item)
                            <li class="flex items-center gap-4 py-4">
                                <span class="shrink-0 size-16 rounded-xl bg-cream-500 overflow-hidden">
                                    @if ($item->product?->image_url)<img src="{{ $item->product->image_url }}" alt="" class="size-full object-cover" loading="lazy">@endif
                                </span>
                                <span class="flex-1 min-w-0">
                                    <span class="block font-bold leading-tight">{{ $item->name }}</span>
                                    <span class="block text-sm text-night-sky-300">{{ $item->qty }} x {{ Money::rupiah($item->price) }}</span>
                                </span>
                                <span class="font-bold whitespace-nowrap">{{ Money::rupiah($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="space-y-2 text-sm max-w-sm ml-auto">
                        <div class="flex justify-between"><dt>Subtotal</dt><dd class="font-bold">{{ Money::rupiah($order->subtotal) }}</dd></div>
                        <div class="flex justify-between"><dt>Ongkir</dt><dd class="font-bold">{{ Money::rupiah($order->shipping_cost) }}</dd></div>
                        @if ($order->discount > 0)<div class="flex justify-between"><dt>Potongan</dt><dd class="font-bold">-{{ Money::rupiah($order->discount) }}</dd></div>@endif
                        <div class="flex justify-between border-t-2 border-cream-500 pt-2 text-lg"><dt class="font-bold">Total</dt><dd class="font-bold">{{ Money::rupiah($order->total) }}</dd></div>
                    </dl>
                </div>

                {{-- Ulasan: pesanan web yang sudah dikirim atau selesai. Satu ulasan per camilan, tayang sesudah dicek admin.
                     Penanda kolom dari OrderStatusController::reviewRules() (heuristic STANDAR U), error di kolomnya dan
                     diringkas dekat tombol (STANDAR F) --}}
                @if ($order->canBeReviewed())
                    @php
                        $bisaDiulas = $order->reviewableProductIds();
                        $itemUnik = $order->items->filter(fn ($i) => $i->product && ! $i->product->trashed())->unique('product_id')->values();
                    @endphp
                    <section id="ulasan" class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5 scroll-mt-28" aria-labelledby="judul-ulasan-pesanan">
                        <div class="space-y-2">
                            <h2 id="judul-ulasan-pesanan" class="heading-xs">Beri nilai camilanmu</h2>
                            <p class="text-sm">Ulasanmu membantu pembeli lain memilih camilan. Tayang di halaman produk sesudah dicek admin.</p>
                        </div>
                        @if (session('ulasan_terkirim'))
                            <p class="rounded-2xl bg-accent-200 px-5 py-3 font-medium" role="status">{{ session('ulasan_terkirim') }}</p>
                        @endif
                        {{-- nama camilan kiri, status kanan; nama panjang yang turun baris, status tetap rata kanan --}}
                        <ul class="space-y-2 text-sm" role="list">
                            @foreach ($itemUnik as $item)
                                @php $sudah = $order->reviews->firstWhere('product_id', $item->product_id); @endphp
                                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-3">
                                    <span class="font-bold">{{ $item->name }}</span>
                                    <span class="text-right">{{ $sudah ? ($sudah->is_published ? 'Sudah tayang' : 'Menunggu dicek admin') : 'Belum diulas' }}</span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($bisaDiulas)
                            <form method="post" action="{{ route('order.review', [$order->code, $order->access_token]) }}" class="space-y-4 border-t-2 border-cream-900/40 pt-5" novalidate
                                  x-data="{ nilai: @js((int) old('rating', 0)) }" x-on:input="bersihkanGalat($event.target)" x-on:change="bersihkanGalat($event.target)">
                                @csrf
                                <x-shop.keterangan-wajib />
                                @if (count($bisaDiulas) > 1)
                                    <div>
                                        <x-shop.label :for="$kolomUlasan['product_id'][1]" :penanda="\App\Support\Penanda::BAWAAN">{{ $kolomUlasan['product_id'][0] }}</x-shop.label>
                                        <select id="{{ $kolomUlasan['product_id'][1] }}" name="product_id" class="field" @error('product_id') aria-invalid="true" aria-describedby="galat-product_id" @enderror>
                                            @foreach ($itemUnik->whereIn('product_id', $bisaDiulas) as $item)
                                                <option value="{{ $item->product_id }}" @selected((int) old('product_id') === (int) $item->product_id)>{{ $item->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('product_id')<p id="galat-product_id" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                    </div>
                                @else
                                    <input type="hidden" name="product_id" value="{{ $bisaDiulas[0] }}">
                                    <p class="font-bold">{{ $itemUnik->firstWhere('product_id', $bisaDiulas[0])?->name }}</p>
                                    @error('product_id')<p id="galat-product_id" class="text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                @endif

                                {{-- radio asli (sr-only) di balik bintang 32 px: panah kiri/kanan, Tab, dan pembaca layar bekerja seperti
                                     radio biasa; cincin focus di bintang yang dipilih. Belum dipilih = garis ungu (kontras kontrol WCAG
                                     1.4.11; bintang pudar 25 persen dulu sekitar 1,6:1 di atas krem), terpilih = terisi --}}
                                <fieldset>
                                    <legend class="label">{{ $kolomUlasan['rating'][0] }}<x-shop.tanda :penanda="$penandaUlasan['rating']" /></legend>
                                    <div id="{{ $kolomUlasan['rating'][1] }}" class="flex gap-1 outline-none" role="radiogroup" aria-label="Nilai 1 sampai 5 bintang" tabindex="-1"
                                         @if ($penandaUlasan['rating'] === 'wajib') aria-required="true" @endif
                                         @error('rating') aria-invalid="true" aria-describedby="galat-rating" @enderror>
                                        @for ($i = 1; $i <= 5; $i++)
                                            {{-- radio transparan seukuran bintang (bukan sr-only 1x1): area tekan dan kotak focus pembaca
                                                 layar HP = 40x40 (audit-section 22 Okt 2026: "input.sr-only saat focus 1x1") --}}
                                            <label class="relative cursor-pointer rounded-lg p-1 text-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                                                <input type="radio" name="rating" value="{{ $i }}" class="absolute inset-0 m-0 size-full cursor-pointer appearance-none opacity-0" x-model.number="nilai" @checked((int) old('rating') === $i)>
                                                {{-- sintaks objek: Alpine juga MENCABUT kelas statis yang bernilai false, jadi fill-current dan
                                                     fill-transparent tidak pernah menempel bersamaan --}}
                                                <x-ikon name="star" class="size-8 stroke-current stroke-[1.5] [stroke-linejoin:round] transition-colors {{ (int) old('rating') >= $i ? 'fill-current' : 'fill-transparent' }}"
                                                        x-bind:class="{ 'fill-current': nilai >= {{ $i }}, 'fill-transparent': nilai < {{ $i }} }" />
                                                <span class="sr-only">{{ $i }} bintang</span>
                                            </label>
                                        @endfor
                                    </div>
                                    <p class="mt-1 text-sm" x-text="nilai ? nilai + ' dari 5 bintang' : 'Pilih 1 sampai 5 bintang'">Pilih 1 sampai 5 bintang</p>
                                    @error('rating')<p id="galat-rating" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                </fieldset>

                                <div>
                                    <x-shop.label :for="$kolomUlasan['author_name'][1]" :penanda="$penandaUlasan['author_name']">{{ $kolomUlasan['author_name'][0] }}</x-shop.label>
                                    <input id="{{ $kolomUlasan['author_name'][1] }}" name="author_name" type="text" autocomplete="given-name" maxlength="60" class="field"
                                           value="{{ old('author_name', \Illuminate\Support\Str::of((string) $order->customer_name)->trim()->explode(' ')->first()) }}"
                                           @if ($penandaUlasan['author_name'] === 'wajib') required aria-required="true" @endif
                                           @error('author_name') aria-invalid="true" aria-describedby="galat-author_name" @enderror>
                                    <p class="mt-1 text-xs">Nama ini tampil di halaman produk. Boleh nama depan saja.</p>
                                    @error('author_name')<p id="galat-author_name" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <x-shop.label :for="$kolomUlasan['body'][1]" :penanda="$penandaUlasan['body']">{{ $kolomUlasan['body'][0] }}</x-shop.label>
                                    <textarea id="{{ $kolomUlasan['body'][1] }}" name="body" rows="3" maxlength="1000" class="field" placeholder="Rasanya, kerenyahannya, kemasannya"
                                              @error('body') aria-invalid="true" aria-describedby="galat-body" @enderror>{{ old('body') }}</textarea>
                                    @error('body')<p id="galat-body" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                </div>
                                <x-shop.ringkasan-galat :kolom="$kolomUlasan" :galat="$errors" />
                                <button type="submit" class="button button-primary w-full"><x-ikon name="star" class="size-4" /><span class="relative z-[1]">Kirim ulasan</span></button>
                            </form>
                        @else
                            <p class="text-sm font-medium">Semua camilan di pesanan ini sudah kamu ulas. Terima kasih!</p>
                        @endif
                    </section>
                @endif
            </div>

            <aside class="lg:col-span-5 space-y-6">
                <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-4 text-sm">
                    @if ($order->fulfillment === \App\Enums\Fulfillment::Pickup)
                        <div>
                            <p class="label !mb-1">Ambil sendiri di</p>
                            <p class="font-medium">{{ $store['address'] }}</p>
                            @if ($store['hours'])<p>Jam buka: {{ $store['hours'] }}</p>@endif
                            {{-- jam buka 24 jam berlaku juga untuk ambil sendiri, dengan konfirmasi WhatsApp dulu (owner 22 Okt 2026) --}}
                            <p class="mt-2">Konfirmasi waktu ambil lewat <a href="{{ $waTanya }}" target="_blank" rel="noopener" class="font-bold underline underline-offset-2">WhatsApp</a> dulu, lalu tunjukkan nomor pesanan <strong>{{ $order->code }}</strong> saat mengambil.</p>
                        </div>
                    @else
                        <div>
                            <p class="label !mb-1">Dikirim ke</p>
                            <p class="font-bold">{{ $order->recipient_name }} &middot; {{ \App\Support\Phone::display($order->recipient_phone) }}</p>
                            <p>{{ $order->fullAddress() }}</p>
                        </div>
                        <div>
                            <p class="label !mb-1">Kurir</p>
                            <p>{{ trim($order->courier_name.' '.$order->courier_service) ?: strtoupper((string) $order->courier_code) }}@if ($order->courier_etd), estimasi {{ $order->courier_etd }}@endif</p>
                        </div>
                    @endif
                    @if ($paidPayment)
                        <div>
                            <p class="label !mb-1">Dibayar lewat</p>
                            <p>{{ $paidPayment->channelLabel() }} &middot; {{ $paidPayment->paid_at?->translatedFormat('d M Y, H.i') }}</p>
                        </div>
                    @endif
                    @if ($order->notes)
                        <div><p class="label !mb-1">Catatanmu</p><p>{{ $order->notes }}</p></div>
                    @endif
                </div>
                <a href="{{ $waTanya }}" target="_blank" rel="noopener" class="button button-white w-full">
                    <x-ikon name="whatsapp" class="size-5" /><span class="relative z-[1]">Tanya soal pesanan ini</span>
                </a>
            </aside>
        </div>
    </section>

    <x-slot:scripts>
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('pesanan', ({ payUrl, statusUrl, autoOpen }) => ({
                    memuat: false,
                    memantau: false,
                    pesan: '',
                    init() {
                        if (autoOpen) {
                            // tunggu snap.js selesai dimuat (script defer)
                            const coba = (n) => (window.snap ? this.bayar() : n > 0 && setTimeout(() => coba(n - 1), 300));
                            coba(20);
                        }
                    },
                    async bayar() {
                        this.memuat = true;
                        this.pesan = '';
                        try {
                            const res = await fetch(payUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || @js(csrf_token()), Accept: 'application/json' } });
                            const data = await res.json();
                            if (!data.ok) throw new Error(data.message || 'Pembayaran belum bisa dibuka.');
                            if (!window.snap) { window.location.href = data.redirect_url; return; }
                            window.snap.pay(data.token, {
                                onSuccess: () => this.pantau(),
                                onPending: () => this.pantau(),
                                onError: () => { this.pesan = 'Pembayaran gagal diproses. Coba lagi atau pilih cara bayar lain.'; },
                                onClose: () => this.pantau(),
                            });
                        } catch (e) {
                            this.pesan = e.message;
                        } finally {
                            this.memuat = false;
                        }
                    },
                    pantau() {
                        if (this.memantau) return;
                        this.memantau = true;
                        let sisa = 30;
                        const cek = async () => {
                            try {
                                const res = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
                                const data = await res.json();
                                if (data.status !== 'pending_payment') { window.location.reload(); return; }
                            } catch (e) {}
                            if (--sisa > 0) setTimeout(cek, 4000); else this.memantau = false;
                        };
                        cek();
                    },
                }));
            });
        </script>
        @if ($order->paid_at && ! in_array($status, [OrderStatus::Cancelled, OrderStatus::Returned], true))
            {{-- GA4 purchase, sekali per pesanan per browser (tanpa data pribadi pembeli) --}}
            <script>
                (function () {
                    if (!window.gtag) return;
                    var kunci = 'ga-purchase-' + @js($order->code);
                    try { if (localStorage.getItem(kunci)) return; localStorage.setItem(kunci, '1'); } catch (e) {}
                    gtag('event', 'purchase', @js(\App\Support\Analytics::purchase($order)));
                })();
            </script>
        @endif
    </x-slot:scripts>
</x-layouts.shop>
