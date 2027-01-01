<?php

namespace Vigilant\Uptime\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Vigilant\Uptime\Enums\OutpostStatus;
use Vigilant\Uptime\Models\Outpost;
use Vigilant\Uptime\Tests\TestCase;

class OutpostApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_register_without_secret_is_rejected(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
            ->postJson('api/v1/outposts/register', $this->registerPayload())
            ->assertUnauthorized();

        $this->assertDatabaseCount(Outpost::class, 0);
    }

    public function test_register_with_wrong_secret_is_rejected(): void
    {
        config(['uptime.outpost_secret' => 'the-real-secret']);

        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
            ->withToken('wrong')
            ->postJson('api/v1/outposts/register', $this->registerPayload())
            ->assertUnauthorized();

        $this->assertDatabaseCount(Outpost::class, 0);
    }

    public function test_register_with_secret_returns_certificate(): void
    {
        config(['uptime.outpost_secret' => 'the-real-secret']);

        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
            ->withToken('the-real-secret')
            ->postJson('api/v1/outposts/register', $this->registerPayload())
            ->assertOk()
            ->assertJsonStructure(['certificate', 'private_key', 'root_certificate']);

        $this->assertDatabaseHas(Outpost::class, [
            'ip' => '172.18.0.5',
            'external_ip' => '203.0.113.10',
            'port' => 4443,
        ]);
    }

    public function test_bundled_outpost_registers_with_default_secret(): void
    {
        // No config override: the value from config/uptime.php is what the bundled outpost in docker-compose.yml sends.
        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
            ->withToken('outpost-secret')
            ->postJson('api/v1/outposts/register', $this->registerPayload())
            ->assertOk();
    }

    public function test_external_outpost_is_rejected_while_secret_is_default(): void
    {
        config([
            'uptime.allow_external_outposts' => true,
            'uptime.outpost_secret' => 'outpost-secret',
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->withToken('outpost-secret')
            ->postJson('api/v1/outposts/register', $this->registerPayload())
            ->assertForbidden();

        $this->assertDatabaseCount(Outpost::class, 0);
    }

    public function test_external_outpost_registers_with_custom_secret(): void
    {
        config([
            'uptime.allow_external_outposts' => true,
            'uptime.outpost_secret' => 'the-real-secret',
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->withToken('the-real-secret')
            ->postJson('api/v1/outposts/register', $this->registerPayload())
            ->assertOk();
    }

    public function test_unregister_without_secret_is_rejected(): void
    {
        $outpost = $this->createOutpost();

        $this->withServerVariables(['REMOTE_ADDR' => $outpost->ip])
            ->postJson('api/v1/outposts/unregister', ['ip' => $outpost->external_ip, 'port' => $outpost->port])
            ->assertUnauthorized();

        $this->assertModelExists($outpost);
    }

    public function test_unregister_with_secret_removes_outpost(): void
    {
        config(['uptime.outpost_secret' => 'the-real-secret']);

        $outpost = $this->createOutpost();

        $this->withServerVariables(['REMOTE_ADDR' => $outpost->ip])
            ->withToken('the-real-secret')
            ->postJson('api/v1/outposts/unregister', ['ip' => $outpost->external_ip, 'port' => $outpost->port])
            ->assertOk();

        $this->assertModelMissing($outpost);
    }

    /** @return array<string, mixed> */
    protected function registerPayload(): array
    {
        return [
            'ip' => '203.0.113.10',
            'port' => 4443,
            'country' => 'NL',
            'latitude' => 52.3,
            'longitude' => 4.9,
        ];
    }

    protected function createOutpost(): Outpost
    {
        return Outpost::query()->create([
            'ip' => '172.18.0.6',
            'external_ip' => '203.0.113.20',
            'port' => 5000,
            'status' => OutpostStatus::Available,
            'country' => 'NL',
            'latitude' => 52.3,
            'longitude' => 4.9,
            'last_available_at' => now(),
        ]);
    }
}
