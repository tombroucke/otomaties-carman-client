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
     * The booking, kept in the url so the page can be refreshed or shared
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

    /**
     * Whether submitting redirects to the booking page. Without redirect, e.g. on the booking page itself, there is
     * no submit button and every change is dispatched to the components on the page, e.g. a reservation form.
     */
    #[Locked]
    public bool $redirect = true;

    public function mount(string $category = '', string $shortleaseUrl = '', bool $redirect = true): void
    {
        $category = $this->category ?: $category;
        $this->category = Rental::category($category) ? $category : Rental::categories()->value('slug');
        $shortleasePage = get_field('shortlease_page', 'option');
        $this->shortleaseUrl = $shortleaseUrl ?: ($shortleasePage ? (get_permalink($shortleasePage) ?: '') : '');

        $bookingPage = get_field('booking_page', 'option');
        if ($bookingPage) {
            $this->bookingPageUrl = get_permalink($bookingPage);
        }

        $this->redirect = $redirect && $this->bookingPageUrl && get_queried_object_id() !== $bookingPage->ID;

        $this->fill(BookingQuery::sanitize($this->booking));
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

        if (! $this->redirect) {
            $this->dispatchBooking();
        }
    }

    /**
     * Without redirect, every change updates the components on the page
     */
    public function updated(string $property): void
    {
        if ($this->redirect || ! in_array($property, BookingQuery::FIELDS, true)) {
            return;
        }

        $this->resetValidation($property);
        $this->dispatchBooking();
    }

    private function dispatchBooking(): void
    {
        $booking = $this->only(BookingQuery::FIELDS);

        $this->booking = BookingQuery::filter($booking);
        $this->dispatch('booking-updated', category: $this->category, booking: $booking);
    }

    /**
     * Redirect to the booking page with the booking
     */
    public function submit(): void
    {
        if (! $this->redirect) {
            return;
        }

        $this->validate();

        if (! $this->validateRentalPeriodOrder()) {
            return;
        }

        $booking = $this->only(BookingQuery::FIELDS);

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
