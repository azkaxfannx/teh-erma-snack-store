<?php

namespace App\Services;

use App\Enums\CustomerType;
use App\Enums\ResellerApplicationStatus;
use App\Models\Customer;
use App\Models\ResellerApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResellerService
{
    public function __construct(
        private readonly CustomerService $customers,
    ) {}

    public function approve(ResellerApplication $app, User $by): Customer
    {
        return DB::transaction(function () use ($app, $by): Customer {
            $customer = $this->customers->upsert(
                $app->name,
                $app->phone,
                $app->email,
                $app->city,
            );

            if (! $customer) {
                throw new RuntimeException('Nomor HP pendaftaran reseller tidak valid.');
            }

            if ($customer->type !== CustomerType::Agent) {
                $customer->type = CustomerType::Reseller;
                $customer->save();
            }

            $app->forceFill([
                'status' => ResellerApplicationStatus::Approved,
                'customer_id' => $customer->id,
                'handled_by' => $by->id,
            ])->save();

            return $customer;
        });
    }
}
