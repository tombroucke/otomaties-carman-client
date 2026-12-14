{{-- Small car image next to the estimated cost heading, on mobile the large card image is hidden --}}
@if ($this->car['image'] ?? null)
  <img
    class="d-lg-none flex-shrink-0 rounded object-fit-cover"
    src="{{ $this->car['image'] }}"
    alt=""
    width="80"
    height="80"
    style="aspect-ratio: 1"
  >
@endif
