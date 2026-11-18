<?php

namespace Otomaties\CarmanClient;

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
