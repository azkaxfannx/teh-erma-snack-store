<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Services\Shipping\ShippingService;
use App\Support\Phone;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class StoreSettings extends Page
{
    use HasRoleAccess;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Pengaturan Toko';

    protected static ?string $navigationLabel = 'Pengaturan toko';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @return list<UserRole> */
    protected static function viewRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin];
    }

    /** @return list<UserRole> */
    protected static function manageRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin];
    }

    public function mount(): void
    {
        $all = Settings::all();

        if (! empty($all['store.whatsapp'])) {
            $all['store.whatsapp'] = Phone::display($all['store.whatsapp']);
        }

        $all['shipping.search_query'] = '';

        $this->form->fill($all);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan')
                    ->tabs([
                        Tab::make('Toko')
                            ->schema([
                                TextInput::make('store.name')
                                    ->label('Nama toko')
                                    ->required()
                                    ->maxLength(120),
                                TextInput::make('store.tagline')
                                    ->label('Tagline')
                                    ->maxLength(255),
                                Textarea::make('store.description')
                                    ->label('Deskripsi toko')
                                    ->helperText('Muncul di Google dan di halaman')
                                    ->rows(3)
                                    ->columnSpanFull(),
                                TextInput::make('store.legal_name')
                                    ->label('Nama badan hukum / usaha')
                                    ->maxLength(120),
                                TextInput::make('store.nib')
                                    ->label('NIB')
                                    ->maxLength(50),
                                TextInput::make('store.opening_hours')
                                    ->label('Jam operasional')
                                    ->maxLength(100),
                                TextInput::make('store.maps_url')
                                    ->label('Link Google Maps')
                                    ->url()
                                    ->maxLength(255),
                            ])
                            ->columns(2),

                        Tab::make('Kontak dan alamat')
                            ->schema([
                                TextInput::make('store.whatsapp')
                                    ->label('WhatsApp')
                                    ->required()
                                    ->rules([
                                        fn (): \Closure => function (string $attribute, $value, \Closure $fail): void {
                                            if (Phone::normalize($value) === null) {
                                                $fail('Nomor WhatsApp tidak valid. Masukkan nomor HP Indonesia yang aktif.');
                                            }
                                        },
                                    ]),
                                TextInput::make('store.email')
                                    ->label('Email')
                                    ->email()
                                    ->maxLength(120),
                                TextInput::make('store.address')
                                    ->label('Alamat')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('store.city')
                                    ->label('Kota / Kabupaten')
                                    ->maxLength(100),
                                TextInput::make('store.province')
                                    ->label('Provinsi')
                                    ->maxLength(100),
                                TextInput::make('store.postal_code')
                                    ->label('Kode pos')
                                    ->maxLength(10),
                                Section::make('Media sosial')
                                    ->schema([
                                        TextInput::make('social.instagram')
                                            ->label('Instagram')
                                            ->url()
                                            ->maxLength(255),
                                        TextInput::make('social.tiktok')
                                            ->label('TikTok')
                                            ->url()
                                            ->maxLength(255),
                                        TextInput::make('social.facebook')
                                            ->label('Facebook')
                                            ->url()
                                            ->maxLength(255),
                                        TextInput::make('social.shopee')
                                            ->label('Shopee')
                                            ->url()
                                            ->maxLength(255),
                                        TextInput::make('social.tokopedia')
                                            ->label('Tokopedia')
                                            ->url()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),
                            ])
                            ->columns(2),

                        Tab::make('Pengiriman')
                            ->schema([
                                Section::make('Asal pengiriman')
                                    ->description('Pencarian memakai kuota RajaOngkir harian, cari seperlunya.')
                                    ->schema([
                                        TextInput::make('shipping.search_query')
                                            ->label('Cari kecamatan / kota asal')
                                            ->placeholder('Ketik minimal 3 huruf, contoh: cilacap')
                                            ->suffixAction(
                                                Action::make('searchOrigin')
                                                    ->label('Cari')
                                                    ->icon('heroicon-m-magnifying-glass')
                                                    ->action(fn (StoreSettings $livewire) => $livewire->searchOrigin()),
                                            ),
                                        Select::make('shipping.origin_id')
                                            ->label('Pilih lokasi asal')
                                            ->options(function (Get $get): array {
                                                $searchResults = $get('shipping._search_results') ?? [];
                                                $currentId = $get('shipping.origin_id');
                                                $currentLabel = $get('shipping.origin_label');

                                                if ($currentId && $currentLabel && ! isset($searchResults[$currentId])) {
                                                    $searchResults[$currentId] = $currentLabel;
                                                }

                                                return $searchResults;
                                            })
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(function (Get $get, Set $set, ?int $state): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $searchResults = $get('shipping._search_results') ?? [];
                                                if (isset($searchResults[$state])) {
                                                    $set('shipping.origin_label', $searchResults[$state]);
                                                }
                                            }),
                                        TextInput::make('shipping.origin_label')
                                            ->label('Label asal pengiriman')
                                            ->disabled()
                                            ->dehydrated()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),

                                CheckboxList::make('shipping.couriers')
                                    ->label('Kurir aktif')
                                    ->options([
                                        'jne' => 'JNE',
                                        'jnt' => 'J&T Express',
                                        'sicepat' => 'SiCepat',
                                        'pos' => 'POS Indonesia',
                                        'anteraja' => 'AnterAja',
                                        'tiki' => 'TIKI',
                                        'ninja' => 'Ninja Xpress',
                                        'lion' => 'Lion Parcel',
                                        'ide' => 'ID Express',
                                    ])
                                    ->columns(3)
                                    ->minItems(1)
                                    ->required()
                                    ->validationMessages([
                                        'min' => 'Pilih minimal satu kurir pengiriman.',
                                    ]),

                                Toggle::make('shipping.pickup_enabled')
                                    ->label('Aktifkan ambil di toko (Pickup)'),

                                TextInput::make('shipping.packaging_weight_gram')
                                    ->label('Berat kemasan / packing tambahan')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->suffix('gram'),

                                TextInput::make('shipping.process_days')
                                    ->label('Waktu proses pesanan')
                                    ->helperText('Contoh: 1 sampai 2 hari kerja')
                                    ->maxLength(100),
                            ]),

                        Tab::make('Checkout dan pembayaran')
                            ->schema([
                                TextInput::make('checkout.payment_window_minutes')
                                    ->label('Batas waktu pembayaran')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(15)
                                    ->maxValue(10080)
                                    ->suffix('menit')
                                    ->helperText('Batas waktu bayar sebelum pesanan batal otomatis'),

                                TextInput::make('checkout.min_order_amount')
                                    ->label('Minimal belanja per pesanan')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->prefix('Rp'),

                                TextInput::make('checkout.max_qty_per_item')
                                    ->label('Maksimal jumlah per item per pesanan')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1),

                                CheckboxList::make('checkout.enabled_payments')
                                    ->label('Metode pembayaran aktif')
                                    ->options([
                                        'gopay' => 'GoPay dan QRIS GoPay',
                                        'shopeepay' => 'ShopeePay',
                                        'other_qris' => 'QRIS lain',
                                        'bca_va' => 'BCA Virtual Account',
                                        'bni_va' => 'BNI Virtual Account',
                                        'bri_va' => 'BRI Virtual Account',
                                        'permata_va' => 'Permata Virtual Account',
                                        'cimb_va' => 'CIMB Virtual Account',
                                        'echannel' => 'Mandiri Bill',
                                        'other_va' => 'VA bank lain',
                                        'indomaret' => 'Indomaret',
                                        'alfamart' => 'Alfamart',
                                        'credit_card' => 'Kartu kredit',
                                        'akulaku' => 'Akulaku',
                                        'kredivo' => 'Kredivo',
                                    ])
                                    ->columns(2)
                                    ->helperText('Kosongkan semua untuk memakai semua metode yang aktif di dashboard Midtrans.'),
                            ]),

                        Tab::make('Stok')
                            ->schema([
                                Toggle::make('stock.allow_negative')
                                    ->label('Boleh jual walau stok habis')
                                    ->helperText('Jika diaktifkan, pembeli tetap bisa memesan walau stok habis. Pesanan akan menunggu jadwal produksi berikutnya.'),
                            ]),

                        Tab::make('Reseller')
                            ->schema([
                                Toggle::make('reseller.enabled')
                                    ->label('Buka pendaftaran reseller'),
                                TextInput::make('reseller.min_first_order_qty')
                                    ->label('Minimal pcs order pertama reseller')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1),
                                Textarea::make('reseller.summary')
                                    ->label('Penjelasan reseller di website')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Beranda')
                            ->schema([
                                TextInput::make('home.announcement')
                                    ->label('Teks pengumuman bilah atas')
                                    ->helperText('Kosongkan untuk otomatis')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('home.hero_title')
                                    ->label('Judul hero beranda')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('home.hero_subtitle')
                                    ->label('Subjudul hero beranda')
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                                TextInput::make('home.hero_cta')
                                    ->label('Teks tombol CTA hero')
                                    ->maxLength(50),
                            ]),

                        Tab::make('Soundbox')
                            ->schema([
                                Toggle::make('soundbox.announce_cash')
                                    ->label('Bunyikan soundbox untuk transaksi kasir tunai'),
                            ]),

                        Tab::make('Pajak')
                            ->schema([
                                TextInput::make('tax.rate_percent')
                                    ->label('Tarif pajak UMKM (%)')
                                    ->numeric()
                                    ->default(0.5)
                                    ->suffix('%'),
                                TextInput::make('tax.exempt_threshold')
                                    ->label('Batas omzet bebas pajak (Rp per tahun)')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(500000000)
                                    ->prefix('Rp')
                                    ->helperText('Dipakai laporan Pajak UMKM sebagai hitungan bantu.'),
                            ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Simpan')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ])
                            ->key('form-actions'),
                    ]),
            ]);
    }

    public function searchOrigin(): void
    {
        $query = (string) data_get($this->data, 'shipping.search_query');
        if (mb_strlen(trim($query)) < 3) {
            Notification::make()
                ->warning()
                ->title('Ketik minimal 3 huruf untuk mencari asal pengiriman.')
                ->send();

            return;
        }

        /** @var ShippingService $shippingService */
        $shippingService = app(ShippingService::class);
        $results = $shippingService->searchDestinations($query);

        if (empty($results)) {
            Notification::make()
                ->warning()
                ->title('Lokasi tidak ditemukan.')
                ->send();

            return;
        }

        $options = collect($results)->pluck('label', 'id')->all();
        data_set($this->data, 'shipping._search_results', $options);
    }

    public function save(): void
    {
        abort_unless(static::canCreate(), 403);

        $formData = $this->form->getState();

        $saveData = [];
        foreach ($formData as $group => $values) {
            if (is_array($values) && ! array_is_list($values)) {
                foreach ($values as $subKey => $subValue) {
                    $key = "{$group}.{$subKey}";
                    if ($key === 'shipping.search_query' || $key === 'shipping._search_results') {
                        continue;
                    }

                    if ($key === 'store.whatsapp') {
                        $subValue = Phone::normalize((string) $subValue);
                    }

                    $saveData[$key] = $subValue;
                }
            } else {
                $key = $group;
                if ($key === 'shipping.search_query' || $key === 'shipping._search_results') {
                    continue;
                }

                if ($key === 'store.whatsapp') {
                    $values = Phone::normalize((string) $values);
                }

                $saveData[$key] = $values;
            }
        }

        Settings::setMany($saveData);

        Notification::make()
            ->success()
            ->title('Pengaturan disimpan. Website langsung memakai nilai baru.')
            ->send();
    }
}
