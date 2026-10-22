<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Services\Shipping\ShippingService;
use App\Support\Phone;
use App\Support\Settings;
use App\Support\ShippingSchedule;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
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
use Illuminate\Support\Arr;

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

        // kunci Settings datar ('store.name'), state form bersarang (data.store.name): tanpa undot semua field terbuka
        // KOSONG, dan menyimpan form kosong itu menimpa pengaturan lama (ditemukan 16 Okt 2026)
        $this->form->fill(Arr::undot($all));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan')
                    // tab yang tidak muat (ponsel) masuk menu "lainnya", bukan bilah yang menggulir mendatar
                    // dengan tab tersembunyi (heuristic STANDAR C)
                    ->scrollable(false)
                    // Filament 5.10 tidak menutup menu itu sesudah butirnya diklik mouse atau jari, jadi menu tetap
                    // menutupi form (terukur 16 Okt 2026: 9 butir masih terbuka 1,5 detik sesudah memilih). Menutup
                    // saja tidak cukup: Filament membukanya lagi selama focus masih di butir overflow, jadi focus
                    // dipindah ke pemicu menu (yang kini bertuliskan tab terpilih) lebih dulu. Hanya klik pointer
                    // (detail > 0); Enter dari keyboard tetap memakai alur focus bawaan Filament.
                    ->extraAlpineAttributes([
                        'x-on:click' => 'if ($event.detail > 0 && $event.target.closest(\'.fi-sc-tabs-header-overflow-open\')) { $nextTick(() => { getOverflowTrigger()?.focus({ preventScroll: true }); closeOverflow() }) }',
                    ])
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

                                Section::make('Jadwal kirim')
                                    ->description('Pesanan yang lunas sebelum jam ini dikirim hari itu juga, yang lunas sesudahnya dikirim di hari kirim berikutnya. Tampil di halaman produk, checkout, halaman pesanan, halaman Pengiriman, dan data yang dibaca Google.')
                                    ->schema([
                                        TimePicker::make('shipping.cutoff_time')
                                            ->label('Batas jam kirim hari yang sama')
                                            ->seconds(false)
                                            ->required()
                                            ->suffix('WIB'),
                                        CheckboxList::make('shipping.dispatch_days')
                                            ->label('Hari kirim')
                                            ->options(ShippingSchedule::DAYS)
                                            ->columns(4)
                                            ->minItems(1)
                                            ->required()
                                            ->validationMessages([
                                                'min' => 'Pilih minimal satu hari kirim.',
                                            ]),
                                    ])
                                    ->columns(2),

                                TextInput::make('returns.window_days')
                                    ->label('Batas waktu pengajuan retur')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(30)
                                    ->placeholder('2')
                                    ->suffix('hari kerja')
                                    ->helperText('Mengisi token {batas_retur} di halaman Kebijakan Pengembalian, Pengiriman, Syarat dan Ketentuan, serta FAQ, dan data kebijakan retur yang dibaca Google.'),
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
                                    ->helperText('Kosongkan semua untuk memakai semua metode yang aktif di dashboard Midtrans. Pilihan ini juga mengisi token {cara_bayar} di halaman toko dan FAQ.'),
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

                        Tab::make('Kasir dan soundbox')
                            ->schema([
                                Toggle::make('kasir.web_enabled')
                                    ->label('Kasir lewat web (/kasir)')
                                    ->helperText('Mati: halaman /kasir tidak bisa dibuka dan kasir memakai app kasir. Code-nya tetap ada, nyalakan lagi kapan saja.'),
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

                        Tab::make('SEO dan analitik')
                            ->schema([
                                TextInput::make('seo.ga4_id')
                                    ->label('Google Analytics 4: Measurement ID')
                                    ->placeholder('G-XXXXXXXXXX')
                                    ->maxLength(30)
                                    ->regex('/^\s*G-[A-Z0-9]{4,20}\s*$/i')
                                    ->validationMessages(['regex' => 'Format Measurement ID: G- lalu huruf dan angka, contoh G-XQL0WNBGSZ.'])
                                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtoupper(trim($state)) : null)
                                    ->helperText('Dari Google Analytics: Admin > Data streams > Web. Tag hanya terpasang di website production. Kosongkan untuk mematikan.'),
                                TextInput::make('seo.google_verification')
                                    ->label('Kode verifikasi Google Search Console')
                                    ->maxLength(255)
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::metaContent($state))
                                    ->helperText('Tidak perlu kalau domain sudah diverifikasi lewat DNS. Boleh tempel tag meta utuh, yang disimpan hanya isi content-nya.'),
                                TextInput::make('seo.bing_verification')
                                    ->label('Kode verifikasi Bing Webmaster Tools')
                                    ->maxLength(255)
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::metaContent($state))
                                    ->helperText('Hanya kalau Bing meminta tag meta msvalidate.01. Impor dari Google Search Console tidak butuh kode ini.'),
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

    /** Isi atribut content dari tag meta verifikasi yang ditempel utuh; teks biasa dipakai apa adanya. */
    public static function metaContent(?string $state): ?string
    {
        $state = trim((string) $state);
        if ($state === '') {
            return null;
        }
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $state, $m)) {
            return trim($m[1]);
        }

        return trim(strip_tags($state));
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
