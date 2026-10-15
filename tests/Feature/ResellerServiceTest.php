<?php

namespace Tests\Feature;

use App\Enums\CustomerType;
use App\Enums\ResellerApplicationStatus;
use App\Models\Customer;
use App\Models\ResellerApplication;
use App\Models\User;
use App\Services\ResellerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResellerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_approve_membuat_pelanggan_reseller_baru_dan_mengubah_status(): void
    {
        $admin = User::factory()->create();
        $app = ResellerApplication::query()->create([
            'name' => 'Calon Reseller',
            'phone' => '0812-1111-2222',
            'email' => 'calon@example.com',
            'city' => 'Bandung',
            'business_type' => 'Toko Kelontong',
            'status' => ResellerApplicationStatus::New,
        ]);

        $service = app(ResellerService::class);
        $customer = $service->approve($app, $admin);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertSame('6281211112222', $customer->phone);
        $this->assertSame(CustomerType::Reseller, $customer->type);

        $app->refresh();
        $this->assertSame(ResellerApplicationStatus::Approved, $app->status);
        $this->assertSame($customer->id, $app->customer_id);
        $this->assertSame($admin->id, $app->handled_by);
    }

    public function test_approve_mengubah_pelanggan_retail_yang_sudah_ada_menjadi_reseller_tanpa_dobel(): void
    {
        $admin = User::factory()->create();
        $existing = Customer::query()->create([
            'name' => 'Pelanggan Retail Lama',
            'phone' => '6281233334444',
            'type' => CustomerType::Retail,
        ]);

        $app = ResellerApplication::query()->create([
            'name' => 'Pelanggan Retail Lama',
            'phone' => '0812-3333-4444',
            'email' => 'lama@example.com',
            'city' => 'Jakarta',
            'status' => ResellerApplicationStatus::New,
        ]);

        $service = app(ResellerService::class);
        $customer = $service->approve($app, $admin);

        $this->assertSame($existing->id, $customer->id);
        $this->assertSame(CustomerType::Reseller, $customer->fresh()->type);
        $this->assertSame(1, Customer::query()->where('phone', '6281233334444')->count());
    }

    public function test_approve_mempertahankan_tipe_agent_kalau_pelanggan_sudah_agent(): void
    {
        $admin = User::factory()->create();
        $agent = Customer::query()->create([
            'name' => 'Agen Sukses',
            'phone' => '6281255556666',
            'type' => CustomerType::Agent,
        ]);

        $app = ResellerApplication::query()->create([
            'name' => 'Agen Sukses',
            'phone' => '0812-5555-6666',
            'city' => 'Surabaya',
            'status' => ResellerApplicationStatus::Contacted,
        ]);

        $service = app(ResellerService::class);
        $customer = $service->approve($app, $admin);

        $this->assertSame($agent->id, $customer->id);
        $this->assertSame(CustomerType::Agent, $customer->fresh()->type);
    }
}
