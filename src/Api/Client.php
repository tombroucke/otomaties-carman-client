<?php

namespace Otomaties\CarmanClient\Api;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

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
     * Fetch one record of a company resource, null when it doesn't exist (anymore)
     */
    public function find(string $resource, int $id): ?array
    {
        $response = $this->request()
            ->retry(2, 500, fn (Throwable $e) => ! ($e instanceof RequestException && $e->response->notFound()), throw: false)
            ->get("{$resource}/{$id}");

        if ($response->notFound()) {
            return null;
        }

        return $response->throw()->json('data');
    }

    /**
     * The configured company, e.g. to check which modules are enabled
     *
     * @return array{id: int, name: string, slug: string, orders_enabled: bool}
     */
    public function company(): array
    {
        $company = collect($this->request(company: false)
            ->retry(2, 500)
            ->get('companies')
            ->throw()
            ->json('data', []))
            ->firstWhere('slug', $this->company);

        if (! $company) {
            throw new RuntimeException("Carman company \"{$this->company}\" not found.");
        }

        return $company;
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
        $key = 'carman-quote:'.Cache::get('carman-quote-version', 0).':'.md5(serialize($attributes));

        return Cache::remember($key, MINUTE_IN_SECONDS * 5, fn () => $this->request()
            ->timeout(10)
            ->post('reservations/quote', $attributes)
            ->throw()
            ->json('data'));
    }

    /**
     * Create a reservation. Carman calculates the price, like it does for a quote.
     *
     * @return array<string, mixed> The created reservation, with its id, status and calculated prices
     *
     * @throws RequestException When Carman rejects the reservation, e.g. with a 422 for a discount code that was used in the meantime
     */
    public function createReservation(array $attributes): array
    {
        return $this->request()
            ->timeout(15)
            ->post('reservations', $attributes)
            ->throw()
            ->json('data');
    }

    /**
     * Quote keys are hashed and the file store can't list them, so the version in the key is bumped instead.
     * Old quotes are never read again and expire on their own.
     */
    public function flushQuotes(): void
    {
        Cache::forever('carman-quote-version', (int) Cache::get('carman-quote-version', 0) + 1);
    }

    public function host(): ?string
    {
        return parse_url((string) $this->apiUrl, PHP_URL_HOST) ?: null;
    }

    /**
     * Requests are scoped to the configured company, unless $company is false
     */
    private function request(bool $company = true): PendingRequest
    {
        if (! $this->apiUrl || ! $this->apiToken || ! $this->company) {
            throw new RuntimeException('Carman API is not configured. Set CARMAN_API_URL, CARMAN_API_TOKEN and CARMAN_COMPANY in your .env file.');
        }

        $baseUrl = rtrim($this->apiUrl, '/').'/';

        if ($company) {
            $baseUrl .= 'companies/'.rawurlencode($this->company).'/';
        }

        return Http::baseUrl($baseUrl)
            ->withToken($this->apiToken)
            ->acceptJson()
            ->timeout(30);
    }
}
