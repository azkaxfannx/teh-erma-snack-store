<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\CustomerType;
use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Pricing\OrderPricing;
use App\Support\Money;
use App\Support\Phone;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pelanggan')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('channel')
                                ->label('Saluran')
                                ->options([
                                    OrderChannel::WhatsApp->value => OrderChannel::WhatsApp->getLabel(),
                                    OrderChannel::Offline->value => OrderChannel::Offline->getLabel(),
                                    OrderChannel::Marketplace->value => OrderChannel::Marketplace->getLabel(),
                                    OrderChannel::Reseller->value => OrderChannel::Reseller->getLabel(),
                                ])
                                ->default(OrderChannel::WhatsApp->value)
                                ->required(),
                            Select::make('customer_id')
                                ->label('Pelanggan lama')
                                ->relationship('customer', 'name')
                                ->searchable()
                                ->helperText('Pilih pelanggan lama supaya harga reseller atau agen ikut berlaku')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    if (! $state) {
                                        return;
                                    }
                                    $customer = Customer::query()->find($state);
                                    if ($customer) {
                                        $set('name', $customer->name);
                                        $set('phone', Phone::display($customer->phone));
                                        if ($customer->email) {
                                            $set('email', $customer->email);
                                        }
                                    }
                                }),
                            TextInput::make('name')
                                ->label('Nama')
                                ->required(),
                            TextInput::make('phone')
                                ->label('Nomor HP')
                                ->required()
                                ->rule(function () {
                                    return function (string $attribute, $value, \Closure $fail): void {
                                        if (Phone::normalize($value) === null) {
                                            $fail('Nomor HP tidak valid. Contoh: 0812-3456-7890.');
                                        }
                                    };
                                }),
                            TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Barang')
                    ->schema([
                        Repeater::make('items')
                            ->label('Daftar barang')
                            ->minItems(1)
                            ->addActionLabel('Tambah barang')
                            ->live()
                            ->schema([
                                Select::make('product_id')
                                    ->label('Produk')
                                    ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->distinct()
                                    ->rule(function (Get $get) {
                                        return function (string $attribute, $value, \Closure $fail) use ($get): void {
                                            $items = $get('../../items') ?? [];
                                            $productIds = array_filter(array_column($items, 'product_id'));
                                            $counts = array_count_values(array_map('strval', $productIds));
                                            if (($counts[(string) $value] ?? 0) > 1) {
                                                $fail('Produk tidak boleh dobel antar baris.');
                                            }
                                        };
                                    }),
                                TextInput::make('qty')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(1000)
                                    ->default(1)
                                    ->required()
                                    ->live(onBlur: true),
                            ])
                            ->columns(2),

                        TextInput::make('discount')
                            ->label('Diskon')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->prefix('Rp')
                            ->live(onBlur: true),

                        Placeholder::make('pricing_summary')
                            ->label('Ringkasan harga')
                            ->content(function (Get $get): HtmlString {
                                $items = $get('items') ?? [];
                                $cart = [];
                                foreach ($items as $item) {
                                    $productId = (int) ($item['product_id'] ?? 0);
                                    $qty = (int) ($item['qty'] ?? 0);
                                    if ($productId > 0 && $qty > 0) {
                                        $cart[$productId] = ($cart[$productId] ?? 0) + $qty;
                                    }
                                }

                                $customerId = $get('customer_id');
                                $customer = $customerId ? Customer::query()->find($customerId) : null;
                                $customerType = $customer?->type ?? CustomerType::Retail;

                                $fulfillment = $get('fulfillment') ?? Fulfillment::Delivery->value;
                                $shippingCost = $fulfillment === Fulfillment::Delivery->value ? (int) ($get('shipping_cost') ?? 0) : 0;
                                $discount = (int) ($get('discount') ?? 0);

                                $quote = app(OrderPricing::class)->quote($cart, $customerType, $shippingCost, $discount, onlyVisible: false);

                                $subtotal = Money::rupiah($quote->subtotal);
                                $discountFormatted = Money::rupiah($quote->discount);
                                $shippingFormatted = Money::rupiah($quote->shippingCost);
                                $total = Money::rupiah($quote->total);

                                return new HtmlString("
                                    <div class=\"space-y-1 text-sm\">
                                        <div>Subtotal: <strong>{$subtotal}</strong></div>
                                        <div>Diskon: <strong>{$discountFormatted}</strong></div>
                                        <div>Ongkir: <strong>{$shippingFormatted}</strong></div>
                                        <div class=\"text-base font-bold text-primary-600\">Total: {$total}</div>
                                    </div>
                                ");
                            }),
                    ]),

                Section::make('Pengiriman')
                    ->schema([
                        Select::make('fulfillment')
                            ->label('Cara terima')
                            ->options([
                                Fulfillment::Delivery->value => 'Dikirim',
                                Fulfillment::Pickup->value => 'Ambil sendiri',
                            ])
                            ->default(Fulfillment::Delivery->value)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if ($state === Fulfillment::Pickup->value) {
                                    $set('shipping_cost', 0);
                                }
                            }),

                        Grid::make(2)
                            ->visible(fn (Get $get): bool => ($get('fulfillment') ?? Fulfillment::Delivery->value) === Fulfillment::Delivery->value)
                            ->schema([
                                TextInput::make('recipient_name')
                                    ->label('Nama penerima')
                                    ->helperText('Kosongkan kalau sama dengan pelanggan'),

                                TextInput::make('recipient_phone')
                                    ->label('Nomor HP penerima')
                                    ->rule(function () {
                                        return function (string $attribute, $value, \Closure $fail): void {
                                            if ($value && Phone::normalize($value) === null) {
                                                $fail('Nomor HP tidak valid. Contoh: 0812-3456-7890.');
                                            }
                                        };
                                    }),

                                Textarea::make('address_line')
                                    ->label('Alamat')
                                    ->required(fn (Get $get): bool => ($get('fulfillment') ?? Fulfillment::Delivery->value) === Fulfillment::Delivery->value)
                                    ->columnSpanFull(),

                                TextInput::make('subdistrict')
                                    ->label('Kelurahan'),

                                TextInput::make('district')
                                    ->label('Kecamatan'),

                                TextInput::make('city')
                                    ->label('Kota atau kabupaten')
                                    ->required(fn (Get $get): bool => ($get('fulfillment') ?? Fulfillment::Delivery->value) === Fulfillment::Delivery->value),

                                TextInput::make('province')
                                    ->label('Provinsi'),

                                TextInput::make('postal_code')
                                    ->label('Kode pos'),

                                TextInput::make('courier_name')
                                    ->label('Kurir')
                                    ->datalist(['JNE', 'J&T', 'SiCepat', 'POS', 'AnterAja', 'TIKI', 'Gojek', 'Grab']),

                                TextInput::make('courier_service')
                                    ->label('Layanan'),

                                TextInput::make('shipping_cost')
                                    ->label('Ongkir')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->prefix('Rp')
                                    ->live(onBlur: true),
                            ]),
                    ]),

                Section::make('Catatan')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Catatan pembeli'),
                        Textarea::make('admin_notes')
                            ->label('Catatan admin (internal)'),
                    ]),
            ]);
    }
}
