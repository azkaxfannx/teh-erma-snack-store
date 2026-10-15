<?php

namespace App\Services\Pricing;

/**
 * Hasil hitung SATU fungsi (OrderPricing::quote). Angka yang tampil di keranjang, yang ditagih ke Midtrans
 * (gross_amount dan item_details), dan yang tercetak di nota semuanya berasal dari objek ini.
 */
final readonly class PriceQuote
{
    /** @param list<QuoteLine> $lines */
    public function __construct(
        public array $lines,
        public int $subtotal,
        public int $discount,
        public int $shippingCost,
        public int $total,
        public int $weightGram,
        public int $itemCount,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /**
     * item_details Midtrans: jumlahnya WAJIB sama persis dengan gross_amount, jadi ongkir dan potongan masuk
     * sebagai baris sendiri.
     *
     * @return list<array{id:string, price:int, quantity:int, name:string}>
     */
    public function midtransItems(?string $shippingLabel = null): array
    {
        $items = [];
        foreach ($this->lines as $line) {
            $items[] = [
                'id' => (string) $line->product->sku,
                'price' => $line->unitPrice,
                'quantity' => $line->qty,
                'name' => mb_substr($line->product->name, 0, 50),
            ];
        }

        if ($this->shippingCost > 0) {
            $items[] = [
                'id' => 'ONGKIR',
                'price' => $this->shippingCost,
                'quantity' => 1,
                'name' => mb_substr($shippingLabel ?: 'Ongkos kirim', 0, 50),
            ];
        }

        if ($this->discount > 0) {
            $items[] = [
                'id' => 'POTONGAN',
                'price' => -$this->discount,
                'quantity' => 1,
                'name' => 'Potongan harga',
            ];
        }

        return $items;
    }
}
