<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['year', 'month', 'gross_revenue', 'taxable_base', 'tax_amount', 'paid_at', 'receipt_number', 'receipt_file', 'notes'])]
class TaxPayment extends Model
{
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'gross_revenue' => 'integer',
            'taxable_base' => 'integer',
            'tax_amount' => 'integer',
            'paid_at' => 'date',
        ];
    }
}
