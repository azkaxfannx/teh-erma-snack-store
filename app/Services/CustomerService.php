<?php

namespace App\Services;

use App\Enums\CustomerType;
use App\Models\Customer;
use App\Support\Phone;

class CustomerService
{
    /** Cari pelanggan berdasarkan nomor HP (sudah dinormalisasi), buat kalau belum ada. Nama dan email diperbarui. */
    public function upsert(string $name, ?string $phone, ?string $email = null, ?string $city = null): ?Customer
    {
        $normalized = Phone::normalize($phone);
        if ($normalized === null) {
            return null;
        }

        $customer = Customer::query()->firstOrNew(['phone' => $normalized]);
        $customer->name = $name;
        if ($email) {
            $customer->email = $email;
        }
        if ($city && ! $customer->city) {
            $customer->city = $city;
        }
        if (! $customer->exists) {
            $customer->type = CustomerType::Retail;
        }
        $customer->save();

        return $customer;
    }
}
