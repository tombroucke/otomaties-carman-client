<?php

namespace Otomaties\CarmanClient\Livewire;

use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Otomaties\CarmanClient\Facades\Rental;

/**
 * The category tabs of the booking form without the form, to filter the vehicle overview on the page
 */
class CategoryTabs extends Component
{
    #[Url]
    public string $category = '';

    public function mount(string $category = ''): void
    {
        $category = $this->category ?: $category;
        $this->category = Rental::category($category) ? $category : Rental::categories()->value('slug');
    }

    public function selectCategory(string $category): void
    {
        if (! Rental::category($category) || $category === $this->category) {
            return;
        }

        $this->category = $category;
        $this->dispatch('category-changed', category: $category);
    }

    /**
     * Follow a category chosen elsewhere, e.g. in a booking form on the same page
     */
    #[On('category-changed')]
    public function syncCategory(string $category): void
    {
        if (Rental::category($category)) {
            $this->category = $category;
        }
    }

    #[On('booking-updated')]
    public function updateBooking(string $category, array $booking): void
    {
        $this->syncCategory($category);
    }

    #[Computed]
    public function categories(): Collection
    {
        return Rental::categories();
    }

    public function render()
    {
        return view('carman-client::livewire.category-tabs');
    }
}
