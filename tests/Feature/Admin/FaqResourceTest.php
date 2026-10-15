<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Models\Faq;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FaqResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_owner_dan_admin_dapat_akses_produksi_403(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(FaqResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(FaqResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(FaqResource::getUrl('index'))->assertStatus(403);
    }

    public function test_faq_bisa_dibuat(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        Livewire::test(CreateFaq::class)
            ->fillForm([
                'question' => 'Apakah bisa kirim ke luar pulau?',
                'answer' => 'Bisa, kami melayani pengiriman ke seluruh Indonesia.',
                'group' => 'Pengiriman',
                'sort_order' => 1,
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('faqs', [
            'question' => 'Apakah bisa kirim ke luar pulau?',
            'group' => 'Pengiriman',
            'sort_order' => 1,
            'is_published' => 1,
        ]);
    }

    public function test_faq_bisa_diedit_dan_dihapus(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $faq = Faq::query()->create([
            'question' => 'Berapa minimal order?',
            'answer' => 'Tidak ada minimal order untuk eceran.',
            'group' => 'Pemesanan',
            'sort_order' => 5,
            'is_published' => true,
        ]);

        Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
            ->fillForm([
                'question' => 'Berapa minimal order reseller?',
                'sort_order' => 10,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('faqs', [
            'id' => $faq->id,
            'question' => 'Berapa minimal order reseller?',
            'sort_order' => 10,
        ]);

        Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('faqs', [
            'id' => $faq->id,
        ]);
    }

    public function test_tabel_faq_bisa_diurutkan(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $faq1 = Faq::query()->create([
            'question' => 'Tanya A',
            'answer' => 'Jawab A',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $faq2 = Faq::query()->create([
            'question' => 'Tanya B',
            'answer' => 'Jawab B',
            'sort_order' => 2,
            'is_published' => true,
        ]);

        Livewire::test(ListFaqs::class)
            ->call('reorderTable', [(string) $faq2->getKey(), (string) $faq1->getKey()]);

        $this->assertSame(1, (int) $faq2->fresh()->sort_order);
        $this->assertSame(2, (int) $faq1->fresh()->sort_order);
    }
}
