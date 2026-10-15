<x-layouts.kasir title="Masuk kasir">
    <main class="min-h-full flex items-center justify-center p-6">
        <form method="post" action="{{ route('kasir.login.submit') }}" class="w-full max-w-sm rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5" novalidate>
            @csrf
            <div class="text-center space-y-3">
                <img src="{{ asset('img/logo-192.png') }}" alt="" class="size-20 rounded-full mx-auto">
                <h1 class="heading-sm">Masuk kasir</h1>
            </div>
            <div>
                <label for="kl-email" class="label">Email</label>
                <input id="kl-email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="username" required autofocus
                       @error('email') aria-invalid="true" aria-describedby="err-email" @enderror>
                @error('email')<p id="err-email" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="kl-password" class="label">Password</label>
                <input id="kl-password" name="password" type="password" class="field" autocomplete="current-password" required>
                @error('password')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-3 text-sm cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="accent-primary size-4"> Ingat saya di tablet ini
            </label>
            <button type="submit" class="button button-primary w-full"><span class="relative z-[1]">Masuk</span></button>
        </form>
    </main>
</x-layouts.kasir>
