<?php

declare(strict_types=1);

namespace LicenseClient;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\Factory as HttpFactory;
use LicenseClient\Exceptions\InvalidLicenseToken;
use LicenseClient\Support\DeviceId;
use Throwable;

/**
 * Client for a licensed application: verifies the license token offline and,
 * when the token requires it, performs an automatic real-time heartbeat.
 */
final class LicenseClient
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly CacheRepository $cache,
        private readonly HttpFactory $http,
        private readonly TokenVerifier $verifier,
    ) {
    }

    /**
     * Verify the license and (if required) ensure a fresh online check.
     */
    public function check(?string $token = null, ?string $deviceId = null): LicenseCheck
    {
        $token = $token ?? ($this->config['token'] ?? null);

        if (! is_string($token) || $token === '') {
            return new LicenseCheck(false, 'no_token', 'none');
        }

        try {
            $payload = $this->verifier->verify($token);
        } catch (InvalidLicenseToken $exception) {
            return new LicenseCheck(false, $exception->getMessage(), 'offline');
        } catch (Throwable) {
            return new LicenseCheck(false, 'verification_error', 'offline');
        }

        $license  = (array) ($payload['license'] ?? []);
        $online   = (bool) ($license['online_verification'] ?? false);
        $features = (array) ($license['features'] ?? []);
        $limits   = (array) ($license['limits'] ?? []);
        $expires  = isset($payload['exp']) ? date(DATE_ATOM, (int) $payload['exp']) : null;

        if (! $online) {
            return new LicenseCheck(true, 'offline_ok', 'offline', false, $license, $features, $limits, $expires);
        }

        return $this->ensureOnline($token, $deviceId, $payload, $license, $features, $limits, $expires);
    }

    /**
     * Call the licensing server's validation endpoint.
     *
     * @return array<string, mixed>
     */
    public function heartbeat(string $token, string $deviceId): array
    {
        $base = rtrim((string) ($this->config['server_url'] ?? ''), '/');

        if ($base === '') {
            throw new InvalidLicenseToken('No server_url configured for online verification.');
        }

        $url = $base.'/'.ltrim((string) ($this->config['validate_path'] ?? 'api/v1/license/validate'), '/');

        $response = $this->http
            ->timeout((int) ($this->config['timeout'] ?? 5))
            ->acceptJson()
            ->post($url, ['token' => $token, 'device_id' => $deviceId]);

        return (array) $response->json();
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $license
     * @param array<int, string>   $features
     * @param array<string, mixed> $limits
     */
    private function ensureOnline(string $token, ?string $deviceId, array $payload, array $license, array $features, array $limits, ?string $expires): LicenseCheck
    {
        $heartbeat = (array) ($payload['heartbeat'] ?? []);
        $interval  = (int) ($heartbeat['interval'] ?? 86400);
        $grace     = (int) ($heartbeat['grace'] ?? 3600);

        $last = $this->cache->get($this->cacheKey());
        $age  = is_int($last) ? time() - $last : null;

        // A recent successful check-in is enough; no call needed.
        if ($age !== null && $age <= $interval) {
            return new LicenseCheck(true, 'cache_fresh', 'cache', true, $license, $features, $limits, $expires);
        }

        $deviceId = DeviceId::resolve($deviceId ?? ($this->config['device_id'] ?? null));

        try {
            $result = $this->heartbeat($token, $deviceId);
        } catch (Throwable) {
            // Server unreachable: honour the grace window when failing open.
            if (($this->config['fail_open'] ?? true) && $age !== null && $age <= $interval + $grace) {
                return new LicenseCheck(true, 'grace', 'cache', true, $license, $features, $limits, $expires);
            }

            return new LicenseCheck(false, 'server_unreachable', 'offline', true, $license, $features, $limits, $expires);
        }

        if ($result['valid'] ?? false) {
            $this->cache->put($this->cacheKey(), time(), $interval + $grace);

            return new LicenseCheck(true, 'online_ok', 'online', true, $license, $features, $limits, $expires);
        }

        return new LicenseCheck(false, (string) ($result['result'] ?? 'invalid'), 'online', true, $license, $features, $limits, $expires);
    }

    private function cacheKey(): string
    {
        return (string) ($this->config['cache']['key'] ?? 'license-client.heartbeat');
    }
}
