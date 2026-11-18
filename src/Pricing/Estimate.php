<?php

namespace Otomaties\CarmanClient\Pricing;

use Illuminate\Support\Collection;

/**
 * Cost of a reservation, as quoted by Carman
 */
class Estimate
{
    /**
     * @param  array  $quote  A quote from Client::quote()
     * @param  array<int, array>  $accessories  Accessories from Rental::accessories(), keyed by Carman ID
     * @param  array|null  $insurance  An insurance from Rental::insurances()
     */
    public function __construct(
        private array $quote,
        private array $accessories = [],
        private ?array $insurance = null,
    ) {}

    /**
     * The number of rental days, 0 for a half day
     */
    public function days(): int
    {
        return (int) $this->quote['day_count'];
    }

    public function rentalPrice(): float
    {
        return (float) $this->quote['rent'];
    }

    public function insurance(): ?array
    {
        $line = $this->lineItems('insurance')->first();

        if (! $line) {
            return null;
        }

        return [
            'name' => $this->insurance['name'] ?? $line['title'],
            'total' => (float) $line['price'],
        ];
    }

    /**
     * @return Collection<int, array{name: string, quantity: int, total: float}>
     */
    public function accessories(): Collection
    {
        return $this->lineItems('accessory')
            ->map(fn (array $line) => [
                'name' => $this->accessories[$line['linkable_id']]['name'] ?? $line['title'],
                'quantity' => (int) $line['quantity'],
                'total' => (float) $line['price'],
            ])
            ->values();
    }

    public function environmentalFee(): float
    {
        return (float) $this->quote['environmental_fee'];
    }

    public function subtotal(): float
    {
        return (float) $this->quote['subtotal'];
    }

    public function discountPercentage(): float
    {
        return (float) $this->quote['discount_percentage'];
    }

    public function discount(): float
    {
        return (float) $this->quote['discount'];
    }

    public function total(): float
    {
        return (float) $this->quote['total'];
    }

    public function kmIncluded(): int
    {
        return (int) $this->quote['km_included'];
    }

    public function extraKmPrice(): float
    {
        return (float) $this->quote['extra_km_price'];
    }

    public function deposit(): float
    {
        return (float) $this->quote['deposit'];
    }

    private function lineItems(string $type): Collection
    {
        return collect($this->quote['line_items'])->where('type', $type);
    }
}
