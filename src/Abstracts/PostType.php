<?php

namespace Otomaties\CarmanClient\Abstracts;

use Otomaties\CarmanClient\Contracts\PostType as PostTypeContract;
use Otomaties\CarmanClient\OptionsPage;
use Otomaties\WpFluentHooks\Action;
use Otomaties\WpFluentHooks\Filter;
use WP_Admin_Bar;
use WP_Post;

/**
 * Read-only post type that holds data synced from Carman
 */
abstract class PostType implements PostTypeContract
{
    public const POST_TYPE = '';

    /**
     * Resource slug in the Carman app, e.g. "car-categories"
     */
    public const CARMAN_RESOURCE = '';

    abstract protected function singularName(): string;

    abstract protected function pluralName(): string;

    public function register(): void
    {
        register_extended_post_type(static::POST_TYPE, $this->args(), $this->names());

        if (! $this->editable()) {
            $this->lock();
        }

        $this->addAdminBarLink();
    }

    /**
     * Link to the record in Carman from its page on the website, like the Carman column in the admin
     */
    protected function addAdminBarLink(): void
    {
        Action::hook('admin_bar_menu')
            ->when(fn () => ! is_admin() && is_singular(static::POST_TYPE) && current_user_can('edit_posts'))
            ->register(fn (WP_Admin_Bar $wpAdminBar) => $wpAdminBar->add_node([
                'id' => 'carman-edit',
                'title' => __('Edit in Carman', 'otomaties-carman-client'),
                'href' => $this->carmanUrl((int) get_post_meta(get_queried_object_id(), 'carman_id', true)),
                'meta' => [
                    'target' => '_blank',
                    'rel' => 'noopener',
                ],
            ]), priority: 80);
    }

    /**
     * Synced posts are overwritten on every sync, so by default they can only be listed in the admin
     */
    protected function editable(): bool
    {
        return false;
    }

    /**
     * Deny editing, trashing and deleting posts. The sync bypasses capability checks, so it isn't affected
     */
    protected function lock(): void
    {
        Filter::hook('map_meta_cap')
            ->when(fn (array $caps, string $cap, int $userId, array $args) => in_array($cap, ['edit_post', 'delete_post', 'publish_post'], true)
                && isset($args[0])
                && get_post_type($args[0]) === static::POST_TYPE)
            ->register(fn () => ['do_not_allow'], args: 4);

        Filter::hook('bulk_actions-edit-'.static::POST_TYPE)
            ->register(fn () => []);
    }

    protected function args(): array
    {
        return [
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => OptionsPage::SLUG,
            'show_in_rest' => false,
            'supports' => ['title', 'thumbnail'],
            'capabilities' => ['create_posts' => 'do_not_allow'],
            'map_meta_cap' => true,
            'admin_cols' => [
                'id' => [
                    'title' => __('ID', 'otomaties-carman-client'),
                    'post_field' => 'ID',
                ],
                'title' => __('Title', 'otomaties-carman-client'),
                'carman' => [
                    'title' => __('Carman', 'otomaties-carman-client'),
                    'function' => fn (WP_Post $post) => printf(
                        '<a href="%s" target="_blank" rel="noopener">%s</a>',
                        esc_url($this->carmanUrl((int) get_post_meta($post->ID, 'carman_id', true))),
                        esc_html__('Edit in Carman', 'otomaties-carman-client'),
                    ),
                ],
            ],
        ];
    }

    /**
     * Edit page of the record in the Carman app
     */
    protected function carmanUrl(int $carmanId): string
    {
        return implode('/', [
            rtrim(config('carman-client.app_url'), '/'),
            config('carman-client.company'),
            $this->carmanPath($carmanId),
        ]);
    }

    protected function carmanPath(int $carmanId): string
    {
        return static::CARMAN_RESOURCE.'/'.$carmanId.'/edit';
    }

    /**
     * @return array{singular: string, plural: string, slug: string}
     */
    protected function names(): array
    {
        return [
            'singular' => $this->singularName(),
            'plural' => $this->pluralName(),
            'slug' => sanitize_title($this->pluralName()),
        ];
    }
}
