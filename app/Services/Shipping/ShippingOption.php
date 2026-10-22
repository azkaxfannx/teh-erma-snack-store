<?php

namespace App\Services\Shipping;

final readonly class ShippingOption
{
    public function __construct(
        public string $courierCode,
        public string $courierName,
        public string $service,
        public string $description,
        public int $cost,
        public string $etd,
    ) {}

    public function key(): string
    {
        return $this->courierCode.'|'.$this->service;
    }

    public function label(): string
    {
        return trim($this->courierName.' '.$this->service);
    }

    /**
     * Keterangan layanan untuk pembeli. Sebagian kurir mengirim kode mentah di kolom description (POS: "447", "2q9",
     * terukur 22 Okt 2026) atau mengulang nama layanannya; dua-duanya tidak berarti apa-apa bagi pembeli, jadi dibuang.
     */
    public function readableDescription(): string
    {
        $keterangan = trim($this->description);
        if ($keterangan === '' || strcasecmp($keterangan, $this->service) === 0) {
            return '';
        }

        return preg_match('/^[A-Za-z0-9]{1,5}$/', $keterangan) === 1 ? '' : $keterangan;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'courier_code' => $this->courierCode,
            'courier_name' => $this->courierName,
            'service' => $this->service,
            'description' => $this->description,
            'cost' => $this->cost,
            'etd' => $this->etd,
        ];
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            (string) $a['courier_code'],
            (string) $a['courier_name'],
            (string) $a['service'],
            (string) ($a['description'] ?? ''),
            (int) $a['cost'],
            (string) ($a['etd'] ?? ''),
        );
    }
}
