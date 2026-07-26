# Laravel License Client

<p align="center">
    <a href="https://github.com/groupesti/laravel-license-client/actions/workflows/tests.yml"><img src="https://github.com/groupesti/laravel-license-client/actions/workflows/tests.yml/badge.svg" alt="Build Status"></a>
    <a href="https://packagist.org/packages/groupesti/laravel-license-client"><img src="https://img.shields.io/packagist/dt/groupesti/laravel-license-client" alt="Total Downloads"></a>
    <a href="https://packagist.org/packages/groupesti/laravel-license-client"><img src="https://img.shields.io/packagist/v/groupesti/laravel-license-client" alt="Latest Stable Version"></a>
    <a href="https://packagist.org/packages/groupesti/laravel-license-client"><img src="https://img.shields.io/packagist/l/groupesti/laravel-license-client" alt="License"></a>
</p>

Client SDK for [`groupesti/laravel-license`](https://github.com/groupesti/laravel-license):
verify a signed license token **offline**, and — when the license requires it —
run the **real-time heartbeat** against the licensing server automatically.

## Installation

```bash
composer require groupesti/laravel-license-client
php artisan vendor:publish --tag=license-client-config
```

```dotenv
LICENSE_TOKEN="the-signed-license-token"
LICENSE_PUBLIC_KEY="base64-or-PEM-public-key"   # matches the server signing key
LICENSE_ALGORITHM=EdDSA
LICENSE_ISSUER="https://licensing.example.com"
LICENSE_SERVER_URL="https://licensing.example.com"  # required for online licenses
```

## Usage

```php
use LicenseClient\Facades\License;

$check = License::check(); // uses the configured token

if (! $check->valid) {
    abort(403, 'Invalid license: '.$check->reason);
}

$check->hasFeature('reporting');   // bool
$check->limit('seats', 1);          // mixed
$check->expiresAt;                  // ISO-8601 or null
$check->source;                     // 'offline' | 'online' | 'cache'
```

Or via the container: `app(\LicenseClient\LicenseClient::class)->check($token)`.

### How verification works

1. The token signature and expiry are verified **offline** with the public key.
2. If the token has `online_verification` **disabled**, that's it — the license
   is valid offline.
3. If it's **enabled**, the client checks the cached heartbeat:
   - a recent successful check-in (within `interval`) is trusted;
   - otherwise it calls the server's validation endpoint and caches the result;
   - if the server is unreachable, the license stays valid within the
     `grace` window (`fail_open`), then becomes invalid.

The heartbeat `interval` / `grace` come from the token itself (set by the
server), so no extra configuration is needed on the client.

## Command

```bash
php artisan license:check          # verify the configured license
php artisan license:check <token>  # verify a specific token
```

## License

MIT. See [license.md](license.md).
