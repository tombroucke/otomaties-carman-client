<?php

namespace Otomaties\CarmanClient\Livewire;

use Illuminate\Support\Arr;
use Livewire\Attributes\On;
use Livewire\Component;
use Otomaties\CarmanClient\Booking\BookingCookie;
use Otomaties\CarmanClient\Livewire\Concerns\HasRentalPeriod;

/**
 * Pickup and return locations and moments for the reservation form, which receives every change
 */
class RentalPeriod extends Component
{
    use HasRentalPeriod;

    public const UPDATED = 'rental-period-updated';

    public const VALIDATE = 'validate-rental-period';

    public string $shortleaseUrl = '';

    public function mount(string $shortleaseUrl = ''): void
    {
        $this->shortleaseUrl = $shortleaseUrl;
        $this->fill(Arr::except(BookingCookie::get(), 'vehicle'));
    }

    /**
     * Remember the period and locations for the other forms
     */
    public function updated(string $property): void
    {
        if (! in_array($property, BookingCookie::FIELDS, true)) {
            return;
        }

        $period = $this->only(array_diff(BookingCookie::FIELDS, ['vehicle']));
        BookingCookie::put($period);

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
