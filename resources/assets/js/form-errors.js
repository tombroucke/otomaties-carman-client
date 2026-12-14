/**
 * Scroll to the first invalid field after a booking or reservation form is submitted.
 *
 * The reservation form dispatches the validation of the rental period to another component, so the
 * errors only show after that request too. We wait until no requests are pending before scrolling.
 */
const registerFormErrors = () => {
  const selector = ['.carman-booking-form', '.carman-rental-period', '.carman-reservation-form']
    .map((form) => `${form} .is-invalid`)
    .join(', ');

  let pending = 0;
  let submitted = false;

  const scrollToFirstError = () => {
    const invalid = document.querySelector(selector);
    if (!invalid) {
      return;
    }

    // The datepicker marks its wrapper as invalid, the visible input is inside
    const field = invalid.matches('input, select, textarea')
      ? invalid
      : invalid.querySelector('input:not([type="hidden"]), select, textarea') ?? invalid;

    // Keep the label in view, unless it's visually hidden
    const label = field.id ? document.querySelector(`label[for="${field.id}"]:not(.visually-hidden)`) : null;

    // Clear the fixed header
    const offset = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-height')) || 0;
    const top = (label ?? field).getBoundingClientRect().top + window.scrollY - offset - 16;

    window.scrollTo({ top, behavior: 'smooth' });
    field.focus({ preventScroll: true });
  };

  const settle = () => {
    pending--;

    // Let dispatched events start their requests first
    setTimeout(() => {
      if (submitted && pending === 0) {
        submitted = false;
        scrollToFirstError();
      }
    }, 50);
  };

  window.Livewire.hook('commit', ({ commit, succeed, fail }) => {
    pending++;

    if (commit.calls.some((call) => call.method === 'submit')) {
      submitted = true;
    }

    succeed(settle);
    fail(settle);
  });
};

if (window.Livewire) {
  registerFormErrors();
} else {
  document.addEventListener('livewire:init', registerFormErrors);
}
