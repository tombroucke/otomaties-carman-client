<?php

namespace Otomaties\CarmanClient\Sync;

use Otomaties\WpFluentHooks\Action;
use WP_Admin_Bar;
use WP_REST_Response;

/**
 * Shows "Syncing Carman" in the admin bar while a sync runs, like the environment indicator of otomaties-core.
 * It polls the sync status and disappears when the sync is done.
 */
class Indicator
{
    private const ID = 'carman-sync-indicator';

    private const ROUTE = '/sync-status';

    private const CAPABILITY = 'edit_posts';

    /**
     * Milliseconds between two checks of the sync status
     */
    private const INTERVAL = 3000;

    public function __construct(private Runner $runner) {}

    public function register(): void
    {
        Action::hook('rest_api_init')
            ->register(fn () => register_rest_route(Webhook::NAMESPACE, self::ROUTE, [
                'methods' => 'GET',
                'callback' => fn () => new WP_REST_Response(['syncing' => $this->runner->isSyncing()]),
                'permission_callback' => fn () => current_user_can(self::CAPABILITY),
            ]));

        Action::hook('admin_bar_menu')
            ->when(fn () => current_user_can(self::CAPABILITY) && $this->runner->isSyncing())
            ->register(function (WP_Admin_Bar $wpAdminBar) {
                $wpAdminBar->add_node([
                    'id' => self::ID,
                    'parent' => 'top-secondary',
                    'title' => __('Syncing Carman', 'otomaties-carman-client'),
                    'meta' => [
                        'class' => self::ID,
                    ],
                ]);

                // The styles and the polling script belong to the node, so the sync status isn't checked twice
                Action::hook('wp_after_admin_bar_render')
                    ->register(fn () => $this->render());
            });
    }

    private function render(): void
    {
        $id = self::ID;
        $url = esc_url_raw(rest_url(Webhook::NAMESPACE.self::ROUTE));
        $nonce = wp_create_nonce('wp_rest');
        $interval = self::INTERVAL;

        echo <<<HTML
            <style>
                #wpadminbar .{$id} > .ab-item {
                    background-color: #2271b1;
                    color: #fff;
                }
                #wpadminbar .{$id} > .ab-item:before {
                    content: "\\f463";
                    top: 2px;
                    animation: {$id}-spin 1.5s linear infinite;
                }
                @keyframes {$id}-spin {
                    to { transform: rotate(360deg); }
                }
            </style>
            <script>
                (() => {
                    const timer = setInterval(async () => {
                        try {
                            const response = await fetch('{$url}', { headers: { 'X-WP-Nonce': '{$nonce}' } });

                            if (response.ok && ! (await response.json()).syncing) {
                                clearInterval(timer);
                                document.getElementById('wp-admin-bar-{$id}')?.remove();
                            }
                        } catch {}
                    }, {$interval});
                })();
            </script>
            HTML;
    }
}
