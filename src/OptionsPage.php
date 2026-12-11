<?php

namespace Otomaties\CarmanClient;

use Otomaties\CarmanClient\PostTypes\CarOption;
use Otomaties\CarmanClient\Sync\Webhook;
use Otomaties\WpFluentHooks\Action;

/**
 * Top-level "Carman" menu, which also holds the Carman post types
 */
class OptionsPage
{
    public const SLUG = 'carman-client-settings';

    public function register(): void
    {
        acf_add_options_page([
            'page_title' => __('Carman settings', 'otomaties-carman-client'),
            'menu_title' => __('Carman', 'otomaties-carman-client'),
            'menu_slug' => self::SLUG,
            'capability' => 'manage_options',
            'icon_url' => 'dashicons-car',
            'redirect' => false,
        ]);

        // The post types are added to the menu first, so WordPress would link "Carman" to the first post type
        // and leave the settings page without a submenu item
        Action::hook('admin_menu')
            ->register(fn () => add_submenu_page(
                self::SLUG,
                __('Carman settings', 'otomaties-carman-client'),
                __('Settings', 'otomaties-carman-client'),
                'manage_options',
                self::SLUG,
            ), priority: 100);

        acf_add_local_field_group([
            'key' => 'group_carman_client_settings',
            'title' => __('Carman settings', 'otomaties-carman-client'),
            'fields' => [
                [
                    'key' => 'field_carman_client_booking_page',
                    'label' => __('Booking page', 'otomaties-carman-client'),
                    'name' => 'booking_page',
                    'type' => 'post_object',
                    'post_type' => ['page'],
                    'return_format' => 'object',
                    'allow_null' => 1,
                ],
                [
                    'key' => 'field_carman_client_contact_page',
                    'label' => __('Contact page', 'otomaties-carman-client'),
                    'name' => 'contact_page',
                    'type' => 'post_object',
                    'post_type' => ['page'],
                    'return_format' => 'object',
                    'allow_null' => 1,
                    'instructions' => __('Linked from the reservation form when the rental period is longer than the vehicle has prices for.', 'otomaties-carman-client'),
                ],
                [
                    'key' => 'field_carman_client_long_term_rental_page',
                    'label' => __('Long term rental page', 'otomaties-carman-client'),
                    'name' => 'long_term_rental_page',
                    'type' => 'post_object',
                    'post_type' => ['page'],
                    'return_format' => 'object',
                    'allow_null' => 1,
                    'instructions' => __('Linked from the reservation form when the rental period is longer than the vehicle has prices for.', 'otomaties-carman-client'),
                ],
                [
                    'key' => 'field_carman_client_shortlease_page',
                    'label' => __('Shortlease page', 'otomaties-carman-client'),
                    'name' => 'shortlease_page',
                    'type' => 'post_object',
                    'post_type' => ['page'],
                    'return_format' => 'object',
                    'allow_null' => 1,
                    'instructions' => __('Linked at the bottom of the booking form.', 'otomaties-carman-client'),
                ],
                [
                    'key' => 'field_carman_client_webhook_url',
                    'label' => __('Webhook URL', 'otomaties-carman-client'),
                    'name' => '',
                    'type' => 'message',
                    'message' => sprintf(
                        '<code>%s</code><br>%s',
                        esc_html(Webhook::url()),
                        esc_html__('Add this URL as a webhook in Carman, under the company profile, to update this website as soon as something changes in Carman.', 'otomaties-carman-client'),
                    ),
                ],
                [
                    'key' => 'field_carman_client_webhook_secret',
                    'label' => __('Webhook signing secret', 'otomaties-carman-client'),
                    'name' => 'webhook_secret',
                    'type' => 'password',
                    'instructions' => __('The signing secret of the webhook in Carman.', 'otomaties-carman-client'),
                ],
                [
                    'key' => 'field_carman_client_filters',
                    'label' => __('Filters', 'otomaties-carman-client'),
                    'name' => 'filters',
                    'type' => 'repeater',
                    'instructions' => __('Filters in the vehicle overview. Vehicles match a filter when they have at least one of the selected options.', 'otomaties-carman-client'),
                    'layout' => 'block',
                    'button_label' => __('Add filter', 'otomaties-carman-client'),
                    'sub_fields' => [
                        [
                            'key' => 'field_carman_client_filters_label',
                            'label' => __('Label', 'otomaties-carman-client'),
                            'name' => 'label',
                            'type' => 'text',
                            'required' => 1,
                            'placeholder' => __('e.g. Fuel', 'otomaties-carman-client'),
                        ],
                        [
                            'key' => 'field_carman_client_filters_options',
                            'label' => __('Options', 'otomaties-carman-client'),
                            'name' => 'options',
                            'type' => 'post_object',
                            'post_type' => [CarOption::POST_TYPE],
                            'multiple' => 1,
                            'ui' => 1,
                            'return_format' => 'id',
                            'required' => 1,
                        ],
                    ],
                ],
            ],
            'location' => [
                [
                    [
                        'param' => 'options_page',
                        'operator' => '==',
                        'value' => self::SLUG,
                    ],
                ],
            ],
        ]);
    }
}
