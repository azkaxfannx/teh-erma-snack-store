<?php

namespace Tests\Feature\Admin;

use App\Enums\CashAccountType;
use App\Filament\Resources\CashAccounts\CashAccountResource;
use App\Filament\Resources\CashAccounts\Pages\CreateCashAccount;
use App\Filament\Resources\CashAccounts\Pages\ListCashAccounts;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashAccountResourceTest extends TestCase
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

        $this->actingAs($owner)->get(CashAccountResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(CashAccountResource::getUrl('index'))->assertStatus(200);

        // Kendali Produksi: 403 di akun kas tapi 200 di kategori produk
        $this->actingAs($produksi)->get(CashAccountResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_saldo_akun_dan_assert_table_column_state_set(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $acc1 = CashAccount::query()->create([
            'name' => 'Kas Toko',
            'type' => CashAccountType::Cash,
            'opening_balance' => 100000,
            'is_active' => true,
        ]);

        $acc2 = CashAccount::query()->create([
            'name' => 'Rekening BCA',
            'type' => CashAccountType::Bank,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $catIn = CashCategory::query()->create(['name' => 'Penjualan', 'type' => 'income']);
        $catOut = CashCategory::query()->create(['name' => 'Belanja', 'type' => 'expense']);

        // Masuk 50.000 ke acc1
        CashTransaction::query()->create([
            'cash_account_id' => $acc1->id,
            'cash_category_id' => $catIn->id,
            'type' => 'in',
            'amount' => 50000,
            'occurred_at' => now()->toDateString(),
            'description' => 'Penjualan offline',
        ]);

        // Keluar 20.000 dari acc1
        CashTransaction::query()->create([
            'cash_account_id' => $acc1->id,
            'cash_category_id' => $catOut->id,
            'type' => 'out',
            'amount' => 20000,
            'occurred_at' => now()->toDateString(),
            'description' => 'Beli plastik',
        ]);

        // Pindah keluar 10.000 dari acc1 ke acc2
        CashTransaction::query()->create([
            'cash_account_id' => $acc1->id,
            'counter_account_id' => $acc2->id,
            'type' => 'transfer',
            'amount' => 10000,
            'occurred_at' => now()->toDateString(),
            'description' => 'Setor ke bank',
        ]);

        // Saldo acc1 = 100.000 + 50.000 - 20.000 - 10.000 = 120.000
        $this->assertEquals(120000, $acc1->balance());
        // Saldo acc2 = 0 + 10.000 = 10.000
        $this->assertEquals(10000, $acc2->balance());

        // NILAI kolom saldo dicek dengan assertTableColumnStateSet
        Livewire::test(ListCashAccounts::class)
            ->assertTableColumnStateSet('balance', 120000, $acc1)
            ->assertTableColumnStateSet('balance', 10000, $acc2);
    }

    public function test_akun_dengan_transaksi_tidak_bisa_dihapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $accWithTx = CashAccount::query()->create([
            'name' => 'Akun Berisi',
            'type' => CashAccountType::Cash,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $accEmpty = CashAccount::query()->create([
            'name' => 'Akun Kosong',
            'type' => CashAccountType::Bank,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        CashTransaction::query()->create([
            'cash_account_id' => $accWithTx->id,
            'type' => 'in',
            'amount' => 5000,
            'occurred_at' => now()->toDateString(),
        ]);

        Livewire::test(ListCashAccounts::class)
            ->assertTableActionHidden('delete', $accWithTx)
            ->assertTableActionVisible('delete', $accEmpty)
            ->callTableAction('delete', $accEmpty);

        $this->assertDatabaseHas('cash_accounts', ['id' => $accWithTx->id]);
        $this->assertDatabaseMissing('cash_accounts', ['id' => $accEmpty->id]);
    }

    public function test_create_akun_kas_berhasil(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateCashAccount::class)
            ->fillForm([
                'name' => 'Kas Kecil',
                'type' => CashAccountType::Cash->value,
                'opening_balance' => 250000,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('cash_accounts', [
            'name' => 'Kas Kecil',
            'type' => 'cash',
            'opening_balance' => 250000,
            'is_active' => 1,
        ]);
    }
}
