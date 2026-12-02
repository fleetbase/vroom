<?php

namespace Fleetbase\Vroom\Support;

use Fleetbase\Models\Setting;
use Fleetbase\Support\Utils as FleetbaseUtils;

class Utils extends FleetbaseUtils
{
    public static function getOrganizationSettings(array $defaults = []): array
    {
        return Setting::lookupCompany('vroom', $defaults);
    }

    public static function getSystemSettings(array $defaults = []): array
    {
        return Setting::lookup('vroom', $defaults);
    }

    public static function resolveSetting(string $key, $defaultValue = null)
    {
        $organizationSettings = static::getOrganizationSettings();
        $organizationValue    = data_get($organizationSettings, $key);

        if (static::hasConfiguredValue($organizationValue) && static::organizationOverrideAllowed($organizationSettings)) {
            return $organizationValue;
        }

        $systemSettings = static::getSystemSettings();
        $systemValue    = data_get($systemSettings, $key);

        if (static::hasConfiguredValue($systemValue)) {
            return $systemValue;
        }

        return $defaultValue;
    }

    public static function resolveBaseUri(): string
    {
        return static::resolveSetting('api_host', config('vroom.base_uri', env('VROOM_HOST', 'https://vroom.routing.fleetbase.io')));
    }

    /**
     * The VROOM key, or for Fleetbase Hosted Routing with no VROOM key, the install's hosted routing key.
     */
    public static function resolveApiKey(?string $baseUri = null): ?string
    {
        $apiKey = static::resolveSetting('api_key', config('vroom.api_key', env('VROOM_API_KEY')));
        if (static::hasConfiguredValue($apiKey)) {
            return $apiKey;
        }

        return HostedRouting::isHostedHost($baseUri ?? static::resolveBaseUri()) ? HostedRouting::installApiKey() : null;
    }

    /**
     * The configured endpoint mode, or when none is set: `binary` for Fleetbase Hosted Routing
     * (one endpoint at the host itself), `saas` for any other host.
     */
    public static function resolveEndpointMode(?string $baseUri = null): string
    {
        $mode = static::resolveSetting('endpoint_mode', config('vroom.endpoint_mode', env('VROOM_ENDPOINT_MODE')));
        if (in_array($mode, ['saas', 'binary'], true)) {
            return $mode;
        }

        return HostedRouting::isHostedHost($baseUri ?? static::resolveBaseUri()) ? 'binary' : 'saas';
    }

    /**
     * An organization override whose host fails the host policy is ignored as a whole (host, key and endpoint mode),
     * so values saved before the policy existed fall back to the system server.
     */
    public static function organizationOverrideAllowed(array $organizationSettings): bool
    {
        $host = data_get($organizationSettings, 'api_host');

        return !static::hasConfiguredValue($host) || HostPolicy::allows($host);
    }

    /**
     * Replace the stored API key with a `has_api_key` flag so responses never carry the key.
     */
    public static function withoutApiKey(array $settings): array
    {
        $settings['has_api_key'] = static::hasConfiguredValue(data_get($settings, 'api_key'));
        unset($settings['api_key']);

        return $settings;
    }

    /**
     * The API key to store after a settings save.
     *
     * The console never receives the stored key, so an empty or missing `api_key` keeps the stored one.
     * `clear_api_key` removes it.
     */
    public static function submittedApiKey(array $input, ?string $storedApiKey): ?string
    {
        if (filter_var(data_get($input, 'clear_api_key', false), FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $submitted = data_get($input, 'api_key');
        if (is_string($submitted) && trim($submitted) !== '') {
            return trim($submitted);
        }

        return static::hasConfiguredValue($storedApiKey) ? $storedApiKey : null;
    }

    public static function hasConfiguredValue($value): bool
    {
        if (is_string($value)) {
            return trim($value) !== '';
        }

        return $value !== null;
    }
}
