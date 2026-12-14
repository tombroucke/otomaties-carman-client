<?php

namespace Otomaties\CarmanClient;

use Otomaties\WpFluentHooks\Action;

/**
 * Front-end assets. They're registered on every page and enqueued by the views that need them,
 * so they're only loaded on pages with a booking or reservation form.
 */
class Assets
{
    public const DATEPICKER = 'carman-client-datepicker';

    public const FORM_ERRORS = 'carman-client-form-errors';

    private const FLATPICKR = 'carman-client-flatpickr';

    private const FLATPICKR_VERSION = '4.6.13';

    public function register(): void
    {
        Action::hook('wp_enqueue_scripts')
            ->register(function () {
                wp_register_style(self::FLATPICKR, $this->url('vendor/flatpickr/flatpickr.min.css'), [], self::FLATPICKR_VERSION);
                wp_register_script(self::FLATPICKR, $this->url('vendor/flatpickr/flatpickr.min.js'), [], self::FLATPICKR_VERSION, true);

                $dependencies = [self::FLATPICKR];

                if (self::datepickerLocale() !== 'default') {
                    $handle = self::FLATPICKR.'-'.self::datepickerLocale();
                    wp_register_script($handle, $this->url('vendor/flatpickr/l10n/'.self::datepickerLocale().'.js'), [self::FLATPICKR], self::FLATPICKR_VERSION, true);
                    $dependencies[] = $handle;
                }

                // Livewire prints its scripts in wp_footer before the footer scripts, but only starts Alpine on DOMContentLoaded
                wp_register_script(self::DATEPICKER, $this->url('js/datepicker.js'), $dependencies, (string) filemtime(self::path('js/datepicker.js')), true);
                wp_register_script(self::FORM_ERRORS, $this->url('js/form-errors.js'), [], (string) filemtime(self::path('js/form-errors.js')), true);
            });
    }

    public static function enqueueDatepicker(): void
    {
        wp_enqueue_style(self::FLATPICKR);
        wp_enqueue_script(self::DATEPICKER);
    }

    public static function enqueueFormErrors(): void
    {
        wp_enqueue_script(self::FORM_ERRORS);
    }

    /**
     * Flatpickr locale of the site language, e.g. "nl" for nl_BE. Flatpickr's default locale is English.
     */
    public static function datepickerLocale(): string
    {
        $locale = strtolower(strtok(determine_locale(), '_'));

        return file_exists(self::path("vendor/flatpickr/l10n/{$locale}.js")) ? $locale : 'default';
    }

    private static function path(string $asset): string
    {
        return dirname(__DIR__).'/resources/assets/'.$asset;
    }

    private function url(string $asset): string
    {
        return plugins_url('resources/assets/'.$asset, dirname(__DIR__).'/otomaties-carman-client.php');
    }
}
