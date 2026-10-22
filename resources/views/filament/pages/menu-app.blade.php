{{--
    Tab Menu app admin (App\Filament\Pages\MenuApp). Komponen Filament plus style inline saja: CSS panel sudah dikompilasi,
    jadi kelas utility Tailwind bebas tidak dijamin ada. Tiap baris link biasa; di app, ketukannya membuka layar native baru.
--}}
<x-filament-panels::page>
    <div style="display: grid; gap: 1.25rem">
        @foreach ($this->grup() as $grup)
            <x-filament::section :heading="$grup['label']" compact>
                <ul style="display: grid; margin: -0.5rem 0" role="list">
                    @foreach ($grup['items'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" style="display: flex; align-items: center; gap: 0.875rem; min-height: 3rem; padding: 0.5rem 0">
                                @if ($item['icon'])
                                    {{ \Filament\Support\generate_icon_html($item['icon'], attributes: new \Illuminate\View\ComponentAttributeBag(['style' => 'width: 1.5rem; height: 1.5rem; flex-shrink: 0; color: var(--primary-600, #602a78)'])) }}
                                @endif
                                <span style="flex: 1">{{ $item['label'] }}</span>
                                @if (filled($item['badge']))
                                    <x-filament::badge>{{ $item['badge'] }}</x-filament::badge>
                                @endif
                                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedChevronRight, attributes: new \Illuminate\View\ComponentAttributeBag(['style' => 'width: 1.25rem; height: 1.25rem; flex-shrink: 0; opacity: .5'])) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endforeach

        <x-filament::section heading="Akun" compact>
            <ul style="display: grid; margin: -0.5rem 0" role="list">
                @if ($profil = filament()->getProfileUrl())
                    <li>
                        <a href="{{ $profil }}" style="display: flex; align-items: center; gap: 0.875rem; min-height: 3rem; padding: 0.5rem 0">
                            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedUserCircle, attributes: new \Illuminate\View\ComponentAttributeBag(['style' => 'width: 1.5rem; height: 1.5rem; flex-shrink: 0'])) }}
                            <span style="flex: 1">Profil dan password ({{ auth()->user()?->name }})</span>
                        </a>
                    </li>
                @endif
                <li>
                    {{-- logout = POST bercsrf (sama dengan menu akun Filament); konfirmasi dulu karena di HP mudah tersentuh --}}
                    <form method="post" action="{{ filament()->getLogoutUrl() }}" onsubmit="return confirm('Keluar dari akun ini?')">
                        @csrf
                        <button type="submit" style="display: flex; align-items: center; gap: 0.875rem; min-height: 3rem; padding: 0.5rem 0; width: 100%; text-align: left; color: rgb(190 18 60)">
                            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedArrowLeftEndOnRectangle, attributes: new \Illuminate\View\ComponentAttributeBag(['style' => 'width: 1.5rem; height: 1.5rem; flex-shrink: 0'])) }}
                            <span>Keluar</span>
                        </button>
                    </form>
                </li>
            </ul>
        </x-filament::section>
    </div>
</x-filament-panels::page>
