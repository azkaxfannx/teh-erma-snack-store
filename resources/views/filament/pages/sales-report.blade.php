<x-filament-panels::page>
    {{-- Filter Rentang Tanggal dan Saluran --}}
    <div class="p-4 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label for="from" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Dari Tanggal
                </label>
                <input
                    type="date"
                    id="from"
                    wire:model.live="from"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                />
            </div>

            <div>
                <label for="until" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Sampai Tanggal
                </label>
                <input
                    type="date"
                    id="until"
                    wire:model.live="until"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                />
            </div>

            <div>
                <label for="channel" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Saluran Penjualan
                </label>
                <select
                    id="channel"
                    wire:model.live="channel"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                >
                    <option value="">Semua Saluran</option>
                    @foreach(\App\Enums\OrderChannel::cases() as $ch)
                        <option value="{{ $ch->value }}">{{ $ch->getLabel() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @php
        $summary = $this->summary;
        $products = $this->products;
        $channels = $this->channels;
    @endphp

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Omzet</span>
            <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mt-1">
                {{ \App\Support\Money::rupiah($summary['omzet']) }}
            </div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ $summary['orders_count'] }} pesanan ({{ $summary['pcs'] }} pcs)
            </div>
        </div>

        <div class="p-4 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Rata-rata per Pesanan</span>
            <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                {{ \App\Support\Money::rupiah($summary['average_order_value']) }}
            </div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Ongkir: {{ \App\Support\Money::rupiah($summary['shipping_cost']) }}
            </div>
        </div>

        <div class="p-4 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total HPP</span>
            <div class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">
                {{ \App\Support\Money::rupiah($summary['hpp']) }}
            </div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                @if($summary['pcs_without_cost'] > 0)
                    <span class="text-amber-600 dark:text-amber-400">{{ $summary['pcs_without_cost'] }} dari {{ $summary['pcs'] }} pcs belum punya HPP</span>
                @else
                    Semua pcs punya HPP
                @endif
            </div>
        </div>

        <div class="p-4 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Estimasi Laba Kotor</span>
            <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                {{ \App\Support\Money::rupiah($summary['laba_kotor']) }}
            </div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Dari baris ber-HPP
            </div>
        </div>
    </div>

    @if($summary['pcs_without_cost'] > 0)
        <div class="p-3 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-lg text-xs text-amber-800 dark:text-amber-300">
            Perhatian: {{ $summary['pcs_without_cost'] }} dari {{ $summary['pcs'] }} pcs belum punya HPP sehingga laba kotor dihitung dari produk yang HPP-nya diketahui saja.
        </div>
    @endif

    {{-- Tabel Produk Terlaris --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Penjualan per Produk</h3>
            <span class="text-xs text-gray-500">{{ $products->count() }} produk terjual</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3 text-right">Pcs</th>
                        <th class="px-4 py-3 text-right">Omzet</th>
                        <th class="px-4 py-3 text-right">HPP</th>
                        <th class="px-4 py-3 text-right">Laba Kotor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse($products as $p)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $p['name'] }}</div>
                                @if(!empty($p['sku']))
                                    <div class="text-xs text-gray-500">SKU: {{ $p['sku'] }}</div>
                                @endif
                                @if(($p['pcs_without_cost'] ?? 0) > 0)
                                    <div class="text-xs text-amber-600 dark:text-amber-400">
                                        {{ $p['pcs_without_cost'] }} pcs belum punya HPP
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-white">
                                {{ number_format($p['pcs'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-primary-600 dark:text-primary-400">
                                {{ \App\Support\Money::rupiah($p['omzet']) }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">
                                {{ \App\Support\Money::rupiah($p['hpp']) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                {{ \App\Support\Money::rupiah($p['laba_kotor']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                Tidak ada data penjualan produk dalam rentang ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabel Penjualan per Saluran --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Penjualan per Saluran</h3>
            <span class="text-xs text-gray-500">{{ $channels->count() }} saluran aktif</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3">Saluran</th>
                        <th class="px-4 py-3 text-right">Pesanan</th>
                        <th class="px-4 py-3 text-right">Pcs</th>
                        <th class="px-4 py-3 text-right">Omzet</th>
                        <th class="px-4 py-3 text-right">Ongkir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse($channels as $c)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                {{ $c['channel_label'] }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-900 dark:text-white">
                                {{ number_format($c['orders_count'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-900 dark:text-white">
                                {{ number_format($c['pcs'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-primary-600 dark:text-primary-400">
                                {{ \App\Support\Money::rupiah($c['omzet']) }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">
                                {{ \App\Support\Money::rupiah($c['ongkir']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                Tidak ada data penjualan per saluran dalam rentang ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
