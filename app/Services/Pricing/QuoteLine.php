<?php

namespace App\Services\Pricing;

use App\Models\Product;

final readonly class QuoteLine
{
    public function __construct(
        public Product $product,
        public int $qty,
        public int $unitPrice,
        public int $lineTotal,
        public int $weightGram,
    ) {}
}
