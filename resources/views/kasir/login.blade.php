<x-layouts.kasir title="Masuk kasir">
    <main class="min-h-full flex items-center justify-center p-6">
        {{-- penanda dari KasirAuthController::rules() (heuristic STANDAR U); "Ingat saya" pilihan biasa, tanpa penanda --}}
        <form method="post" action="{{ route('kasir.login.submit') }}" class="w-full max-w-sm rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5" novalidate
              x-data x-on:input="bersihkanGalat($event.target)">
            @csrf
            <div class="text-center space-y-3">
                <img src="{{ asset('img/logo-192.png') }}" alt="" class="size-20 rounded-full mx-auto">
                <h1 class="heading-sm">Masuk kasir</h1>
            </div>
            <x-shop.keterangan-wajib />
            <div>
                <x-shop.label for="kl-email" :penanda="$penanda['email']">Email</x-shop.label>
                <input id="kl-email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="username" inputmode="email" autofocus
                       @if ($penanda['email'] === 'wajib') required aria-required="true" @endif @error('email') aria-invalid="true" aria-describedby="galat-email" @enderror>
                @error('email')<p id="galat-email" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
            </div>
            <div>
                <x-shop.label for="kl-password" :penanda="$penanda['password']">Password</x-shop.label>
                <input id="kl-password" name="password" type="password" class="field" autocomplete="current-password"
                       @if ($penanda['password'] === 'wajib') required aria-required="true" @endif @error('password') aria-invalid="true" aria-describedby="galat-password" @enderror>
                @error('password')<p id="galat-password" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-3 text-sm cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="accent-primary size-4" data-penanda="pilihan"> Ingat saya di tablet ini
            </label>
            <button type="submit" class="button button-primary w-full"><span class="relative z-[1]">Masuk</span></button>
        </form>
    </main>
</x-layouts.kasir>
