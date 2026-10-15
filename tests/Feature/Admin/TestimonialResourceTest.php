<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TestimonialResourceTest extends TestCase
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

        $this->actingAs($owner)->get(TestimonialResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(TestimonialResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(TestimonialResource::getUrl('index'))->assertStatus(403);
    }

    public function test_testimoni_bisa_dibuat_dengan_bawaan_belum_terbit(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        Livewire::test(CreateTestimonial::class)
            ->fillForm([
                'name' => 'Siti Aminah',
                'city' => 'Semarang',
                'body' => 'Kerupuk seblaknya renyah dan bumbunya pas banget!',
                'rating' => 5,
                'source' => 'WhatsApp',
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('testimonials', [
            'name' => 'Siti Aminah',
            'city' => 'Semarang',
            'rating' => 5,
            'source' => 'WhatsApp',
            'is_published' => 0,
        ]);
    }

    public function test_testimoni_bisa_diedit_dan_dihapus(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $testimoni = Testimonial::query()->create([
            'name' => 'Budi Santoso',
            'city' => 'Cilacap',
            'body' => 'Enak camilannya.',
            'rating' => 4,
            'sort_order' => 1,
            'is_published' => false,
        ]);

        Livewire::test(EditTestimonial::class, ['record' => $testimoni->getRouteKey()])
            ->fillForm([
                'name' => 'Budi S.',
                'is_published' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('testimonials', [
            'id' => $testimoni->id,
            'name' => 'Budi S.',
            'is_published' => 1,
        ]);

        Livewire::test(EditTestimonial::class, ['record' => $testimoni->getRouteKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('testimonials', [
            'id' => $testimoni->id,
        ]);
    }

    public function test_tabel_testimoni_bisa_diurutkan(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $testimoni1 = Testimonial::query()->create([
            'name' => 'User 1',
            'body' => 'Ulasan 1',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $testimoni2 = Testimonial::query()->create([
            'name' => 'User 2',
            'body' => 'Ulasan 2',
            'sort_order' => 2,
            'is_published' => true,
        ]);

        Livewire::test(ListTestimonials::class)
            ->call('reorderTable', [(string) $testimoni2->getKey(), (string) $testimoni1->getKey()]);

        $this->assertSame(1, (int) $testimoni2->fresh()->sort_order);
        $this->assertSame(2, (int) $testimoni1->fresh()->sort_order);
    }
}
