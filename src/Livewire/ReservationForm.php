<?php

namespace Otomaties\CarmanClient\Livewire;

use Closure;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Otomaties\CarmanClient\Api\Client;
use Otomaties\CarmanClient\Booking\BookingQuery;
use Otomaties\CarmanClient\Facades\Rental;
use Otomaties\CarmanClient\Livewire\Concerns\HasRentalPeriod;
use Otomaties\CarmanClient\Livewire\Concerns\TranslatesValidationMessages;
use Otomaties\CarmanClient\Pricing\Estimate;
use Otomaties\CarmanClient\Pricing\PriceTable;
use Throwable;

/**
 * Accessories, insurance, customer details and the estimated cost of a reservation. The rental period is entered
 * in a rental period or booking form on the same page, which dispatch every change. The booking form also
 * dispatches the chosen vehicle, unless the vehicle is fixed.
 */
class ReservationForm extends Component
{
    use HasRentalPeriod;
    use TranslatesValidationMessages;

    #[Locked]
    public string $vehicle = '';

    /**
     * Whether the vehicle was passed when mounting, instead of being chosen in the booking form
     */
    #[Locked]
    public bool $fixedVehicle = false;

    /**
     * Quantity per accessory, keyed by Carman ID
     *
     * @var array<int, int>
     */
    public array $accessories = [];

    public string $insurance = '';

    public string $discountCode = '';

    /**
     * The discount code as validated by Carman, with its percentage
     *
     * @var array{code: string, discount_percentage: float}|null
     */
    #[Locked]
    public ?array $discount = null;

    /**
     * Whether Carman couldn't quote the price on the last render
     */
    #[Locked]
    public bool $quoteFailed = false;

    public bool $isBusiness = false;

    public string $companyName = '';

    public string $vatNumber = '';

    public string $firstName = '';

    public string $lastName = '';

    public string $phone = '';

    public string $email = '';

    public string $street = '';

    public string $postalCode = '';

    public string $city = '';

    public string $remarks = '';

    public bool $acceptTerms = false;

    /**
     * Carman ID of the reservation, once it has been sent
     */
    #[Locked]
    public ?int $reservationId = null;

    public function mount(string $vehicle = ''): void
    {
        if ($vehicle !== '' && ! Rental::vehicle($vehicle)) {
            throw new InvalidArgumentException("Unknown vehicle [{$vehicle}]");
        }

        $booking = BookingQuery::get();
        $this->fixedVehicle = $vehicle !== '';
        $this->fill(Arr::except($booking, 'vehicle'));
        $this->selectVehicle($vehicle ?: ($booking['vehicle'] ?? ''));
    }

    #[On(RentalPeriod::UPDATED)]
    public function updateRentalPeriod(array $booking): void
    {
        $this->fill(Arr::except(BookingQuery::sanitize($booking), 'vehicle'));
        $this->resetValidation(array_keys($this->rentalPeriodRules()));
    }

    #[On('booking-updated')]
    public function updateBooking(string $category, array $booking): void
    {
        $this->updateRentalPeriod($booking);

        $vehicle = $booking['vehicle'] ?? '';

        if ($this->fixedVehicle || $vehicle === $this->vehicle) {
            return;
        }

        // E.g. when another category is chosen in the booking form
        if ($vehicle === '') {
            $this->reset('vehicle', 'accessories');
            unset($this->car, $this->maxRentalDays, $this->availableAccessories, $this->insurances);
            $this->insurance = '';

            return;
        }

        $this->selectVehicle($vehicle);
    }

    /**
     * Accessories and insurances depend on the vehicle
     */
    private function selectVehicle(string $vehicle): void
    {
        if (! Rental::vehicle($vehicle)) {
            return;
        }

        $this->vehicle = $vehicle;
        $this->reset('accessories');
        unset($this->car, $this->maxRentalDays, $this->availableAccessories, $this->insurances);
        $this->insurance = (string) ($this->insurances->keys()->first() ?? '');
        $this->resetValidation('vehicle');
    }

