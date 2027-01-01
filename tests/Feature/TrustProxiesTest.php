<?php

namespace Tests\Feature;

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    public function test_public_client_cannot_choose_its_address(): void
    {
        $request = $this->handle('203.0.113.5', '10.9.9.9');

        $this->assertSame('203.0.113.5', $request->ip());
    }

    public function test_proxy_on_private_network_is_trusted(): void
    {
        // nginx on the Docker host appends the real client to whatever the client sent.
        $request = $this->handle('172.18.0.1', '10.9.9.9, 198.51.100.7');

        $this->assertSame('198.51.100.7', $request->ip());
    }

    public function test_configured_proxies_replace_the_default(): void
    {
        config(['trustedproxy.proxies' => '198.51.100.1']);

        $this->assertSame('203.0.113.9', $this->handle('198.51.100.1', '203.0.113.9')->ip());
        $this->assertSame('172.18.0.1', $this->handle('172.18.0.1', '203.0.113.9')->ip());
    }

    protected function handle(string $remoteAddress, string $forwardedFor): Request
    {
        $request = Request::create('/', 'GET', server: [
            'REMOTE_ADDR' => $remoteAddress,
            'HTTP_X_FORWARDED_FOR' => $forwardedFor,
        ]);

        app(TrustProxies::class)->handle($request, fn () => response(''));

        return $request;
    }
}
