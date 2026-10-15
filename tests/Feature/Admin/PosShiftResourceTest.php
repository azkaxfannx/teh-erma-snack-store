<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\PosShifts\Pages\ListPosShifts;
use App\Filament\Resources\PosShifts\Pages\ViewPosShift;
use App\Filament\Resources\PosShifts\PosShiftResource;
use App\Models\PosShift;
use App\Models\User;
use App\Models\Warehouse;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosShiftResourceTest extends TestCase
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

        $this->actingAs($owner)->get(PosShiftResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(PosShiftResource::getUrl('index'))->assertStatus(200);

        // Produksi 403 di PosShiftResource, tetapi 200 di CategoryResource
        $this->actingAs($produksi)->get(PosShiftResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_action_tutup_shift_mengisi_field_penutupan_dan_tersembunyi_sesudah_tutup(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $warehouse = Warehouse::factory()->create();

        $shift = PosShift::query()->create([
            'user_id' => $admin->id,
            'warehouse_id' => $warehouse->id,
            'opened_at' => now()->subHours(4),
            'opening_cash' => 100000,
        ]);

        $this->assertTrue($shift->isOpen());

        Livewire::test(ListPosShifts::class)
            ->assertTableActionVisible('closeShift', $shift)
            ->callTableAction('closeShift', $shift, [
                'counted_cash' => 100000,
                'notes' => 'Tutup tepat tanpa selisih',
            ])
            ->assertHasNoTableActionErrors();

        $shift->refresh();
        $this->assertFalse($shift->isOpen());
        $this->assertNotNull($shift->closed_at);
        $this->assertSame(100000, $shift->counted_cash);
        $this->assertSame(100000, $shift->expected_cash);
        $this->assertSame(0, $shift->difference);
        $this->assertSame('Tutup tepat tanpa selisih', $shift->notes);

        // Shift yang sudah tutup tidak menampilkan action itu lagi
        Livewire::test(ListPosShifts::class)
            ->assertTableActionHidden('closeShift', $shift);
    }

    public function test_action_tutup_shift_di_halaman_view_menghitung_selisih(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $warehouse = Warehouse::factory()->create();

        $shift = PosShift::query()->create([
            'user_id' => $admin->id,
            'warehouse_id' => $warehouse->id,
            'opened_at' => now()->subHours(2),
            'opening_cash' => 50000,
        ]);

        Livewire::test(ViewPosShift::class, ['record' => $shift->getKey()])
            ->assertActionVisible('closeShift')
            ->callAction('closeShift', [
                'counted_cash' => 45000,
                'notes' => 'Kurang 5000 untuk uang kembalian',
            ])
            ->assertHasNoActionErrors();

        $shift->refresh();
        $this->assertSame(50000, $shift->expected_cash);
        $this->assertSame(45000, $shift->counted_cash);
        $this->assertSame(-5000, $shift->difference);
    }
}
