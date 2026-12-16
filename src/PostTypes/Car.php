<?php

namespace Otomaties\CarmanClient\PostTypes;

use Otomaties\CarmanClient\Abstracts\PostType;
use Otomaties\CarmanClient\Facades\Rental;
use Otomaties\WpFluentHooks\Action;
use Otomaties\WpFluentHooks\Filter;
use WP_Post;

class Car extends PostType
{
    public const POST_TYPE = 'carman_car';

    public const CARMAN_RESOURCE = 'cars';

    public const SHORTLEASE_ENDPOINT = 'shortlease';

    public function register(): void
    {
        parent::register();

        $this->registerShortleaseEndpoint();
    }

    /**
     * The shortlease page of a vehicle, e.g. /wagenpark/peugeot-boxer/shortlease/, with the shortlease prices instead
     * of the rental prices. Flush the rewrite rules after changing this endpoint.
     */
    protected function registerShortleaseEndpoint(): void
    {
        add_rewrite_rule(
            sprintf('^%s/([^/]+)/%s/?$', config('carman-client.car_slug'), self::SHORTLEASE_ENDPOINT),
            sprintf('index.php?%s=$matches[1]&%s=1', self::POST_TYPE, self::SHORTLEASE_ENDPOINT),
            'top',
        );

        Filter::hook('query_vars')
            ->register(fn (array $vars) => [...$vars, self::SHORTLEASE_ENDPOINT]);

        // Vehicles that aren't available for shortlease don't have a shortlease page
        Action::hook('template_redirect')
            ->when(fn () => self::isShortlease()
                && ! (Rental::vehicle(get_post_field('post_name', get_queried_object_id()))['is_available_for_short_lease'] ?? false))
            ->register(function () {
                global $wp_query;

                $wp_query->set_404();
                status_header(404);
                nocache_headers();
            });

        foreach (['get_canonical_url', 'wpseo_canonical', 'wpseo_opengraph_url'] as $hook) {
            Filter::hook($hook)
                ->when(fn () => self::isShortlease())
                ->register(fn () => self::shortleaseUrl(get_queried_object()));
        }
    }

    public static function isShortlease(): bool
    {
        return is_singular(self::POST_TYPE) && get_query_var(self::SHORTLEASE_ENDPOINT);
    }

    public static function shortleaseUrl(int|WP_Post $post): string
    {
        return user_trailingslashit(trailingslashit(get_permalink($post)).self::SHORTLEASE_ENDPOINT);
    }

    protected function singularName(): string
    {
        return __('Vehicle', 'otomaties-carman-client');
    }

    protected function pluralName(): string
    {
        return __('Vehicles', 'otomaties-carman-client');
    }

    /**
     * Vehicles get a detail page, e.g. /wagenpark/peugeot-boxer/
     */
    protected function args(): array
    {
        return [
            ...parent::args(),
            'public' => true,
            'publicly_queryable' => true,
            'exclude_from_search' => false,
            'has_archive' => false,
            'show_in_nav_menus' => true,
            'show_in_menu' => false,
            'rewrite' => [
                'slug' => config('carman-client.car_slug'),
                'with_front' => false,
            ],
            'labels' => [
                'all_items' => $this->pluralName()
            ]
        ];
    }
}
