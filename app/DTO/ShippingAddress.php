<?php

namespace App\DTO;

readonly class ShippingAddress
{
    public function __construct(
        public string $line1,
        public ?string $line2,
        public string $city,
        public ?string $state,
        public ?string $region,
        public string $postalCode,
        public string $country,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            line1: (string) ($data['line1'] ?? ''),
            line2: $data['line2'] ?? null,
            city: (string) ($data['city'] ?? ''),
            state: $data['state'] ?? null,
            region: $data['region'] ?? null,
            postalCode: (string) ($data['postal_code'] ?? ''),
            country: strtoupper((string) ($data['country'] ?? 'US')),
        );
    }

    public function toArray(): array
    {
        return [
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'state' => $this->state,
            'region' => $this->region,
            'postal_code' => $this->postalCode,
            'country' => $this->country,
        ];
    }
}
