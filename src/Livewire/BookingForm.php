<?php

namespace Otomaties\CarmanClient\Livewire;

use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Otomaties\CarmanClient\Booking\BookingCookie;
use Otomaties\CarmanClient\Facades\Rental;
use Otomaties\CarmanClient\Livewire\Concerns\HasRentalPeriod;

class BookingForm extends Component
{
    use HasRentalPeriod;

    #[Url]
    public string $category = '';

    public string $vehicle = '';

    public string $shortleaseUrl = '';

    #[Locked]
    public string $bookingPageUrl = '';

    #[Locked]
    public bool $onBookingPage = false;

    /**
     * Whether submitting redirects to the booking page. Without redirect, the booking is dispatched to the
     * components on the page, e.g. a reservation form.
     */
    #[Locked]
    public bool $redirect = true;

    public function mount(string $category = '', string $shortleaseUrl = '', bool $redirect = true): void
    {
        $this->redirect = $redirect;

        $category = $this->category ?: $category;
        $this->category = Rental::category($category) ? $category : Rental::categories()->value('slug');
        $this->shortleaseUrl = $shortleaseUrl;

        $bookingPage = get_field('booking_page', 'option');
        if ($bookingPage) {
            $this->bookingPageUrl = get_permalink($bookingPage);
            $this->onBookingPage = get_queried_object_id() === $bookingPage->ID;
        }

        $query = (array) request()->query('booking', []);
        $this->fill($query ? BookingCookie::sanitize($query) : BookingCookie::get());
    }

    public function selectCategory(string $category): void
    {
        if (! Rental::category($category) || $category === $this->category) {
            return;
        }

        $this->category = $category;
        $this->reset('vehicle');
        $this->resetValidation();
        $this->dispatch('category-changed', category: $category);
    }

    /**
     * Update the components on the page (e.g. the vehicle overview or a reservation form), or redirect to the booking page
     */
    public function submit(): void
    {
        $this->validate();

        if (! $this->validateRentalPeriodOrder()) {
            return;
        }

        $booking = $this->only(BookingCookie::FIELDS);
        BookingCookie::put($booking);

        if ($this->onBookingPage || ! $this->redirect) {
            $this->dispatch('booking-updated', category: $this->category, booking: $booking);

            return;
        }

        $this->redirect(add_query_arg(urlencode_deep([
            'category' => $this->category,
            'booking' => array_filter($booking),
        ]), $this->bookingPageUrl));
    }

    /**
     * Show the errors when the reservation form is submitted with an invalid booking
     */
    #[On(RentalPeriod::VALIDATE)]
    public function validateBooking(): void
    {
        $this->validate();
        $this->validateRentalPeriodOrder();
    }

    protected function rules(): array
    {
        return [
            'vehicle' => ['required', Rule::in($this->vehicles()->pluck('id'))],
            ...$this->rentalPeriodRules(),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            /* translators: %s: singular category name, e.g. "bestelwagen" */
            'vehicle' => sprintf(__('%s type', 'otomaties-carman-client'), Rental::category($this->category)['singular'] ?? ''),
            ...$this->rentalPeriodValidationAttributes(),
        ];
    }

    #[Computed]
    public function categories(): Collection
    {
        return Rental::categories();
    }

    #[Computed]
    public function vehicles(): Collection
    {
        return Rental::vehicles($this->category);
    }

    public function render()
    {
        return view('carman-client::livewire.booking-form');
    }
}
