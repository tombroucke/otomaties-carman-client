<?php

namespace Otomaties\CarmanClient\Livewire;

use Illuminate\Support\Arr;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Otomaties\CarmanClient\Booking\BookingQuery;
use Otomaties\CarmanClient\Livewire\Concerns\HasRentalPeriod;
use Otomaties\CarmanClient\Livewire\Concerns\TranslatesValidationMessages;

/**
 * Pickup and return locations and moments for the reservation form, which receives every change
 */
class RentalPeriod extends Component
{
    use HasRentalPeriod;
    use TranslatesValidationMessages;

    public const UPDATED = 'rental-period-updated';

    public const VALIDATE = 'validate-rental-period';

    public string $shortleaseUrl = '';

    /**
     * The period and locations, kept in the url so the page can be refreshed or shared
     */
    #[Url]
    public array $booking = [];

    public function mount(string $shortleaseUrl = ''): void
    {
        $this->shortleaseUrl = $shortleaseUrl;
        $this->fill(Arr::except(BookingQuery::sanitize($this->booking), 'vehicle'));
    }

    /**
     * Pass the period and locations to the reservation form and the url
     */
    public function updated(string $property): void
    {
        if (! in_array($property, BookingQuery::FIELDS, true)) {
            return;
        }

        $period = $this->only(array_diff(BookingQuery::FIELDS, ['vehicle']));
        $this->booking = BookingQuery::filter([...$this->booking, ...$period]);

        $this->resetValidation($property);
        $this->dispatch(self::UPDATED, booking: $period);
    }

    /**
     * Show the errors when the reservation form is submitted with an invalid period
     */
    #[On(self::VALIDATE)]
    public function validatePeriod(): void
    {
        $this->validate();
        $this->validateRentalPeriodOrder();
    }

    protected function rules(): array
    {
        return $this->rentalPeriodRules();
    }

    protected function validationAttributes(): array
    {
        return $this->rentalPeriodValidationAttributes();
    }

    public function render()
    {
        return view('carman-client::livewire.rental-period');
    }
}
