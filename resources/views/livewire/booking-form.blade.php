<div class="carman-booking-form">
  <ul
    class="nav nav-tabs"
    role="tablist"
  >
    @foreach ($this->categories as $tab)
      <li
        class="nav-item"
        role="presentation"
        wire:key="booking-tab-{{ $tab['slug'] }}"
      >
        <button
          id="booking-{{ $tab['slug'] }}-tab"
          @class(['nav-link', 'active' => $tab['slug'] === $this->category])
          type="button"
          role="tab"
          aria-controls="booking-{{ $tab['slug'] }}"
          aria-selected="{{ $tab['slug'] === $this->category ? 'true' : 'false' }}"
          wire:click="selectCategory('{{ $tab['slug'] }}')"
        >
          @if ($tab['icon_svg'])
            {!! $tab['icon_svg'] !!}
          @elseif ($tab['icon_url'])
            <img
              src="{{ $tab['icon_url'] }}"
              alt=""
              height="16"
              style="height: 1em;"
            >
          @endif
          <span>{{ $tab['name'] }}</span>
        </button>
      </li>
    @endforeach
  </ul>

  <div class="tab-content">
    @foreach ($this->categories as $tab)
      <div
        id="booking-{{ $tab['slug'] }}"
        @class([
            'carman-booking-form__car-category',
            'tab-pane',
            'fade',
            'show active' => $tab['slug'] === $this->category,
        ])
        role="tabpanel"
        aria-labelledby="booking-{{ $tab['slug'] }}-tab"
        wire:key="booking-pane-{{ $tab['slug'] }}"
      >
        @if ($tab['slug'] === $this->category)
          <form
            wire:submit="submit"
            novalidate
          >
            <div class="d-flex carman-booking-form__car-category__filters">
              <div>
                <label
                  class="form-label"
                  for="booking-vehicle"
                >{{ ucfirst(sprintf(__('%s type', 'otomaties-carman-client'), $tab['singular'])) }}</label>
                <select
                  class="form-select @error('vehicle') is-invalid @enderror"
                  id="booking-vehicle"
                  wire:model="vehicle"
                >
                  <option value="">{{ __('Choose a vehicle', 'otomaties-carman-client') }}</option>
                  @foreach ($this->vehicles as $option)
                    <option
                      value="{{ $option['id'] }}"
                      wire:key="booking-vehicle-{{ $option['id'] }}"
                    >{{ $option['name'] }}</option>
                  @endforeach
                </select>
                @error('vehicle')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              @include('carman-client::partials.rental-period', [
                  'idPrefix' => 'booking',
                  'columnClass' => 'col-lg-3',
                  'shortleaseUrl' => $shortleaseUrl,
              ])
            </div>

            <button
              class="btn btn-primary carman-booking-form__car-category__submit"
              type="submit"
            >
              <span
                wire:loading.remove
                wire:target="submit"
              >{{ __('Calculate price', 'otomaties-carman-client') }}</span>
              <span
                wire:loading
                wire:target="submit"
              >
                <span
                  class="spinner-border spinner-border-sm"
                  aria-hidden="true"
                ></span>
                <span class="visually-hidden">{{ __('Loading...', 'otomaties-carman-client') }}</span>
              </span>
            </button>
          </form>
        @endif
      </div>
    @endforeach
  </div>
</div>
