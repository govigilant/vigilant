<?php

namespace Vigilant\Uptime\Tests\Unit;

use Illuminate\Http\Request;
use Vigilant\Uptime\Http\Middleware\OutpostAuthMiddleware;
use Vigilant\Uptime\Tests\TestCase;

class OutpostAuthMiddlewareTest extends TestCase
{
    public function test_it_allows_request_with_valid_secret(): void
    {
        config(['uptime.outpost_secret' => 'valid-secret']);

        $request = Request::create('/test', 'POST');
        $request->headers->set('Authorization', 'Bearer valid-secret');

        $response = $this->handle($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals(['success' => true], $response->getData(true));
    }

    public function test_it_denies_request_with_invalid_secret(): void
    {
        config(['uptime.outpost_secret' => 'valid-secret']);

        $request = Request::create('/test', 'POST');
        $request->headers->set('Authorization', 'Bearer invalid-secret');

        $this->assertUnauthorized($this->handle($request));
    }

    public function test_it_denies_request_without_secret(): void
    {
        config(['uptime.outpost_secret' => 'valid-secret']);

        $request = Request::create('/test', 'POST');

        $this->assertUnauthorized($this->handle($request));
    }

    public function test_it_denies_request_without_secret_using_package_config(): void
    {
        // Uses config/uptime.php as shipped, so a renamed config key cannot go unnoticed.
        $request = Request::create('/test', 'POST');

        $this->assertUnauthorized($this->handle($request));
    }

    public function test_it_ignores_secret_in_other_header(): void
    {
        config(['uptime.outpost_secret' => 'valid-secret']);

        $request = Request::create('/test', 'POST');
        $request->headers->set('X-Outpost-Token', 'valid-secret');

        $this->assertUnauthorized($this->handle($request));
    }

    public function test_it_denies_request_when_secret_is_not_configured(): void
    {
        foreach ([null, ''] as $secret) {
            config(['uptime.outpost_secret' => $secret]);

            $request = Request::create('/test', 'POST');
            $request->headers->set('Authorization', 'Bearer ');

            $this->assertUnauthorized($this->handle($request));
        }
    }

    protected function handle(Request $request): mixed
    {
        return (new OutpostAuthMiddleware)->handle($request, function () {
            return response()->json(['success' => true]);
        });
    }

    protected function assertUnauthorized(mixed $response): void
    {
        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals(['message' => 'Unauthorized'], $response->getData(true));
    }
}
