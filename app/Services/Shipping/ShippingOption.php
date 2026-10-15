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
