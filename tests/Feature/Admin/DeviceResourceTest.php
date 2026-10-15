<?php

namespace Tests\Feature\Admin;

use App\Enums\DeviceType;
use App\Enums\SoundKind;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Devices\DeviceResource;
use App\Filament\Resources\Devices\Pages\CreateDevice;
use App\Filament\Resources\Devices\Pages\EditDevice;
use App\Filament\Resources\Devices\Pages\ListDevices;
use App\Models\Device;
use App\Models\SoundEvent;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeviceResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_list_200_untuk_owner_dan_admin_sementara_produksi_403(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(DeviceResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(DeviceResource::getUrl('index'))->assertStatus(200);

        // Produksi 403 di DeviceResource, tetapi 200 di CategoryResource
        $this->actingAs($produksi)->get(DeviceResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_create_soundbox_menyimpan_token_hash_dan_hint_dan_bisa_ditemukan(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateDevice::class)
            ->fillForm([
                'name' => 'HP Kasir Depan',
                'type' => DeviceType::Soundbox->value,
                'announce_web' => true,
                'announce_qris' => true,
                'announce_cash' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $device = Device::query()->where('name', 'HP Kasir Depan')->firstOrFail();
        $this->assertNotNull($device->token_hash);
        $this->assertSame(64, strlen($device->token_hash));
        $this->assertNotNull($device->token_hint);
        $this->assertSame(4, strlen($device->token_hint));
    }

    public function test_action_buat_token_baru_membuat_token_lama_hangus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $device = Device::query()->create([
            'name' => 'Soundbox Utama',
            'type' => DeviceType::Soundbox,
            'token_hash' => 'dummy',
            'is_active' => true,
        ]);

        $tokenLama = $device->issueToken();
        $this->assertNotNull(Device::findByToken($tokenLama));

        Livewire::test(ListDevices::class)
            ->callTableAction('regenerateToken', $device)
            ->assertHasNoTableActionErrors();

        $this->assertNull(Device::findByToken($tokenLama));

        $device->refresh();
        $this->assertNotSame(hash('sha256', $tokenLama), $device->token_hash);
    }

    public function test_action_tes_suara_membuat_sound_event_jenis_test(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $device = Device::query()->create([
            'name' => 'Soundbox Meja',
            'type' => DeviceType::Soundbox,
            'token_hash' => hash('sha256', 'test_token'),
            'is_active' => true,
        ]);

        $this->assertSame(0, SoundEvent::query()->where('kind', SoundKind::Test)->count());

        Livewire::test(ListDevices::class)
            ->callTableAction('testSound', $device)
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, SoundEvent::query()->where('kind', SoundKind::Test)->count());
        $event = SoundEvent::query()->where('kind', SoundKind::Test)->firstOrFail();
        $this->assertStringContainsString('Tes suara', $event->text);
    }

    public function test_edit_soundbox_mengubah_pengaturan(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $device = Device::query()->create([
            'name' => 'Soundbox Lama',
            'type' => DeviceType::Soundbox,
            'token_hash' => hash('sha256', 'dummy'),
            'announce_cash' => false,
            'is_active' => true,
        ]);

        Livewire::test(EditDevice::class, ['record' => $device->getKey()])
            ->fillForm([
                'name' => 'Soundbox Kasir 1',
                'announce_cash' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $device->refresh();
        $this->assertSame('Soundbox Kasir 1', $device->name);
        $this->assertTrue($device->announce_cash);
    }
}
