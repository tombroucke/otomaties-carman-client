<?php

namespace Otomaties\CarmanClient\Api;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Client
{
    public function __construct(
        private ?string $apiUrl,
        private ?string $apiToken,
        private ?string $company,
    ) {}

    /**
     * Fetch all records of a company resource, e.g. "cars" or "car-categories"
     */
    public function all(string $resource): array
    {
        return $this->request()
            ->retry(2, 500)
            ->get($resource)
            ->throw()
            ->json('data', []);
    }

    /**
     * Check a discount code entered by a customer
     *
     * @return array{code: string, discount_percentage: float}|null Null when the code can not be used
     */
    public function validateDiscountCode(string $code): ?array
    {
        $response = $this->request()
            ->timeout(10)
            ->post('discount-codes/validate', ['code' => $code]);

        if ($response->unprocessableEntity()) {
            return null;
        }

        return $response->throw()->json('data');
    }

    /**
     * Let Carman calculate the price of a reservation. Quotes are cached shortly, as the reservation form
     * requests one on every re-render.
     *
     * @param  array{car_id: int, pickup_date: string, pickup_time?: string, dropoff_date: string, dropoff_time?: string, car_insurance_id?: int|null, discount_code?: string|null, accessories?: array<array{car_accessory_id: int, quantity: int}>}  $attributes
     * @return array{day_count: int, rent: float, insurance: float, line_items: array<array{type: string, linkable_id: int, title: string, quantity: int, price: float}>, environmental_fee: float, day_before_pickup_fee: float, discount_percentage: float, discount: float, subtotal: float, total: float, deposit: float, km_included: int, extra_km_price: float}
     */
    public function quote(array $attributes): array
    {
        return Cache::remember('carman-quote:'.md5(serialize($attributes)), MINUTE_IN_SECONDS * 5, fn () => $this->request()
            ->timeout(10)
            ->post('reservations/quote', $attributes)
            ->throw()
            ->json('data'));
    }

    public function host(): ?string
    {
        return parse_url((string) $this->apiUrl, PHP_URL_HOST) ?: null;
    }

    private function request(): PendingRequest
    {
        if (! $this->apiUrl || ! $this->apiToken || ! $this->company) {
            throw new RuntimeException('Carman API is not configured. Set CARMAN_API_URL, CARMAN_API_TOKEN and CARMAN_COMPANY in your .env file.');
        }

        return Http::baseUrl(rtrim($this->apiUrl, '/').'/companies/'.rawurlencode($this->company).'/')
            ->withToken($this->apiToken)
            ->acceptJson()
            ->timeout(30);
    }
}
