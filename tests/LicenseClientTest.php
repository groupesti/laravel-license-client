<?php

declare(strict_types=1);

namespace LicenseClient\Tests;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use LicenseClient\LicenseClient;

final class LicenseClientTest extends TestCase
{
    private function client(): LicenseClient
    {
        return app(LicenseClient::class);
    }

    public function test_offline_license_is_valid(): void
    {
        $token = $this->makeToken($this->payload(['online_verification' => false]));

        $check = $this->client()->check($token);

        $this->assertTrue($check->valid);
        $this->assertSame('offline', $check->source);
        $this->assertTrue($check->hasFeature('reporting'));
        $this->assertSame(5, $check->limit('seats'));
    }

    public function test_tampered_token_is_invalid(): void
    {
        $check = $this->client()->check($this->makeToken($this->payload()).'x');

        $this->assertFalse($check->valid);
    }

    public function test_expired_token_is_invalid(): void
    {
        $token = $this->makeToken($this->payload([], ['exp' => time() - 100]));

        $check = $this->client()->check($token);

        $this->assertFalse($check->valid);
    }

    public function test_online_license_uses_heartbeat(): void
    {
        Http::fake([
            '*' => Http::response(['valid' => true, 'result' => 'valid'], 200),
        ]);

        $token = $this->makeToken($this->payload(['online_verification' => true]));

        $check = $this->client()->check($token);

        $this->assertTrue($check->valid);
        $this->assertSame('online', $check->source);
        Http::assertSentCount(1);
    }

    public function test_online_license_refused_by_server_is_invalid(): void
    {
        Http::fake([
            '*' => Http::response(['valid' => false, 'result' => 'revoked'], 422),
        ]);

        $token = $this->makeToken($this->payload(['online_verification' => true]));

        $check = $this->client()->check($token);

        $this->assertFalse($check->valid);
        $this->assertSame('revoked', $check->reason);
    }

    public function test_online_unreachable_without_cache_is_invalid(): void
    {
        Http::fake(function (): void {
            throw new ConnectionException('server down');
        });

        $token = $this->makeToken($this->payload(['online_verification' => true]));

        $check = $this->client()->check($token);

        $this->assertFalse($check->valid);
        $this->assertSame('server_unreachable', $check->reason);
    }

    public function test_missing_token_is_invalid(): void
    {
        $check = $this->client()->check(null);

        $this->assertFalse($check->valid);
        $this->assertSame('no_token', $check->reason);
    }
}
