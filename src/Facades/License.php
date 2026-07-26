<?php

declare(strict_types=1);

namespace LicenseClient\Facades;

use Illuminate\Support\Facades\Facade;
use LicenseClient\LicenseCheck;

/**
 * @method static LicenseCheck check(?string $token = null, ?string $deviceId = null)
 * @method static array heartbeat(string $token, string $deviceId)
 *
 * @see \LicenseClient\LicenseClient
 */
final class License extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'license-client';
    }
}
