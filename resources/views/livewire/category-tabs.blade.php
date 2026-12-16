<div class="carman-category-tabs">
  <fieldset class="carman-category-tabs__category-select d-xl-none">
    <legend class="form-label visually-hidden">{{ __('Category', 'otomaties-carman-client') }}</legend>
    <div class="carman-category-tabs__category-select__options">
      @foreach ($this->categories as $tab)
        <div
          class="carman-category-tabs__category-select__option"
          wire:key="category-tabs-option-{{ $tab['slug'] }}"
        >
          <input
            class="visually-hidden"
            id="category-tabs-option-{{ $tab['slug'] }}"
            name="category-tabs-category"
            type="radio"
            value="{{ $tab['slug'] }}"
            wire:change="selectCategory($event.target.value)"
            @checked($tab['slug'] === $this->category)
          >
          <label for="category-tabs-option-{{ $tab['slug'] }}">
            @if ($tab['icon_svg'])
              {!! $tab['icon_svg'] !!}
            @elseif ($tab['icon_url'])
              <img
                src="{{ $tab['icon_url'] }}"
                alt=""
                height="16"
                style="height: 1.5em;"
              >
            @endif
            <span>{{ $tab['name'] }}</span>
          </label>
        </div>
      @endforeach
    </div>
  </fieldset>

  <ul class="nav nav-tabs d-none d-xl-flex">
    @foreach ($this->categories as $tab)
      <li
        class="nav-item"
        wire:key="category-tabs-tab-{{ $tab['slug'] }}"
      >
        <button
          @class(['nav-link', 'active' => $tab['slug'] === $this->category])
          type="button"
          aria-pressed="{{ $tab['slug'] === $this->category ? 'true' : 'false' }}"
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
</div>
