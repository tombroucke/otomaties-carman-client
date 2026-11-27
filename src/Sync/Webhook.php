<?php

namespace Otomaties\CarmanClient\Sync;

use Otomaties\CarmanClient\Api\Client;
use Otomaties\WpFluentHooks\Action;
use Throwable;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Receives the Carman webhooks, sent when a car, category, option, insurance or season price changes
 */
class Webhook
{
    public const NAMESPACE = 'carman-client/v1';

    public const ROUTE = '/webhook';

    /**
     * Requests with an older timestamp are rejected, to prevent replays
     */
    private const TOLERANCE = 300;

    public function __construct(private Runner $runner, private Client $client) {}

    public static function url(): string
    {
        return rest_url(self::NAMESPACE.self::ROUTE);
    }

    public function register(): void
    {
        Action::hook('rest_api_init')
            ->register(fn () => register_rest_route(self::NAMESPACE, self::ROUTE, [
                'methods' => 'POST',
                'callback' => [$this, 'handle'],
                'permission_callback' => [$this, 'verify'],
            ]));
    }

    /**
     * Carman signs "{timestamp}.{body}" with HMAC-SHA256, using the secret of the webhook
     */
    public function verify(WP_REST_Request $request): bool
    {
        $secret = (string) get_field('webhook_secret', 'option');
        $timestamp = (string) $request->get_header('X-Carman-Timestamp');
        $signature = (string) $request->get_header('X-Carman-Signature');

        if ($secret === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::TOLERANCE) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->get_body(), $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * The payload only holds the ID of the changed record, and changes affect other records too
     * (e.g. a season price changes the car prices), so everything is synced again
     */
    public function handle(WP_REST_Request $request): WP_REST_Response
    {
        // Quotes are calculated by Carman, so they change right away, without waiting for the sync
        $this->client->flushQuotes();

        // A sync takes a few seconds, Carman waits 10 seconds at most
        Action::hook('shutdown')
            ->register(function () {
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }

                ignore_user_abort(true);
                set_time_limit(0);

                try {
                    $this->runner->run();
                } catch (Throwable $e) {
                    report($e);
                }
            });

        return new WP_REST_Response(['event' => $request->get_header('X-Carman-Event')], 202);
    }
}
