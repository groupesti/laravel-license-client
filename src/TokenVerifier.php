<?php

declare(strict_types=1);

namespace LicenseClient;

use JsonException;
use LicenseClient\Exceptions\InvalidLicenseToken;
use SodiumException;

/**
 * Verifies a signed license token offline using the server's public key.
 */
final class TokenVerifier
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
    ) {
    }

    /**
     * @return array<string, mixed> The verified payload.
     *
     * @throws InvalidLicenseToken
     * @throws SodiumException
     */
    public function verify(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new InvalidLicenseToken('Malformed token.');
        }

        try {
            $header  = json_decode($this->base64UrlDecode($parts[0]), true, 512, JSON_THROW_ON_ERROR);
            $payload = json_decode($this->base64UrlDecode($parts[1]), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidLicenseToken('Invalid token JSON.');
        }

        $alg    = (string) ($header['alg'] ?? $this->config['algorithm'] ?? 'EdDSA');
        $public = (string) ($this->config['public_key'] ?? '');

        if ($public === '') {
            throw new InvalidLicenseToken('No public key configured.');
        }

        if (! $this->verifySignature($parts[0].'.'.$parts[1], $this->base64UrlDecode($parts[2]), $public, $alg)) {
            throw new InvalidLicenseToken('Invalid token signature.');
        }

        $now  = time();
        $skew = (int) ($this->config['clock_skew'] ?? 60);

        if (isset($payload['nbf']) && $now + $skew < (int) $payload['nbf']) {
            throw new InvalidLicenseToken('License is not active yet.');
        }

        if (isset($payload['exp']) && $now - $skew >= (int) $payload['exp']) {
            throw new InvalidLicenseToken('License has expired.');
        }

        $issuer = $this->config['issuer'] ?? null;

        if ($issuer !== null && ($payload['iss'] ?? null) !== $issuer) {
            throw new InvalidLicenseToken('Invalid issuer.');
        }

        return $payload;
    }

    /**
     * @throws SodiumException
     */
    private function verifySignature(string $data, string $signature, string $public, string $alg): bool
    {
        return match (strtoupper($alg)) {
            'EDDSA', 'ED25519' => sodium_crypto_sign_verify_detached($signature, $data, $this->decodeEdKey($public)),
            'RS256'            => openssl_verify($data, $signature, $public, OPENSSL_ALGO_SHA256) === 1,
            default            => false,
        };
    }

    private function decodeEdKey(string $key): string
    {
        $trim = trim($key);

        if (str_contains($trim, 'BEGIN')) {
            $body = preg_replace('/-----BEGIN [^-]+-----|-----END [^-]+-----|\s+/', '', $trim);

            return base64_decode((string) $body, true) ?: '';
        }

        return base64_decode($trim, true) ?: $trim;
    }

    private function base64UrlDecode(string $value): string
    {
        $padded = str_pad($value, (int) (ceil(strlen($value) / 4) * 4), '=', STR_PAD_RIGHT);

        return base64_decode(strtr($padded, '-_', '+/'), true) ?: '';
    }
}
