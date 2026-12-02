<?php

namespace Fleetbase\Vroom\Support;

use Fleetbase\Models\Setting;

/**
 * Fleetbase Hosted Routing: route optimization at vroom.routing.fleetbase.io
 * (also routing.fleetbase.io/vroom), behind the same gateway and keys as the
 * hosted Valhalla service. A key's plan sets how many jobs a request may have
 * and how many optimizations it gets each month.
 */
class HostedRouting
{
    /**
     * Whether a host is the Fleetbase-hosted service (routing.fleetbase.io or one of its subdomains).
     */
    public static function isHostedHost(?string $host): bool
    {
        $hostname = strtolower((string) parse_url((string) $host, PHP_URL_HOST));
        $domain   = strtolower((string) config('vroom.hosted.domain', 'routing.fleetbase.io'));

        return $hostname !== '' && $domain !== '' && ($hostname === $domain || str_ends_with($hostname, '.' . $domain));
    }

    /**
     * The install's hosted routing key: the one core-api's `routing:register` saved in the system
     * `valhalla` setting, or VALHALLA_API_KEY. Only ever sent to the hosted service.
     */
    public static function installApiKey(): ?string
    {
        $valhalla = Setting::lookup('valhalla', []);
        $key      = is_array($valhalla) ? data_get($valhalla, 'api_key') : null;
        if (!Utils::hasConfiguredValue($key)) {
            $key = config('valhalla.api_key', env('VALHALLA_API_KEY'));
        }

        return Utils::hasConfiguredValue($key) ? trim((string) $key) : null;
    }
}
