<?php

namespace Fleetbase\Vroom\Http\Controllers;

use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Fleetbase\Vroom\Exceptions\VroomApiException;
use Fleetbase\Vroom\Support\HostedRouting;
use Fleetbase\Vroom\Support\HostPolicy;
use Fleetbase\Vroom\Support\Utils;
use Fleetbase\Vroom\Support\Vroom;
use Fleetbase\Vroom\Traits\AuthorizesMethods;
use Illuminate\Http\Request;

class VroomController extends Controller
{
    use AuthorizesMethods;

    /**
     * The Vroom API wrapper instance.
     */
    protected Vroom $vroom;

    /**
     * Inject the Vroom support class.
     */
    public function __construct(Vroom $vroom)
    {
        $this->vroom = $vroom;

        // The system settings set the VROOM server every organization falls back to,
        // so only system administrators may read or change them. Organization overrides
        // sit on the Fleet-Ops routing settings page and use its permission.
        $this->authorizeMethods([
            'getSettings'       => ['fleet-ops view routing-settings', 'fleet-ops update routing-settings'],
            'saveSettings'      => 'fleet-ops update routing-settings',
            'getAdminSettings'  => 'admin',
            'saveAdminSettings' => 'admin',
        ]);
    }

    /**
     * Solve a vehicle routing problem.
     *
     * Endpoint: POST /vroom/int/v1/solve
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function solve(Request $request)
    {
        $payload = $request->all();

        $this->vroom
            ->setApiKey(Utils::resolveApiKey())
            ->setBaseUri(Utils::resolveBaseUri())
            ->setEndpointMode(Utils::resolveEndpointMode());

        try {
            $result = $this->vroom->solve($payload);

            return response()->json($result);
        } catch (VroomApiException $e) {
            $error = $e->getErrorData();

            return response()->error($error['error'] ?? $e->getMessage(), $e->getStatusCode() ?? 400);
        } catch (\Exception $e) {
            return response()->error(config('app.debug') ? $e->getMessage() : 'VROOM API request failed.');
        }
    }

    /**
     * Plan pre-ordered routes and get ETAs.
     *
     * Endpoint: POST /vroom/int/v1/plan
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function plan(Request $request)
    {
        $payload = $request->all();

        $this->vroom
            ->setApiKey(Utils::resolveApiKey())
            ->setBaseUri(Utils::resolveBaseUri())
            ->setEndpointMode(Utils::resolveEndpointMode());

        try {
            $result = $this->vroom->plan($payload);

            return response()->json($result);
        } catch (VroomApiException $e) {
            $error = $e->getErrorData();

            return response()->error($error['error'] ?? $e->getMessage(), $e->getStatusCode() ?? 400);
        } catch (\Exception $e) {
            return response()->error(config('app.debug') ? $e->getMessage() : 'VROOM API request failed.');
        }
    }

    /**
     * Get the organization's VROOM override. The API key is reported as `has_api_key`, never returned.
     *
     * Endpoint: GET /vroom/int/v1/settings
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSettings()
    {
        $vroomSettings = Utils::getOrganizationSettings([
            'api_key'       => null,
            'api_host'      => null,
            'endpoint_mode' => null,
        ]);

        return response()->json(Utils::withoutApiKey($vroomSettings));
    }

    /**
     * Get the system VROOM settings. The API key is reported as `has_api_key`, never returned.
     *
     * Endpoint: GET /vroom/int/v1/admin-settings
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAdminSettings()
    {
        $vroomSettings = Utils::withoutApiKey(Utils::getSystemSettings([
            'api_key'       => null,
            'api_host'      => config('vroom.base_uri', env('VROOM_HOST', 'https://vroom.routing.fleetbase.io')),
            'endpoint_mode' => config('vroom.endpoint_mode', env('VROOM_ENDPOINT_MODE')),
        ]));

        // Fleetbase Hosted Routing: the install's hosted routing key is used when no VROOM key is set
        $vroomSettings['hosted']              = HostedRouting::isHostedHost(data_get($vroomSettings, 'api_host'));
        $vroomSettings['has_install_api_key'] = $vroomSettings['hosted'] && HostedRouting::installApiKey() !== null;
        if (!in_array(data_get($vroomSettings, 'endpoint_mode'), ['saas', 'binary'], true)) {
            $vroomSettings['endpoint_mode'] = $vroomSettings['hosted'] ? 'binary' : 'saas';
        }

        $environmentApiKey                        = config('vroom.api_key', env('VROOM_API_KEY'));
        $vroomSettings['has_environment_api_key'] = is_string($environmentApiKey) && trim($environmentApiKey) !== '';

        return response()->json($vroomSettings);
    }

    /**
     * Save the organization's VROOM override. An empty `api_key` keeps the stored key; `clear_api_key` removes it.
     * The host must pass the host policy (public http(s) addresses only), or the request fails with 422.
     *
     * Endpoint: POST /vroom/int/v1/settings
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveSettings(Request $request)
    {
        $apiHost = $request->input('api_host');
        if (is_string($apiHost) && trim($apiHost) !== '' && ($violation = HostPolicy::violation($apiHost))) {
            return response()->json(['errors' => [$violation]], 422);
        }

        $stored   = Utils::getOrganizationSettings();
        $settings = [
            'api_key'       => Utils::submittedApiKey($request->all(), data_get($stored, 'api_key')),
            'api_host'      => $request->input('api_host'),
            'endpoint_mode' => $request->input('endpoint_mode'),
        ];
        Setting::configureCompany('vroom', $settings);

        return response()->json([
            'status'  => 'ok',
            'message' => 'VROOM settings succesfully saved.',
        ]);
    }

    /**
     * Save the system VROOM settings. An empty `api_key` keeps the stored key; `clear_api_key` removes it.
     *
     * Endpoint: POST /vroom/int/v1/admin-settings
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveAdminSettings(Request $request)
    {
        $stored   = Utils::getSystemSettings();
        $settings = [
            'api_key'       => Utils::submittedApiKey($request->all(), data_get($stored, 'api_key')),
            'api_host'      => $request->input('api_host', config('vroom.base_uri', env('VROOM_HOST', 'https://vroom.routing.fleetbase.io'))),
            // Unset means "follow the host": binary for Fleetbase Hosted Routing, saas otherwise
            'endpoint_mode' => $request->input('endpoint_mode', config('vroom.endpoint_mode', env('VROOM_ENDPOINT_MODE'))),
        ];
        Setting::configure('vroom', $settings);

        return response()->json([
            'status'  => 'ok',
            'message' => 'VROOM settings succesfully saved.',
        ]);
    }
}
