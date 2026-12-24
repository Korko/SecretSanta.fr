<?php

declare(strict_types=1);

// Where the pages of the site come from, as in config/app.php: APP_URL, and the domain of each language
$hosts = array_filter(array_map(strval(...), [parse_url((string) env('APP_URL'), PHP_URL_HOST), env('APP_DOMAIN_FR'), env('APP_DOMAIN_EN')]));

return [

    // As in the package (which completes the file with its servers), but for allowed_origins and accept_client_events_from
    'apps' => [

        'provider' => 'config',

        'apps' => [
            [
                'key' => env('REVERB_APP_KEY'),
                'secret' => env('REVERB_APP_SECRET'),
                'app_id' => env('REVERB_APP_ID'),
                'options' => [
                    'host' => env('REVERB_HOST'),
                    'port' => env('REVERB_PORT', 443),
                    'scheme' => env('REVERB_SCHEME', 'https'),
                    'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
                ],
                // The site only, subdomains included: the page of another site can't open a websocket
                'allowed_origins' => [...$hosts, ...array_map(fn (string $host): string => '*.'.$host, $hosts)],
                'ping_interval' => env('REVERB_APP_PING_INTERVAL', 60),
                'activity_timeout' => env('REVERB_APP_ACTIVITY_TIMEOUT', 30),
                'max_connections' => env('REVERB_APP_MAX_CONNECTIONS'),
                'max_message_size' => env('REVERB_APP_MAX_MESSAGE_SIZE', 10_000),
                'max_channels_per_connection' => env('REVERB_APP_MAX_CHANNELS_PER_CONNECTION', 1000),
                // The pages only listen
                'accept_client_events_from' => 'none',
                'rate_limiting' => [
                    'enabled' => env('REVERB_APP_RATE_LIMITING_ENABLED', false),
                    'max_attempts' => env('REVERB_APP_RATE_LIMIT_MAX_ATTEMPTS', 60),
                    'decay_seconds' => env('REVERB_APP_RATE_LIMIT_DECAY_SECONDS', 60),
                    'terminate_on_limit' => env('REVERB_APP_RATE_LIMIT_TERMINATE', false),
                ],
            ],
        ],

    ],

];
