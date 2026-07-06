<?php

namespace App\DTO;

readonly class CheckoutData
{
    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function __construct(
        public string $customerName,
        public string $customerEmail,
        public ?string $customerPhone,
        public ShippingAddress $shippingAddress,
        public ?string $shippingService,
        public array $items,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            customerName: (string) $data['customer']['name'],
            customerEmail: (string) $data['customer']['email'],
            customerPhone: $data['customer']['phone'] ?? null,
            shippingAddress: ShippingAddress::fromArray($data['shipping_address']),
            shippingService: $data['shipping_service'] ?? null,
            items: $data['items'],
        );
    }

    public function toArray(): array
    {
        return [
            'customer' => [
                'name' => $this->customerName,
                'email' => $this->customerEmail,
                'phone' => $this->customerPhone,
            ],
            'shipping_address' => $this->shippingAddress->toArray(),
            'shipping_service' => $this->shippingService,
            'items' => $this->items,
        ];
    }
}
