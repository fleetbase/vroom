<?php

/**
 * -------------------------------------------
 * Fleetbase Core API Configuration
 * -------------------------------------------
 */
return [
    'api' => [
        'version' => '0.0.1',
        'routing' => [
            'prefix' => 'vroom',
            'internal_prefix' => 'int'
        ],
    ],
    'api_key' => env('VROOM_API_KEY'),
    // Fleetbase Hosted Routing by default. It uses the install's hosted routing key (the one in the
    // Valhalla settings) unless a VROOM key is set. The free Community plan includes a few optimizations
    // a month; upgrade on Fleetbase Cloud at /~/routing.
    'base_uri' => env('VROOM_BASE_URI', env('VROOM_HOST', 'https://vroom.routing.fleetbase.io')),
    // `saas` posts to {host}/solve and {host}/plan, `binary` posts to the host itself.
    // Unset: `binary` for Fleetbase Hosted Routing, `saas` for any other host.
    'endpoint_mode' => env('VROOM_ENDPOINT_MODE'),
    // Let organization overrides point at private network hosts (self-hosted installs only).
    'allow_private_hosts' => env('VROOM_ALLOW_PRIVATE_HOSTS', false),

    'hosted' => [
        'domain' => env('VROOM_HOSTED_DOMAIN', 'routing.fleetbase.io'),
    ],
];
