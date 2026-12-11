<?php

namespace Otomaties\CarmanClient\Booking;

use Illuminate\Support\Arr;

/**
 * The vehicle, locations and rental period a visitor entered, passed between pages in the "booking" query parameter
 */
class BookingQuery
{
    public const NAME = 'booking';

    public const FIELDS = [
        'vehicle',
        'pickupLocation',
        'differentReturnLocation',
        'returnLocation',
        'pickupDate',
        'pickupHour',
        'pickupMinute',
        'returnDate',
        'returnHour',
        'returnMinute',
    ];

    /**
     * The booking in the url of the current page. Only available when mounting a component, as Livewire
     * updates are sent to their own endpoint.
     */
    public static function get(): array
    {
        return self::sanitize((array) request()->query(self::NAME, []));
    }

    /**
     * Add the booking to a url, e.g. to prefill the reservation form on the page of a vehicle
     */
    public static function url(string $url, array $booking): string
    {
        $booking = self::filter($booking);

        return $booking ? add_query_arg(urlencode_deep([self::NAME => $booking]), $url) : $url;
    }

    /**
     * The fields with a value, to keep the url short
     */
    public static function filter(array $booking): array
    {
        return array_filter(self::sanitize($booking), fn (string $value) => $value !== '');
    }

    /**
     * Only keep known fields with scalar values, as the input comes from the visitor
     */
    public static function sanitize(array $booking): array
    {
        return array_map(
            fn ($value) => is_scalar($value) ? (string) $value : '',
            Arr::only($booking, self::FIELDS),
        );
    }
}
