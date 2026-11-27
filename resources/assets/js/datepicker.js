/**
 * Flatpickr on the date fields of the rental period. The input keeps its Y-m-d value for wire:model,
 * visitors see and pick the date in a localized alt input.
 *
 * Markup: a wrapper with x-data that Livewire may update (e.g. the is-invalid class), around a
 * wire:ignore element holding the input, as Livewire would remove the alt input flatpickr adds.
 */
document.addEventListener('alpine:init', () => {
  window.Alpine.data('carmanDatepicker', ({ model, minDate = 'today', minDateFrom = null, locale = 'default', altFormat = 'd/m/Y' }) => ({
    picker: null,
    observer: null,

    init() {
      this.picker = window.flatpickr(this.$refs.input, {
        locale,
        altFormat,
        altInput: true,
        altInputClass: 'form-control',
        dateFormat: 'Y-m-d',
        disableMobile: true,
        minDate: this.minDate(minDate, minDateFrom),
        defaultDate: this.$wire.get(model) || null,
      });

      // The original input is hidden, the label belongs to the alt input
      this.picker.altInput.id = this.$refs.input.id;
      this.$refs.input.removeAttribute('id');

      // Dates set by the component, e.g. when a booking is restored
      this.$wire.$watch(model, (value) => this.picker.setDate(value || null, false));

      // E.g. the return date can't be before the pickup date
      if (minDateFrom) {
        this.$wire.$watch(minDateFrom, () => this.picker.set('minDate', this.minDate(minDate, minDateFrom)));
      }

      // The alt input is ignored by Livewire, so it copies the validation state of the wrapper
      const syncValidation = () => this.picker.altInput.classList.toggle('is-invalid', this.$el.classList.contains('is-invalid'));

      syncValidation();
      this.observer = new MutationObserver(syncValidation);
      this.observer.observe(this.$el, { attributes: true, attributeFilter: ['class'] });
    },

    destroy() {
      this.observer?.disconnect();
      this.picker?.destroy();
    },

    minDate(minDate, minDateFrom) {
      return (minDateFrom && this.$wire.get(minDateFrom)) || minDate;
    },
  }));
});
