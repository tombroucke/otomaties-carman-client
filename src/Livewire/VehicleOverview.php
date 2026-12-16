<?php

namespace Otomaties\CarmanClient\Livewire;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Otomaties\CarmanClient\Booking\BookingQuery;
use Otomaties\CarmanClient\Facades\Rental;

class VehicleOverview extends Component
{
    #[Url]
    public string $category = '';

    /**
     * Selected option slugs, keyed by filter
     */
    #[Url]
    public array $options = [];

    /**
     * Which vehicles are shown: 'rental' for vehicles that are not available for shortlease, 'shortlease' for
     * vehicles that are
     */
    #[Locked]
    public string $type = 'rental';

    /**
     * Booking details from the booking form
     */
    #[Url]
    public array $booking = [];

    public function mount(string $category = '', string $type = 'rental'): void
    {
        $this->type = $type === 'shortlease' ? 'shortlease' : 'rental';
        $category = $this->category ?: $category;
        $this->category = Rental::category($category) ? $category : '';
        $this->ensureCategory();
        $this->initializeFilters();
    }

    /**
     * Shortlease vehicles are shown for all categories when no category is chosen. For rental vehicles, the
     * first category is shown.
     */
    private function ensureCategory(): void
    {
        if ($this->category === '' && $this->type === 'rental') {
            $this->category = Rental::categories()->value('slug');
        }
    }

    #[On('category-changed')]
    public function selectCategory(string $category): void
    {
        if (! Rental::category($category)) {
            return;
        }

        $this->category = $category;
        $this->resetFilters();
    }

    #[On('booking-updated')]
    public function updateBooking(string $category, array $booking): void
    {
        $this->booking = BookingQuery::filter($booking);

        if ($category !== $this->category) {
            $this->selectCategory($category);
        }
    }

    public function resetFilters(): void
    {
        $this->reset('options');
        $this->ensureCategory();
        $this->initializeFilters();
    }

    /**
     * Every filter needs an array, otherwise Livewire binds its checkboxes as booleans
     */
    private function initializeFilters(): void
    {
        $filters = Rental::filters()->map(fn () => []);

        $this->options = collect($this->options)
            ->only($filters->keys())
            ->map(fn ($options) => array_values((array) $options))
            ->union($filters)
            ->all();
    }

    #[Computed]
    public function heading(): string
    {
        if ($this->category === '') {
            return __('Our shortlease vehicles', 'otomaties-carman-client');
        }

        /* translators: %s: singular category name, e.g. "bestelwagen" */
        return sprintf(__('Rent your %s today', 'otomaties-carman-client'), Rental::category($this->category)['singular']);
    }

    /**
     * Human readable booking details, e.g. "Pickup in Kortrijk on 16/11/2026 09:00, return in ..."
     */
    #[Computed]
    public function bookingSummary(): ?string
    {
        $booking = $this->booking;
        if (empty($booking['pickupLocation']) || empty($booking['pickupDate']) || empty($booking['returnDate'])) {
            return null;
        }

        $locations = Rental::locations()->pluck('name', 'id');
        $returnLocation = ! empty($booking['differentReturnLocation']) ? ($booking['returnLocation'] ?? '') : $booking['pickupLocation'];
        $format = get_option('date_format').' '.get_option('time_format');
        $moment = fn (string $type) => wp_date($format, Carbon::parse(sprintf(
            '%s %s:%s',
            $booking[$type.'Date'],
            $booking[$type.'Hour'] ?? '00',
            $booking[$type.'Minute'] ?? '00',
        ), wp_timezone())->getTimestamp());

        return sprintf(
            /* translators: 1: pickup location, 2: pickup date, 3: return location, 4: return date */
            __('Pickup in %1$s on %2$s, return in %3$s on %4$s', 'otomaties-carman-client'),
            $locations->get($booking['pickupLocation'], $booking['pickupLocation']),
            $moment('pickup'),
            $locations->get($returnLocation, $returnLocation),
            $moment('return'),
        );
    }

    /**
     * Vehicles of the current category and type, before filtering
     */
    private function vehiclesOfType(): Collection
    {
        return Rental::vehicles($this->category)
            ->where('is_available_for_short_lease', $this->type === 'shortlease');
    }

    /**
     * Vehicles with at least one of the selected options of every filter
     */
    #[Computed]
    public function vehicles(): Collection
    {
        $selected = collect($this->options)->filter();

        return $this->vehiclesOfType()
            ->filter(fn (array $vehicle) => $selected->every(
                fn (array $options) => array_intersect($options, $vehicle['options']) !== []
            ))
            ->values();
    }

    /**
     * The page of a vehicle, with the booking to prefill its rental period. The vehicle is fixed on its page.
     * Shortlease vehicles link to their shortlease page, which has no rental period.
     */
    public function vehicleUrl(array $vehicle): string
    {
        if ($this->type === 'shortlease') {
            return $vehicle['shortlease_url'];
        }

        return BookingQuery::url($vehicle['url'], Arr::except($this->booking, 'vehicle'));
    }

    /**
     * Filters from the Carman settings, limited to the options available in the current category and type
     */
    #[Computed]
    public function filters(): Collection
    {
        $availableOptions = $this->vehiclesOfType()->pluck('options')->flatten()->unique();
        $options = Rental::options();

        return Rental::filters()
            ->map(fn (array $filter) => [
                'label' => $filter['label'],
                'options' => collect($filter['options'])
                    ->intersect($availableOptions)
                    ->mapWithKeys(fn (string $slug) => [$slug => $options[$slug]['name']]),
            ])
            ->filter(fn (array $filter) => $filter['options']->isNotEmpty());
    }

    public function render()
    {
        return view('carman-client::livewire.vehicle-overview');
    }
}
