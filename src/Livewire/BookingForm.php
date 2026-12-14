<?php

namespace Otomaties\CarmanClient\Livewire;

use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Otomaties\CarmanClient\Booking\BookingQuery;
use Otomaties\CarmanClient\Facades\Rental;
use Otomaties\CarmanClient\Livewire\Concerns\HasRentalPeriod;
use Otomaties\CarmanClient\Livewire\Concerns\TranslatesValidationMessages;

class BookingForm extends Component
{
    use HasRentalPeriod;
    use TranslatesValidationMessages;

    #[Url]
    public string $category = '';

    public string $vehicle = '';

    /**
     * The submitted booking, kept in the url so the page can be refreshed or shared
     */
    #[Url]
    public array $booking = [];

    /**
     * The shortlease page, from the mount parameter or the Carman settings
     */
    #[Locked]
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

    /**
     * Whether the vehicle can be chosen. Hide it when the vehicle is chosen elsewhere, e.g. in a vehicle overview.
     */
    #[Locked]
    public bool $showVehicle = true;

    public function mount(string $category = '', string $shortleaseUrl = '', bool $redirect = true, bool $showVehicle = true): void
    {
        $this->redirect = $redirect;
        $this->showVehicle = $showVehicle;

        $category = $this->category ?: $category;
        $this->category = Rental::category($category) ? $category : Rental::categories()->value('slug');
        $shortleasePage = get_field('shortlease_page', 'option');
        $this->shortleaseUrl = $shortleaseUrl ?: ($shortleasePage ? (get_permalink($shortleasePage) ?: '') : '');

        $bookingPage = get_field('booking_page', 'option');
        if ($bookingPage) {
            $this->bookingPageUrl = get_permalink($bookingPage);
            $this->onBookingPage = get_queried_object_id() === $bookingPage->ID;
        }

        $this->fill(BookingQuery::sanitize($this->booking));

        if (! $this->showVehicle) {
            $this->reset('vehicle');
        }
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

        $booking = $this->only(BookingQuery::FIELDS);

        if ($this->onBookingPage || ! $this->redirect) {
            $this->booking = BookingQuery::filter($booking);
            $this->dispatch('booking-updated', category: $this->category, booking: $booking);

            return;
        }

        $this->redirect(BookingQuery::url(add_query_arg('category', $this->category, $this->bookingPageUrl), $booking));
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
            ...($this->showVehicle ? ['vehicle' => ['required', Rule::in($this->vehicles()->pluck('id'))]] : []),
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
