@use('Otomaties\CarmanClient\Booking\BookingQuery')
@use('Otomaties\CarmanClient\Pricing\PriceTable')

<div class="carman-reservation-form">
  @if ($reservationId)
    <div
      class="alert alert-success"
      role="status"
    >
      <h2 class="h4">{{ __('Thank you for your reservation!', 'otomaties-carman-client') }}</h2>
      <p class="mb-0">
        {{ __('We have received your reservation and will contact you as soon as possible to confirm it.', 'otomaties-carman-client') }}
      </p>
    </div>
  @else
    <form
      wire:submit="submit"
      novalidate
    >
      {{-- The rental period is entered in the rental period or booking form, which show their own errors --}}
      @if ($errors->hasAny(BookingQuery::FIELDS))
        <div
          class="alert alert-danger"
          role="alert"
        >
          @if ($errors->has('vehicle'))
            {{ __('Choose a vehicle and your rental period first.', 'otomaties-carman-client') }}
          @else
            {{ __('Check your rental period.', 'otomaties-carman-client') }}
          @endif
        </div>
      @endif

      <div class="row g-5">
        <div class="col-lg-7">
          @if ($this->availableAccessories->isNotEmpty())
            <section class="mb-5">
              <h2 class="h4 mb-4">{{ __('Other customers also rented these accessories.', 'otomaties-carman-client') }}
              </h2>

              <div class="row row-cols-2 row-cols-md-4 g-4">
                @foreach ($this->availableAccessories as $accessory)
                  @php($quantity = $accessories[$accessory['id']] ?? 0)
                  <div
                    class="col text-center"
                    wire:key="accessory-{{ $accessory['id'] }}"
                  >
                    <div class="ratio ratio-1x1 mb-2">
                      @if ($accessory['image'])
                        <img
                          class="object-fit-contain"
                          src="{{ $accessory['image'] }}"
                          alt=""
                          loading="lazy"
                        >
                      @else
                        <div class="d-flex align-items-center justify-content-center text-light">
                          @svg('fas-box', ['height' => '2em'])
                        </div>
                      @endif
                    </div>

                    <h3 class="h6 mb-1">{{ $accessory['name'] }}</h3>
                    <p class="small text-primary mb-2">
                      @if ($accessory['is_free'])
                        {{ __('Free', 'otomaties-carman-client') }}
                      @else
                        {{-- translators: %s: price per day --}}
                        {{ sprintf(__('From %s/day', 'otomaties-carman-client'), PriceTable::format(PriceTable::price($accessory['prices'], 1))) }}
                      @endif
                    </p>

                    @if ($quantity)
                      <div class="input-group input-group-sm justify-content-center">
                        <button
                          class="btn btn-outline-primary"
                          type="button"
                          aria-label="{{ sprintf(__('Remove %s', 'otomaties-carman-client'), $accessory['name']) }}"
                          wire:click="removeAccessory({{ $accessory['id'] }})"
                        >@svg('fas-minus', ['height' => '1em'])</button>
                        <span class="input-group-text">{{ $quantity }}</span>
                        <button
                          class="btn btn-outline-primary"
                          type="button"
                          aria-label="{{ sprintf(__('Add %s', 'otomaties-carman-client'), $accessory['name']) }}"
                          wire:click="addAccessory({{ $accessory['id'] }})"
                          @disabled($quantity >= $accessory['max_amount'])
                        >@svg('fas-plus', ['height' => '1em'])</button>
                      </div>
                    @else
                      <button
                        class="btn btn-sm btn-outline-primary"
                        type="button"
                        wire:click="addAccessory({{ $accessory['id'] }})"
                      >{{ __('Add', 'otomaties-carman-client') }}</button>
                    @endif
                  </div>
                @endforeach
              </div>
            </section>
          @endif

          @if ($this->insurances->count() > 1)
            <section class="mb-5">
              <h2 class="h4 mb-3">{{ __('Insurance', 'otomaties-carman-client') }}</h2>

              @foreach ($this->insurances as $option)
                <div
                  class="form-check mb-2"
                  wire:key="insurance-{{ $option['id'] }}"
                >
                  <input
                    class="form-check-input @error('insurance') is-invalid @enderror"
                    id="reservation-insurance-{{ $option['id'] }}"
                    type="radio"
                    value="{{ $option['id'] }}"
                    wire:model.live="insurance"
                  >
                  <label
                    class="form-check-label"
                    for="reservation-insurance-{{ $option['id'] }}"
                  >
                    {{ $option['name'] }}
                    @if ($option['subtitle'])
                      <span class="d-block small text-body-secondary">{{ $option['subtitle'] }}</span>
                    @endif
                  </label>
                </div>
              @endforeach
              @error('insurance')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </section>
          @endif

          <section>
            <h2 class="mb-3">{{ __('Contact details', 'otomaties-carman-client') }}</h2>

            <div class="form-check mb-3">
              <input
                class="form-check-input"
                id="reservation-is-business"
                type="checkbox"
                wire:model.live="isBusiness"
              >
              <label
                class="form-check-label"
                for="reservation-is-business"
              >{{ __('Professional use', 'otomaties-carman-client') }}</label>
            </div>

            <div class="row g-3">
              @php(
    $fields = array_filter([
        'companyName' => $isBusiness ? ['label' => __('Company name', 'otomaties-carman-client'), 'class' => 'col-md-6', 'autocomplete' => 'organization'] : null,
        'vatNumber' => $isBusiness ? ['label' => __('VAT number', 'otomaties-carman-client'), 'class' => 'col-md-6', 'autocomplete' => 'off'] : null,
        'firstName' => ['label' => __('First name', 'otomaties-carman-client'), 'class' => 'col-md-6', 'autocomplete' => 'given-name'],
        'lastName' => ['label' => __('Last name', 'otomaties-carman-client'), 'class' => 'col-md-6', 'autocomplete' => 'family-name'],
        'phone' => ['label' => __('Phone number', 'otomaties-carman-client'), 'class' => 'col-md-6', 'autocomplete' => 'tel', 'type' => 'tel'],
        'email' => ['label' => __('Email address', 'otomaties-carman-client'), 'class' => 'col-md-6', 'autocomplete' => 'email', 'type' => 'email'],
        'street' => ['label' => __('Street and number', 'otomaties-carman-client'), 'class' => 'col-md-6', 'autocomplete' => 'street-address'],
        'city' => ['label' => __('City', 'otomaties-carman-client'), 'class' => 'col-md-4', 'autocomplete' => 'address-level2'],
        'postalCode' => ['label' => __('Postal code', 'otomaties-carman-client'), 'class' => 'col-md-2', 'autocomplete' => 'postal-code']
    ])
)
              @foreach ($fields as $name => $field)
                <div
                  class="{{ $field['class'] }}"
                  wire:key="contact-{{ $name }}"
                >
                  <label
                    class="visually-hidden"
                    for="reservation-{{ $name }}"
                  >{{ $field['label'] }}</label>
                  <input
                    class="form-control @error($name) is-invalid @enderror"
                    id="reservation-{{ $name }}"
                    type="{{ $field['type'] ?? 'text' }}"
                    placeholder="{{ $field['label'] }}"
                    autocomplete="{{ $field['autocomplete'] }}"
                    wire:model.blur="{{ $name }}"
                  >
                  @error($name)
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
              @endforeach

              <div class="col-12">
                <label
                  class="visually-hidden"
                  for="reservation-remarks"
                >{{ __('Remarks', 'otomaties-carman-client') }}</label>
                <textarea
                  class="form-control @error('remarks') is-invalid @enderror"
                  id="reservation-remarks"
                  rows="4"
                  placeholder="{{ __('Remarks (optional)', 'otomaties-carman-client') }}"
                  wire:model.blur="remarks"
                ></textarea>
                @error('remarks')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12">
                <div class="form-check">
                  <input
                    class="form-check-input @error('acceptTerms') is-invalid @enderror"
                    id="reservation-accept-terms"
                    type="checkbox"
                    wire:model="acceptTerms"
                  >
                  <label
                    class="form-check-label"
                    for="reservation-accept-terms"
                  >{{ __('I agree to the terms and conditions', 'otomaties-carman-client') }}</label>
                  @error('acceptTerms')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
              </div>

            </div>
          </section>
        </div>

        {{-- On mobile, the overview is a bar fixed to the bottom of the screen that expands to show the details --}}
        <div
          class="col-lg-5"
          x-data="{ expanded: false }"
          x-on:keydown.escape.window="expanded = false"
        >
          {{-- __dispatch: the rental period or vehicle changed in another component --}}
          @php($estimateTargets = '__dispatch, insurance, addAccessory, removeAccessory, applyDiscountCode')
          @php($estimate = $this->estimate)
          <div
            class="carman-reservation-form__backdrop d-lg-none"
            x-show="expanded"
            x-transition.opacity
            x-on:click="expanded = false"
            style="display: none"
          ></div>

          <aside
            class="carman-reservation-form__overview card sticky-lg-top overflow-hidden"
            {{-- Below the fixed header --}}
            style="top: 1rem;"
            x-bind:class="{ 'is-expanded': expanded }"
            aria-live="polite"
            wire:loading.attr="aria-busy"
            wire:target="{{ $estimateTargets }}"
          >
            <button
              class="carman-reservation-form__toggle d-flex d-lg-none align-items-center w-100 gap-2 border-0 bg-white px-4 py-3 text-start"
              type="button"
              aria-controls="reservation-overview-details"
              x-bind:aria-expanded="expanded"
              x-on:click="expanded = !expanded"
            >
              @if ($estimate)
                <span class="fw-bold">{{ __('Total', 'otomaties-carman-client') }}
                  <small class="fw-normal">{{ __('(incl. VAT)', 'otomaties-carman-client') }}</small></span>
                <span class="fw-bold fs-5 ms-auto">{{ PriceTable::format($estimate->total()) }}</span>
              @else
                <span class="fw-bold me-auto">{{ __('Estimated cost', 'otomaties-carman-client') }}</span>
              @endif
              <span class="small text-primary d-flex align-items-center gap-1">
                {{ __('Details', 'otomaties-carman-client') }}
                <span class="carman-reservation-form__toggle-icon">@svg('fas-chevron-up', ['height' => '0.875em', 'aria-hidden' => 'true'])</span>
              </span>
            </button>

            <div
              class="carman-reservation-form__details"
              id="reservation-overview-details"
            >
              @if ($this->car['image'] ?? null)
                <img
                  class="card-img-top object-fit-cover d-none d-lg-block"
                  src="{{ $this->car['image'] }}"
                  alt=""
                  style="aspect-ratio: 16 / 9"
                >
              @endif

              <div class="card-body p-4">
                @if ($estimate)
                  <div class="d-flex align-items-center mb-3 gap-3">
                    @include('carman-client::partials.reservation-thumbnail')
                    <div>
                      <h2 class="h4 text-primary mb-1">
                        @if ($estimate->days())
                          {{-- translators: %d: number of days --}}
                          {{ sprintf(_n('Estimated cost - %d day', 'Estimated cost - %d days', $estimate->days(), 'otomaties-carman-client'), $estimate->days()) }}
                        @else
                          {{ __('Estimated cost - half day', 'otomaties-carman-client') }}
                        @endif
                      </h2>
                      <p class="h5 mb-0">{{ $this->car['name'] }}</p>
                    </div>
                  </div>

                  <div class="d-flex justify-content-between">
                    <span>{{ __('Price', 'otomaties-carman-client') }}
                      <small>{{ __('(incl. VAT)', 'otomaties-carman-client') }}</small></span>
                    <span>{{ PriceTable::format($estimate->rentalPrice()) }}</span>
                  </div>

                  @if ($estimate->insurance() || $estimate->accessories()->isNotEmpty() || $estimate->environmentalFee())
                    <hr class="border-primary">
                    @if ($estimate->insurance())
                      <div class="d-flex justify-content-between">
                        <span>{{ __('Insurance', 'otomaties-carman-client') }}</span>
                        <span>{{ PriceTable::format($estimate->insurance()['total']) }}</span>
                      </div>
                    @endif
                    @foreach ($estimate->accessories() as $line)
                      <div class="d-flex justify-content-between">
                        <span>{{ $line['quantity'] }}x {{ $line['name'] }}</span>
                        <span>{{ PriceTable::format($line['total']) }}</span>
                      </div>
                    @endforeach
                    @if ($estimate->environmentalFee())
                      <div class="d-flex justify-content-between">
                        <span>{{ __('Environmental fee', 'otomaties-carman-client') }}</span>
                        <span>{{ PriceTable::format($estimate->environmentalFee()) }}</span>
                      </div>
                    @endif
                  @endif

                  @if ($estimate->discount())
                    <hr class="border-primary">
                    <div class="d-flex justify-content-between text-success">
                      {{-- translators: 1: discount code, 2: percentage --}}
                      <span>{{ sprintf(__('Discount %1$s (-%2$s%%)', 'otomaties-carman-client'), $this->discount['code'], number_format_i18n($estimate->discountPercentage(), fmod($estimate->discountPercentage(), 1) ? 2 : 0)) }}</span>
                      <span>- {{ PriceTable::format($estimate->discount()) }}</span>
                    </div>
                  @endif

                  <hr class="border-primary">
                  <div class="d-flex justify-content-between fw-bold fs-5">
                    <span>{{ __('Total', 'otomaties-carman-client') }} <small
                        class="fw-normal fs-6">{{ __('(incl. VAT)', 'otomaties-carman-client') }}</small></span>
                    <span>{{ PriceTable::format($estimate->total()) }}</span>
                  </div>

                  <div class="my-3">
                    <label
                      class="visually-hidden"
                      for="reservation-discount-code"
                    >{{ __('Discount code', 'otomaties-carman-client') }}</label>
                    <div @class([
                        'input-group',
                        'has-validation' => $errors->has('discountCode'),
                    ])>
                      <input
                        id="reservation-discount-code"
                        @class([
                            'form-control border-primary',
                            'is-invalid' => $errors->has('discountCode'),
                            'is-valid' => $this->discount,
                        ])
                        type="text"
                        placeholder="{{ __('Enter discount code', 'otomaties-carman-client') }}"
                        wire:model="discountCode"
                        wire:keydown.enter.prevent="applyDiscountCode"
                      >
                      <button
                        class="btn btn-outline-primary"
                        type="button"
                        wire:click="applyDiscountCode"
                        wire:loading.attr="disabled"
                        wire:target="applyDiscountCode"
                      >{{ __('Apply', 'otomaties-carman-client') }}</button>
                      @error('discountCode')
                        <div class="invalid-feedback">{{ $message }}</div>
                      @enderror
                      @if ($this->discount)
                        <div class="valid-feedback">{{ __('Discount code applied.', 'otomaties-carman-client') }}
                        </div>
                      @endif
                    </div>
                  </div>

                  <dl class="row small mb-0">
                    @if ($estimate->kmIncluded())
                      <dt class="col-8 fw-normal">{{ __('Free km', 'otomaties-carman-client') }}</dt>
                      <dd class="col-4 mb-0 text-end">{{ number_format_i18n($estimate->kmIncluded()) }} km</dd>
                    @endif
                    @if ($estimate->deposit())
                      <dt class="col-8 fw-normal">{{ __('Deposit', 'otomaties-carman-client') }}</dt>
                      <dd class="col-4 mb-0 text-end">{{ PriceTable::format($estimate->deposit()) }}</dd>
                    @endif
                    @if ($estimate->extraKmPrice())
                      <dt class="col-8 fw-normal">{{ __('Extra km price', 'otomaties-carman-client') }}</dt>
                      <dd class="col-4 mb-0 text-end">{{ PriceTable::format($estimate->extraKmPrice()) }}</dd>
                    @endif
                  </dl>
                @elseif ($this->exceedsMaxRentalDays)
                  @php($links = $this->longRentalLinks)
                  <div
                    class="carman-reservation-form__long-rental text-center"
                    role="status"
                  >
                    <span class="d-block text-primary mb-2">@svg('fas-circle-info', ['height' => '1.5em', 'aria-hidden' => 'true'])</span>
                    @php($shortlease = $this->car['is_available_for_short_lease'])
                    <p class="fw-semibold mb-0">
                      @if ($shortlease)
                        {{ __('This vehicle is available for shortlease. Contact us for more information.', 'otomaties-carman-client') }}
                      @else
                        {{ __('For longer periods, please contact us for a personalised quote.', 'otomaties-carman-client') }}
                      @endif
                    </p>

                    @if ($links['contact'])
                      <a
                        class="btn btn-primary w-100 mt-4"
                        href="{{ $links['contact'] }}"
                      >@svg('fas-angle-right', ['height' => '1em', 'aria-hidden' => 'true']) {{ __('Contact us', 'otomaties-carman-client') }}</a>
                    @endif

                    @if ($shortlease && $links['shortlease'])
                      <a
                        class="d-inline-block link-secondary small mt-3"
                        href="{{ $links['shortlease'] }}"
                      >{{ __('More about shortlease', 'otomaties-carman-client') }} @svg('fas-angle-right', ['height' => '1em', 'aria-hidden' => 'true'])</a>
                    @elseif ($links['long_term_rental'])
                      <a
                        class="d-inline-block link-secondary small mt-3"
                        href="{{ $links['long_term_rental'] }}"
                      >{{ __('More about long term rental', 'otomaties-carman-client') }} @svg('fas-angle-right', ['height' => '1em', 'aria-hidden' => 'true'])</a>
                    @endif
                  </div>
                @elseif ($this->quoteFailed)
                  <div class="d-flex align-items-center mb-3 gap-3">
                    @include('carman-client::partials.reservation-thumbnail')
                    <h2 class="h4 text-primary mb-0">{{ __('Estimated cost', 'otomaties-carman-client') }}</h2>
                  </div>
                  <p class="mb-0">
                    {{ __('The price could not be calculated, please try again later.', 'otomaties-carman-client') }}
                  </p>
                @else
                  <div class="d-flex align-items-center mb-3 gap-3">
                    @include('carman-client::partials.reservation-thumbnail')
                    <h2 class="h4 text-primary mb-0">{{ __('Estimated cost', 'otomaties-carman-client') }}</h2>
                  </div>
                  <p class="mb-0">
                    @if ($this->car)
                      {{ __('Choose your pickup and return moment to see the estimated cost.', 'otomaties-carman-client') }}
                    @else
                      {{ __('Choose a vehicle and your pickup and return moment to see the estimated cost.', 'otomaties-carman-client') }}
                    @endif
                  </p>
                @endif
              </div>

              @php($summary = $this->summary)
              @if (!$this->exceedsMaxRentalDays && array_filter([...$summary['pickup'], ...$summary['return'], $summary['insurance']]))
                <dl class="carman-reservation-form__summary card-body small bg-body-secondary mb-0 p-4">
                  @foreach (['pickup' => __('Pickup', 'otomaties-carman-client'), 'return' => __('Return', 'otomaties-carman-client')] as $moment => $label)
                    @if (array_filter($summary[$moment]))
                      <dt class="text-primary">{{ $label }}:</dt>
                      <dd>{{ implode(' : ', array_filter($summary[$moment])) }}</dd>
                    @endif
                  @endforeach
                  @if ($summary['insurance'])
                    <dt class="text-primary">{{ __('Accident insurance', 'otomaties-carman-client') }}:</dt>
                    <dd class="mb-0">{{ $summary['insurance'] }}</dd>
                  @endif
                </dl>
              @endif
            </div>

            {{-- Longer rentals can't be booked online, the notice above links to the contact page instead --}}
            @unless ($this->exceedsMaxRentalDays)
              @error('reservation')
                <div
                  class="alert alert-danger rounded-0 small mb-0"
                  role="alert"
                >{{ $message }}</div>
              @enderror

              <button
                class="carman-reservation-form__submit btn btn-primary w-100 rounded-0 text-uppercase py-3"
                type="submit"
                {{-- Out of the way of the invalid fields --}}
                x-on:click="expanded = false"
              >
                <span
                  wire:loading.remove
                  wire:target="submit"
                >{{ __('Reserve', 'otomaties-carman-client') }}</span>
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
            @endunless

            <div
              class="position-absolute w-100 h-100 align-items-center justify-content-center bg-light start-0 top-0 bg-opacity-75"
              {{-- Above focused input group buttons (z-index: 5) --}}
              style="z-index: 6"
              wire:loading.flex
              wire:target="{{ $estimateTargets }}"
            >
              <span
                class="spinner-border text-primary"
                aria-hidden="true"
              ></span>
              <span class="visually-hidden">{{ __('Loading...', 'otomaties-carman-client') }}</span>
            </div>
          </aside>
        </div>
      </div>
    </form>
  @endif
</div>
