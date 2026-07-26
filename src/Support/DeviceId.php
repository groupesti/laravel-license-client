<?php

declare(strict_types=1);

namespace LicenseClient\Support;

/**
 * Resolves a stable per-installation device identifier.
 */
final class DeviceId
{
    private function __construct()
    {
    }

    public static function resolve(?string $configured): string
    {
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        // Deterministic and stable across boots: derived from the app key and host.
        $seed = (string) config('app.key').'|'.gethostname();

        return substr(hash('sha256', $seed), 0, 32);
    }
}