    /**
     * A changed code has to be applied again
     */
    public function updatedDiscountCode(): void
    {
        if (trim($this->discountCode) !== ($this->discount['code'] ?? null)) {
            $this->discount = null;
        }
    }

    public function applyDiscountCode(): void
    {
        $this->discount = null;
        $this->resetValidation('discountCode');

        $code = trim($this->discountCode);
        if ($code === '') {
            return;
        }

        // Prevent guessing codes
        $key = 'carman-discount-code:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('discountCode', __('Too many attempts, please try again in a minute.', 'otomaties-carman-client'));

            return;
        }
        RateLimiter::hit($key);

        try {
            $this->discount = app(Client::class)->validateDiscountCode($code);
        } catch (Throwable $e) {
            report($e);
            $this->addError('discountCode', __('The discount code could not be checked, please try again later.', 'otomaties-carman-client'));

            return;
        }

        if (! $this->discount) {
            $this->addError('discountCode', __('This discount code is not valid.', 'otomaties-carman-client'));
        }
    }

    public function addAccessory(int $id): void
    {
        $accessory = $this->availableAccessories->get($id);
        if (! $accessory) {
            return;
        }

        $this->accessories[$id] = min(($this->accessories[$id] ?? 0) + 1, $accessory['max_amount']);
    }

    public function removeAccessory(int $id): void
    {
        $quantity = ($this->accessories[$id] ?? 0) - 1;

        if ($quantity > 0) {
            $this->accessories[$id] = $quantity;
        } else {
            unset($this->accessories[$id]);
        }
    }

    public function submit(): void
    {
        if ($this->reservationId) {
            return;
        }

        $periodFields = array_keys($this->rentalPeriodRules());

        try {
            $this->validate();
        } catch (ValidationException $e) {
            // The rental period is entered in another component, which shows its own errors
            if (Arr::hasAny($e->errors(), $periodFields)) {
                $this->dispatch(RentalPeriod::VALIDATE);
            }

            throw $e;
        }

        if (! $this->validateRentalPeriodOrder()) {
            $this->dispatch(RentalPeriod::VALIDATE);

            return;
        }

        // The submit button is hidden for longer rentals, but the form can still be submitted with the enter key
        if ($this->exceedsMaxRentalDays) {
            return;
        }

        // Prevent flooding Carman with reservations
        $key = 'carman-reservation:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('reservation', __('Too many attempts, please try again in a minute.', 'otomaties-carman-client'));

            return;
        }
        RateLimiter::hit($key);

        $returnLocation = $this->differentReturnLocation ? $this->returnLocation : $this->pickupLocation;

        try {
            $reservation = app(Client::class)->createReservation([
                ...$this->pricingAttributes(),
                'pickup_location_id' => Rental::locations()->firstWhere('id', $this->pickupLocation)['carman_id'] ?? null,
                'dropoff_location_id' => Rental::locations()->firstWhere('id', $returnLocation)['carman_id'] ?? null,
                'first_name' => $this->firstName,
                'last_name' => $this->lastName,
                'email' => $this->email,
                'phone' => $this->phone,
                'company_name' => $this->isBusiness ? $this->companyName : null,
                'vat_number' => $this->isBusiness ? $this->vatNumber : null,
                'address' => $this->street,
                'postcode' => $this->postalCode,
                'city' => $this->city,
                'notes' => $this->remarks ?: null,
                'locale' => str_starts_with(determine_locale(), 'nl') ? 'nl' : 'en',
            ]);
        } catch (Throwable $e) {
            // A single use discount code could have been used since it was applied
            if ($e instanceof RequestException && $e->response->unprocessableEntity() && $e->response->json('errors.discount_code')) {
                $this->discount = null;
                $this->addError('discountCode', __('This discount code is not valid.', 'otomaties-carman-client'));

                return;
            }

            report($e);
            $this->addError('reservation', __('Your reservation could not be sent, please try again later.', 'otomaties-carman-client'));

            return;
        }

        $this->reservationId = $reservation['id'];
        $this->dispatch('reservation-created', id: $reservation['id']);
    }

    /**
     * Everything Carman needs to calculate the price, both for a quote and for the reservation itself
     *
     * @return array{car_id: int, pickup_date: string, pickup_time: string, dropoff_date: string, dropoff_time: string, car_insurance_id: int|null, discount_code: string|null, accessories: array<array{car_accessory_id: int, quantity: int}>}
     */
    private function pricingAttributes(): array
    {
        $pickup = $this->pickupMoment();
        $return = $this->returnMoment();

        return [
            'car_id' => $this->car['carman_id'],
            'pickup_date' => $pickup->format('Y-m-d'),
            'pickup_time' => $pickup->format('H:i'),
            'dropoff_date' => $return->format('Y-m-d'),
            'dropoff_time' => $return->format('H:i'),
            'car_insurance_id' => $this->insurances->get((int) $this->insurance)['id'] ?? null,
            'discount_code' => $this->discount['code'] ?? null,
            'accessories' => collect($this->accessories)
                ->filter(fn (int $quantity, int $id) => $this->availableAccessories->has($id))
                ->map(fn (int $quantity, int $id) => [
                    'car_accessory_id' => $id,
                    'quantity' => $quantity,
                ])
                ->values()
                ->all(),
        ];
    }

    protected function rules(): array
    {
        return [
            'vehicle' => ['bail', 'required', function (string $attribute, mixed $value, Closure $fail) {
                if (! Rental::vehicle((string) $value)) {
                    $fail(__('Choose a vehicle.', 'otomaties-carman-client'));
                }
            }],
            ...$this->rentalPeriodRules(),
            'accessories' => ['array'],
            'accessories.*' => ['integer', 'min:1'],
            'insurance' => $this->insurances->isEmpty()
                ? ['nullable']
                : ['required', Rule::in($this->insurances->keys()->map(fn ($id) => (string) $id))],
            'discountCode' => ['nullable', 'string', 'max:50', function (string $attribute, mixed $value, Closure $fail) {
                if (! $this->discount) {
                    $fail(__('This discount code is not valid.', 'otomaties-carman-client'));
                }
            }],
            'companyName' => ['exclude_unless:isBusiness,true', 'required', 'string', 'max:255'],
            'vatNumber' => ['exclude_unless:isBusiness,true', 'required', 'string', 'max:50'],
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'street' => ['required', 'string', 'max:255'],
            'postalCode' => ['required', 'string', 'max:20'],
            'city' => ['required', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'acceptTerms' => ['accepted'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'vehicle' => __('vehicle', 'otomaties-carman-client'),
            ...$this->rentalPeriodValidationAttributes(),
            'insurance' => __('insurance', 'otomaties-carman-client'),
            'discountCode' => __('discount code', 'otomaties-carman-client'),
            'companyName' => __('company name', 'otomaties-carman-client'),
            'vatNumber' => __('VAT number', 'otomaties-carman-client'),
            'firstName' => __('first name', 'otomaties-carman-client'),
            'lastName' => __('last name', 'otomaties-carman-client'),
            'phone' => __('phone number', 'otomaties-carman-client'),
            'email' => __('email address', 'otomaties-carman-client'),
            'street' => __('street and number', 'otomaties-carman-client'),
            'postalCode' => __('postal code', 'otomaties-carman-client'),
            'city' => __('city', 'otomaties-carman-client'),
            'remarks' => __('remarks', 'otomaties-carman-client'),
            'acceptTerms' => __('terms and conditions', 'otomaties-carman-client'),
        ];
    }

    /**
     * The chosen vehicle, null as long as no vehicle has been chosen in the booking form
     */
    #[Computed]
    public function car(): ?array
    {
        return Rental::vehicle($this->vehicle);
    }

    /**
     * Accessories that can be rented with this vehicle, recommended ones first
     */
    #[Computed]
    public function availableAccessories(): Collection
    {
        return Rental::accessories()
            ->only($this->car['accessories'] ?? [])
            ->sortByDesc('is_recommended');
    }

    /**
     * Insurances for this vehicle, cheapest first
     */
    #[Computed]
    public function insurances(): Collection
    {
        if (! $this->car || $this->car['hide_insurance']) {
            return collect();
        }

        return Rental::insurances()
            ->sortBy(fn (array $insurance) => $insurance['is_free'] ? 0 : PriceTable::price($insurance['prices'], 1));
    }

    /**
     * Pickup and return location and moment, and the chosen insurance, for the overview
     *
     * @return array{pickup: array{location: string|null, moment: string|null}, return: array{location: string|null, moment: string|null}, insurance: string|null}
     */
    #[Computed]
    public function summary(): array
    {
        return [
            'pickup' => $this->summaryMoment($this->pickupLocation, $this->pickupMoment()),
            'return' => $this->summaryMoment($this->differentReturnLocation ? $this->returnLocation : $this->pickupLocation, $this->returnMoment()),
            'insurance' => $this->insurances->get((int) $this->insurance)['name'] ?? null,
        ];
    }

    /**
     * @return array{location: string|null, moment: string|null}
     */
    private function summaryMoment(string $location, ?Carbon $moment): array
    {
        return [
            'location' => Rental::locations()->firstWhere('id', $location)['name'] ?? null,
            'moment' => $moment ? wp_date(get_option('date_format').' '.get_option('time_format'), $moment->getTimestamp()) : null,
        ];
    }

    /**
     * The longest period in the price table of the vehicle, e.g. 30 days. Null when the vehicle has no prices.
     */
    #[Computed]
    public function maxRentalDays(): ?int
    {
        $periodDays = collect($this->car['price_table'] ?? [])->max(fn (array $price) => (float) $price['period_days']);

        return $periodDays ? (int) floor($periodDays) : null;
    }

    /**
     * Whether the rental period is longer than the vehicle has prices for
     */
    #[Computed]
    public function exceedsMaxRentalDays(): bool
    {
        return $this->maxRentalDays && $this->rentalDays() > $this->maxRentalDays;
    }

    /**
     * Urls of the contact and shortlease page from the Carman settings, for rentals longer than the price table.
     * Vehicles that are available for shortlease link to their own shortlease page.
     *
     * @return array{contact: string|null, shortlease: string|null}
     */
    #[Computed]
    public function longRentalLinks(): array
    {
        $url = fn (string $field) => ($page = get_field($field, 'option')) ? (get_permalink($page) ?: null) : null;

        return [
            'contact' => $url('contact_page'),
            'shortlease' => ($this->car['is_available_for_short_lease'] ?? false) ? $this->car['shortlease_url'] : $url('shortlease_page'),
        ];
    }

    /**
     * The cost as quoted by Carman, null as long as the rental period is incomplete, when it's longer than the vehicle
     * has prices for or when Carman can't be reached
     */
    #[Computed]
    public function estimate(): ?Estimate
    {
        $this->quoteFailed = false;

        if (! $this->car || ! $this->rentalDays() || $this->exceedsMaxRentalDays) {
            return null;
        }

        $insurance = $this->insurances->get((int) $this->insurance);

        try {
            $quote = app(Client::class)->quote($this->pricingAttributes());
        } catch (Throwable $e) {
            report($e);
            $this->quoteFailed = true;

            return null;
        }

        return new Estimate(
            quote: $quote,
            accessories: $this->availableAccessories->all(),
            insurance: $insurance,
        );
    }

    public function render()
    {
        return view('carman-client::livewire.reservation-form');
    }
}
