<div class="carman-rental-period">
  <div class="row g-3">
    @include('carman-client::partials.rental-period', [
        'idPrefix' => 'rental-period',
        'columnClass' => 'col-lg-4',
        'shortleaseUrl' => $shortleaseUrl,
        'live' => true,
    ])
  </div>
</div>
