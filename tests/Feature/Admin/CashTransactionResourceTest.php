<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\CashTransactions\CashTransactionResource;
use App\Filament\Resources\CashTransactions\Pages\CreateCashTransaction;
use App\Filament\Resources\CashTransactions\Pages\ListCashTransactions;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Consignment;
use App\Models\Customer;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashTransactionResourceTest extends TestCase
{
    use RefreshDatabase;

    private CashAccount $acc1;

    private CashAccount $acc2;

    private CashCategory $catIncome;

    private CashCategory $catExpense;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->acc1 = CashAccount::query()->create([
            'name' => 'Kas Toko',
            'type' => 'cash',
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $this->acc2 = CashAccount::query()->create([
            'name' => 'Rekening BCA',
            'type' => 'bank',
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $this->catIncome = CashCategory::query()->create(['name' => 'Penjualan', 'type' => 'income']);
        $this->catExpense = CashCategory::query()->create(['name' => 'Belanja Bahan', 'type' => 'expense']);
    }

    public function test_akses_halaman_200_untuk_owner_dan_admin_403_untuk_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(CashTransactionResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(CashTransactionResource::getUrl('index'))->assertStatus(200);

        // Produksi 403 di buku kas, 200 di kategori produk
        $this->actingAs($produksi)->get(CashTransactionResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_transaksi_pindah_ke_akun_yang_sama_ditolak(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateCashTransaction::class)
            ->fillForm([
                'type' => 'transfer',
                'cash_account_id' => $this->acc1->id,
                'counter_account_id' => $this->acc1->id, // akun sama!
                'amount' => 50000,
                'occurred_at' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasFormErrors(['counter_account_id' => 'different']);

        $this->assertEquals(0, CashTransaction::query()->count());
    }

    public function test_transaksi_otomatis_tidak_menampilkan_tombol_edit_dan_hapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $cust = Customer::factory()->create();
        $wh = $this->makeWarehouse();

        $consignment = Consignment::query()->create([
            'code' => 'TJ-TEST-01',
            'customer_id' => $cust->id,
            'warehouse_id' => $wh->id,
            'consigned_at' => now()->toDateString(),
            'status' => 'settled',
        ]);

        // Transaksi otomatis (punya reference ke titip jual)
        $autoTx = CashTransaction::query()->create([
            'cash_account_id' => $this->acc1->id,
            'cash_category_id' => $this->catIncome->id,
            'type' => 'in',
            'amount' => 100000,
            'occurred_at' => now()->toDateString(),
            'description' => 'Titip jual TJ-TEST-01 Warung Berkah',
            'reference_type' => $consignment->getMorphClass(),
            'reference_id' => $consignment->id,
        ]);

        // Transaksi manual biasa
        $manualTx = CashTransaction::query()->create([
            'cash_account_id' => $this->acc1->id,
            'cash_category_id' => $this->catExpense->id,
            'type' => 'out',
            'amount' => 20000,
            'occurred_at' => now()->toDateString(),
            'description' => 'Beli plastik manual',
        ]);

        Livewire::test(ListCashTransactions::class)
            ->assertTableActionHidden('edit', $autoTx)
            ->assertTableActionHidden('delete', $autoTx)
            ->assertTableActionVisible('edit', $manualTx)
            ->assertTableActionVisible('delete', $manualTx);
    }

    public function test_create_transaksi_manual_masuk_berhasil(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateCashTransaction::class)
            ->fillForm([
                'type' => 'in',
                'cash_account_id' => $this->acc1->id,
                'cash_category_id' => $this->catIncome->id,
                'amount' => 75000,
                'occurred_at' => now()->toDateString(),
                'description' => 'Penjualan tunai stand bazar',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('cash_transactions', [
            'type' => 'in',
            'cash_account_id' => $this->acc1->id,
            'cash_category_id' => $this->catIncome->id,
            'amount' => 75000,
            'description' => 'Penjualan tunai stand bazar',
        ]);
    }
}
