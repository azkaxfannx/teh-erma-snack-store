<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\StockOpnames\Pages\EditStockOpname;
use App\Filament\Resources\StockOpnames\Pages\ViewStockOpname;
use App\Models\StockLevel;
use App\Models\User;
use App\Services\StockOpnameService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Regression: bug yang lolos dari test B2 (record basi sesudah posting, posting dari form edit mengabaikan isian yang belum disimpan). */
class StockOpnameRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
    }

    public function test_sesudah_posting_di_halaman_view_tombol_posting_hilang_dan_posting_ulang_tidak_error(): void
    {
        $product = $this->makeProduct(10);
        $opname = app(StockOpnameService::class)->createDraft($product->stockLevels()->first()->warehouse_id, now()->toDateString());

        Livewire::test(ViewStockOpname::class, ['record' => $opname->getKey()])
            ->callAction('posting')
            ->assertActionHidden('posting');

        $this->assertSame('posted', $opname->fresh()->status);
    }

    public function test_posting_dari_form_edit_memakai_jumlah_yang_baru_diketik(): void
    {
        $product = $this->makeProduct(10);
        $warehouseId = $product->stockLevels()->first()->warehouse_id;
        $opname = app(StockOpnameService::class)->createDraft($warehouseId, now()->toDateString());
        $item = $opname->items()->first();

        $page = Livewire::test(EditStockOpname::class, ['record' => $opname->getKey()]);
        $items = $page->get('data.items');
        $kunci = array_key_first($items);
        $page->set("data.items.{$kunci}.counted_qty", 7)
            ->callAction('posting');

        $this->assertSame(7, (int) StockLevel::query()->where('product_id', $product->id)->where('warehouse_id', $warehouseId)->value('on_hand'));
        $this->assertSame(7, (int) $item->fresh()->counted_qty);
    }
}
