<?php

namespace Tests\Feature\Admin;

use App\Enums\MaterialType;
use App\Filament\Resources\Purchases\Pages\CreatePurchase;
use App\Filament\Resources\Purchases\Pages\EditPurchase;
use App\Filament\Resources\Purchases\Pages\ListPurchases;
use App\Filament\Resources\Purchases\Pages\ViewPurchase;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Material;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseResourceTest extends TestCase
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

        $this->actingAs($owner)->get(PurchaseResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(PurchaseResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(PurchaseResource::getUrl('index'))->assertStatus(200);
    }

    public function test_kasir_tidak_bisa_akses_panel_belanja(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get(PurchaseResource::getUrl('index'))->assertStatus(403);
    }

    public function test_create_belanja_sukses_lewat_livewire(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $supplier = Supplier::query()->create([
            'name' => 'Toko Aneka Plastik',
            'type' => 'distributor',
            'is_active' => true,
        ]);

        $material = Material::query()->create([
            'name' => 'Plastik Standing Pouch',
            'type' => MaterialType::Packaging,
            'unit' => 'pcs',
            'stock' => 0,
            'avg_cost' => 0,
            'is_active' => true,
        ]);

        Livewire::test(CreatePurchase::class)
            ->fillForm([
                'supplier_id' => $supplier->id,
                'purchased_at' => '2026-10-16',
                'other_cost' => 5000,
                'payment_status' => 'paid',
                'items' => [
                    [
                        'item_type' => 'material',
                        'material_id' => $material->id,
                        'description' => 'Plastik 500 pcs',
                        'qty' => 500,
                        'unit_name' => 'pcs',
                        'unit_factor' => 1,
                        'unit_price' => 300,
                        'line_total' => 150000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $purchase = Purchase::query()->where('supplier_id', $supplier->id)->firstOrFail();
        $this->assertStringStartsWith('BLJ-261016-', $purchase->code);
        $this->assertSame(150000, $purchase->subtotal);
        $this->assertSame(155000, $purchase->total);
        $this->assertSame(155000, $purchase->paid_amount);
        $this->assertSame('draft', $purchase->status);
    }

    public function test_edit_belanja_dan_posting_lewat_action_modal(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $cashAccount = CashAccount::query()->create([
            'name' => 'Kas Toko Kasir',
            'type' => 'cash',
            'opening_balance' => 5000000,
            'is_active' => true,
        ]);

        CashCategory::query()->firstOrCreate(
            ['name' => 'Belanja bahan', 'type' => 'expense'],
            ['is_system' => true],
        );

        $material = Material::query()->create([
            'name' => 'Minyak Goreng Curah',
            'type' => MaterialType::Ingredient,
            'unit' => 'ml',
            'stock' => 0,
            'avg_cost' => 0,
            'is_active' => true,
        ]);

        $purchase = Purchase::query()->create([
            'code' => 'BLJ-261016-99',
            'supplier_name' => 'Agen Minyak Jaya',
            'purchased_at' => '2026-10-16',
            'subtotal' => 200000,
            'other_cost' => 10000,
            'total' => 210000,
            'payment_status' => 'paid',
            'paid_amount' => 210000,
            'status' => 'draft',
        ]);

        $purchase->items()->create([
            'material_id' => $material->id,
            'description' => 'Minyak 10 liter',
            'qty' => 10,
            'unit_name' => 'liter',
            'unit_factor' => 1000,
            'unit_price' => 20000,
            'line_total' => 200000,
        ]);

        // Posting via EditPurchase header action
        Livewire::test(EditPurchase::class, ['record' => $purchase->getKey()])
            ->callAction('posting', [
                'cash_account_id' => $cashAccount->id,
            ])
            ->assertHasNoActionErrors();

        $purchase->refresh();
        $this->assertTrue($purchase->isPosted());

        // Cek stok bahan bertambah
        $material->refresh();
        $this->assertEquals(10000, (float) $material->stock);
        // Cost = (200.000 + 10.000) / 10.000 ml = 210.000 / 10.000 = 21 / ml
        $this->assertEquals(21, (float) $material->avg_cost);

        // Cek kas transaksi tercatat
        $cashTrx = CashTransaction::query()->where('reference_type', Purchase::class)->where('reference_id', $purchase->id)->first();
        $this->assertNotNull($cashTrx);
        $this->assertSame(210000, $cashTrx->amount);
        $this->assertSame($cashAccount->id, $cashTrx->cash_account_id);
    }

    public function test_belanja_yang_sudah_diposting_tidak_bisa_diedit_atau_dihapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $material = Material::query()->create([
            'name' => 'Bumbu Garam Dapur',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 0,
            'avg_cost' => 0,
            'is_active' => true,
        ]);

        $purchase = Purchase::query()->create([
            'code' => 'BLJ-261016-88',
            'supplier_name' => 'Toko Garam',
            'purchased_at' => '2026-10-16',
            'subtotal' => 50000,
            'other_cost' => 0,
            'total' => 50000,
            'payment_status' => 'unpaid',
            'paid_amount' => 0,
            'status' => 'draft',
        ]);

        $purchase->items()->create([
            'material_id' => $material->id,
            'qty' => 5000,
            'unit_name' => 'gram',
            'unit_factor' => 1,
            'unit_price' => 10,
            'line_total' => 50000,
        ]);

        app(PurchaseService::class)->post($purchase, null);

        $purchase->refresh();
        $this->assertTrue($purchase->isPosted());

        // Akses edit 403
        $this->get(PurchaseResource::getUrl('edit', ['record' => $purchase]))
            ->assertStatus(403);

        // Delete action hidden di list
        Livewire::test(ListPurchases::class)
            ->assertActionHidden(TestAction::make('delete')->table($purchase));

        // Tombol posting hilang di view
        Livewire::test(ViewPurchase::class, ['record' => $purchase->getKey()])
            ->assertActionHidden('posting');
    }
}
