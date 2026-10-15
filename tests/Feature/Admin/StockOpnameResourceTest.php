<?php

namespace Tests\Feature\Admin;

use App\Enums\StockMovementType;
use App\Filament\Resources\StockOpnames\Pages\CreateStockOpname;
use App\Filament\Resources\StockOpnames\Pages\EditStockOpname;
use App\Filament\Resources\StockOpnames\Pages\ListStockOpnames;
use App\Filament\Resources\StockOpnames\Pages\ViewStockOpname;
use App\Filament\Resources\StockOpnames\StockOpnameResource;
use App\Models\StockLevel;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockOpnameService;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockOpnameResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_list_200_untuk_owner_admin_dan_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(StockOpnameResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(StockOpnameResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(StockOpnameResource::getUrl('index'))->assertStatus(200);
    }

    public function test_produksi_tidak_melihat_action_posting_tetapi_admin_dan_owner_melihat(): void
    {
        $warehouse = $this->makeWarehouse();
        $this->makeProduct(10);
        $opname = app(StockOpnameService::class)->createDraft($warehouse->id, now()->toDateString());

        $produksi = User::factory()->produksi()->create();
        $admin = User::factory()->create();

        // Produksi membuka view/edit tidak melihat action posting
        $this->actingAs($produksi);
        Livewire::test(EditStockOpname::class, ['record' => $opname->getKey()])
            ->assertActionHidden('posting');
        Livewire::test(ViewStockOpname::class, ['record' => $opname->getKey()])
            ->assertActionHidden('posting');

        // Admin melihat action posting
        $this->actingAs($admin);
        Livewire::test(EditStockOpname::class, ['record' => $opname->getKey()])
            ->assertActionVisible('posting');
        Livewire::test(ViewStockOpname::class, ['record' => $opname->getKey()])
            ->assertActionVisible('posting');
    }

    public function test_create_mengarah_ke_edit_dan_item_terisi(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct(12);

        $test = Livewire::test(CreateStockOpname::class)
            ->fillForm([
                'warehouse_id' => $warehouse->id,
                'counted_at' => '2026-10-16',
                'notes' => 'Draft uji panel',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $opname = StockOpname::where('notes', 'Draft uji panel')->firstOrFail();
        $test->assertRedirect(StockOpnameResource::getUrl('edit', ['record' => $opname]));

        $this->assertCount(1, $opname->items);
        $item = $opname->items->first();
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame(12, $item->system_qty);
        $this->assertSame(12, $item->counted_qty);
    }

    public function test_edit_menyimpan_counted_qty_tanpa_mengubah_stok(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct(10);

        $opname = app(StockOpnameService::class)->createDraft($warehouse->id, now()->toDateString());
        $item = $opname->items->first();

        $test = Livewire::test(EditStockOpname::class, ['record' => $opname->getKey()]);
        $items = $test->get('data.items');
        $itemKey = array_key_first($items);
        $items[$itemKey]['counted_qty'] = 7;
        $items[$itemKey]['note'] = 'Kurang 3 saat dihitung';

        $test->fillForm(['items' => $items])
            ->call('save')
            ->assertHasNoFormErrors();

        // Database item berubah
        $item->refresh();
        $this->assertSame(7, $item->counted_qty);
        $this->assertSame(-3, $item->difference);
        $this->assertSame('Kurang 3 saat dihitung', $item->note);

        // Stok fisik di stock_levels TIDAK berubah
        $level = StockLevel::where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertSame(10, $level->on_hand);
    }

    public function test_action_posting_mengubah_stok_dan_membuat_mutasi(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct(10);

        $opname = app(StockOpnameService::class)->createDraft($warehouse->id, now()->toDateString());
        $item = $opname->items->first();
        $item->update(['counted_qty' => 7, 'difference' => -3]);

        Livewire::test(EditStockOpname::class, ['record' => $opname->getKey()])
            ->callAction('posting');

        $this->assertTrue($opname->fresh()->isPosted());

        // Stok fisik berubah menjadi 7
        $level = StockLevel::where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertSame(7, $level->on_hand);

        // Mutasi dibuat
        $movement = $product->stockMovements()->where('type', StockMovementType::Opname->value)->firstOrFail();
        $this->assertSame(-3, $movement->on_hand_change);
        $this->assertSame($opname->id, $movement->reference_id);
    }

    public function test_opname_yang_sudah_diposting_tidak_bisa_diedit_dan_tidak_bisa_dihapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $this->makeProduct(10);

        $opname = app(StockOpnameService::class)->createDraft($warehouse->id, now()->toDateString());
        $opname = app(StockOpnameService::class)->post($opname);

        $this->assertTrue($opname->isPosted());

        // 1. Akses halaman edit dapat 403
        $this->get(StockOpnameResource::getUrl('edit', ['record' => $opname]))->assertStatus(403);

        // 2. Tombol hapus di tabel disembunyikan
        Livewire::test(ListStockOpnames::class)
            ->assertTableActionHidden('delete', $opname);

        // 3. canDelete dan canEdit mengembalikan false
        $this->assertFalse(StockOpnameResource::canDelete($opname));
        $this->assertFalse(StockOpnameResource::canEdit($opname));
    }
}
