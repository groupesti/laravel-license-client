<?php

declare(strict_types=1);

namespace LicenseClient\Tests;

use LicenseClient\Providers\LicenseClientServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected string $secretKey = '';

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [LicenseClientServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function defineEnvironment($app): void
    {
        $keyPair          = sodium_crypto_sign_keypair();
        $this->secretKey  = sodium_crypto_sign_secretkey($keyPair);
        $public           = sodium_crypto_sign_publickey($keyPair);

        $app['config']->set('license-client.public_key', base64_encode($public));
        $app['config']->set('license-client.algorithm', 'EdDSA');
        $app['config']->set('license-client.issuer', 'https://licensing.test');
        $app['config']->set('license-client.server_url', 'https://licensing.test');
    }

    /**
     * Forge a signed token for the tests.
     *
     * @param array<string, mixed> $payload
     */
    protected function makeToken(array $payload): string
    {
        $encode = static fn (array $data): string => rtrim(strtr(
            base64_encode(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
            '+/',
            '-_',
        ), '=');

        $header  = ['typ' => 'JWT', 'alg' => 'EdDSA', 'kid' => 'default'];
        $signing = $encode($header).'.'.$encode($payload);
        $sig     = sodium_crypto_sign_detached($signing, $this->secretKey);

        return $signing.'.'.rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');
    }

    /**
     * @param array<string, mixed> $license
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    protected function payload(array $license = [], array $overrides = []): array
    {
        return array_replace([
            'iss'       => 'https://licensing.test',
            'jti'       => 'test-jti',
            'iat'       => time(),
            'nbf'       => time() - 10,
            'exp'       => time() + 3600,
            'license'   => array_replace([
                'online_verification' => false,
                'features'            => ['reporting', 'exports'],
                'limits'              => ['seats' => 5],
            ], $license),
            'heartbeat' => ['interval' => 3600, 'grace' => 600],
        ], $overrides);
    }

    protected function setUp(): void
    {
        if (! extension_loaded('sodium')) {
            $this->markTestSkipped('The sodium extension is required.');
        }

        parent::setUp();
    }
}
