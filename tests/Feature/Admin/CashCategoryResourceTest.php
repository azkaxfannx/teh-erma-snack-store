<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\CashCategories\CashCategoryResource;
use App\Filament\Resources\CashCategories\Pages\CreateCashCategory;
use App\Filament\Resources\CashCategories\Pages\EditCashCategory;
use App\Filament\Resources\CashCategories\Pages\ListCashCategories;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashCategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_akses_halaman_200_untuk_owner_dan_admin_403_untuk_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(CashCategoryResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(CashCategoryResource::getUrl('index'))->assertStatus(200);

        // Produksi 403 di kategori kas, 200 di kategori produk
        $this->actingAs($produksi)->get(CashCategoryResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_kategori_sistem_tidak_bisa_dihapus_dan_namanya_tidak_bisa_diubah(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $systemCat = CashCategory::query()->create([
            'name' => 'Penjualan',
            'type' => 'income',
            'is_system' => true,
        ]);

        $customCat = CashCategory::query()->create([
            'name' => 'Donasi',
            'type' => 'income',
            'is_system' => false,
        ]);

        // Kategori sistem tidak menampilkan tombol hapus
        Livewire::test(ListCashCategories::class)
            ->assertTableActionHidden('delete', $systemCat)
            ->assertTableActionVisible('delete', $customCat);

        // Pada halaman edit kategori sistem, field name dan type disabled
        Livewire::test(EditCashCategory::class, ['record' => $systemCat->id])
            ->assertFormFieldIsDisabled('name')
            ->assertFormFieldIsDisabled('type');
    }

    public function test_kategori_yang_sudah_dipakai_transaksi_tidak_bisa_dihapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $acc = CashAccount::query()->create([
            'name' => 'Kas',
            'type' => 'cash',
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $usedCat = CashCategory::query()->create([
            'name' => 'Kemasan Khusus',
            'type' => 'expense',
            'is_system' => false,
        ]);

        CashTransaction::query()->create([
            'cash_account_id' => $acc->id,
            'cash_category_id' => $usedCat->id,
            'type' => 'out',
            'amount' => 15000,
            'occurred_at' => now()->toDateString(),
        ]);

        Livewire::test(ListCashCategories::class)
            ->assertTableActionHidden('delete', $usedCat);
    }

    public function test_create_kategori_kustom_berhasil(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateCashCategory::class)
            ->fillForm([
                'name' => 'Parkir dan Retribusi',
                'type' => 'expense',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('cash_categories', [
            'name' => 'Parkir dan Retribusi',
            'type' => 'expense',
            'is_system' => 0,
        ]);
    }
}
