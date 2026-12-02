<?php

namespace Fleetbase\Vroom\Tests;

use Fleetbase\Models\Setting;
use Fleetbase\Vroom\Support\HostedRouting;
use Fleetbase\Vroom\Support\HostPolicy;
use Fleetbase\Vroom\Support\Utils;
use Fleetbase\Vroom\Support\Vroom;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HostedRoutingTest extends TestCase
{
    protected Factory $http;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::query()->delete();
        app('session')->put('company', 'company-1');
        config([
            'vroom.api_key'       => null,
            'vroom.base_uri'      => 'https://vroom.routing.fleetbase.io',
            'vroom.endpoint_mode' => null,
            'valhalla.api_key'    => null,
        ]);
        HostPolicy::resolveHostsUsing(fn (string $host) => ['93.184.216.34']);

        $this->http = new Factory();
        app()->instance(Factory::class, $this->http);
        Http::clearResolvedInstance(Factory::class);
        $this->http->fake(['*' => Http::response(['code' => 0, 'routes' => []])]);
    }

    protected function tearDown(): void
    {
        HostPolicy::resolveHostsUsing(null);
        app('session')->flush();

        parent::tearDown();
    }

    public static function hosts(): array
    {
        return [
            'apex'             => ['https://routing.fleetbase.io/vroom', true],
            'subdomain'        => ['https://vroom.routing.fleetbase.io', true],
            'upper case'       => ['https://VROOM.Routing.Fleetbase.IO/', true],
            'lookalike suffix' => ['https://routing.fleetbase.io.example.com', false],
            'lookalike prefix' => ['https://evilrouting.fleetbase.io', false],
            'other service'    => ['https://api.verso-optim.com/vrp/v1', false],
            'no scheme'        => ['vroom.routing.fleetbase.io', false],
            'empty'            => ['', false],
            'null'             => [null, false],
        ];
    }

    #[DataProvider('hosts')]
    public function testRecognisesOnlyTheHostedService(?string $host, bool $hosted): void
    {
        $this->assertSame($hosted, HostedRouting::isHostedHost($host));
    }

    public function testDefaultsToHostedRoutingInBinaryMode(): void
    {
        $this->assertSame('https://vroom.routing.fleetbase.io', Utils::resolveBaseUri());
        $this->assertSame('binary', Utils::resolveEndpointMode());
    }

    public function testAnotherHostWithoutAModeUsesSaas(): void
    {
        Setting::configure('vroom', ['api_host' => 'https://api.verso-optim.com/vrp/v1']);

        $this->assertSame('saas', Utils::resolveEndpointMode());
    }

    public function testAConfiguredModeIsKept(): void
    {
        Setting::configure('vroom', ['endpoint_mode' => 'saas']);

        $this->assertSame('saas', Utils::resolveEndpointMode());
    }

    public function testUsesTheInstallKeyFromTheValhallaSettingsForTheHostedService(): void
    {
        Setting::configure('valhalla', ['api_host' => 'https://valhalla.routing.fleetbase.io', 'api_key' => ' fbrl_install ']);

        $this->assertSame('fbrl_install', Utils::resolveApiKey());
    }

    public function testFallsBackToTheValhallaEnvironmentKey(): void
    {
        config(['valhalla.api_key' => 'fbr_env']);

        $this->assertSame('fbr_env', Utils::resolveApiKey());
    }

    public function testAVroomKeyWinsOverTheInstallKey(): void
    {
        Setting::configure('valhalla', ['api_key' => 'fbrl_install']);
        Setting::configure('vroom', ['api_key' => 'vroom-key']);

        $this->assertSame('vroom-key', Utils::resolveApiKey());
    }

    public function testNeverSendsTheInstallKeyToAnotherHost(): void
    {
        Setting::configure('valhalla', ['api_key' => 'fbrl_install']);
        Setting::configure('vroom', ['api_host' => 'https://api.verso-optim.com/vrp/v1']);

        $this->assertNull(Utils::resolveApiKey());
    }

    public function testNoKeyAnywhereResolvesToNull(): void
    {
        $this->assertNull(HostedRouting::installApiKey());
        $this->assertNull(Utils::resolveApiKey());
    }

    public function testHostedSolvesSendTheKeyAsAHeaderToTheHostItself(): void
    {
        (new Vroom())->setApiKey('fbrl_install')->solve(['jobs' => []]);

        $this->http->assertSent(fn (ClientRequest $request) => $request->url() === 'https://vroom.routing.fleetbase.io'
            && $request->header('X-Api-Key') === ['fbrl_install']
            && !str_contains($request->url(), 'api_key'));
    }

    public function testOtherServicesGetTheKeyAsAQueryParameter(): void
    {
        (new Vroom())->setBaseUri('https://api.verso-optim.com/vrp/v1')->setEndpointMode('saas')->setApiKey('verso-key')->solve(['jobs' => []]);

        $this->http->assertSent(fn (ClientRequest $request) => $request->url() === 'https://api.verso-optim.com/vrp/v1/solve?api_key=verso-key'
            && $request->header('X-Api-Key') === []);
    }

    public function testAnotherDefaultHostStartsInSaasMode(): void
    {
        config(['vroom.base_uri' => 'https://vroom.example.com']);

        (new Vroom())->plan(['jobs' => []]);

        $this->http->assertSent(fn (ClientRequest $request) => $request->url() === 'https://vroom.example.com/plan');
    }
}
