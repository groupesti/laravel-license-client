<?php

declare(strict_types=1);

namespace LicenseClient;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Immutable result of a license check.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class LicenseCheck implements Arrayable
{
    /**
     * @param array<string, mixed> $license
     * @param array<int, string>   $features
     * @param array<string, mixed> $limits
     */
    public function __construct(
        public bool $valid,
        public string $reason,
        public string $source,
        public bool $onlineVerification = false,
        public array $license = [],
        public array $features = [],
        public array $limits = [],
        public ?string $expiresAt = null,
    ) {
    }

    public function hasFeature(string $code): bool
    {
        return $this->valid && in_array($code, $this->features, true);
    }

    public function limit(string $key, mixed $default = null): mixed
    {
        return $this->limits[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'valid'               => $this->valid,
            'reason'              => $this->reason,
            'source'              => $this->source,
            'online_verification' => $this->onlineVerification,
            'license'             => $this->license,
            'features'            => $this->features,
            'limits'              => $this->limits,
            'expires_at'          => $this->expiresAt,
        ];
    }
}
