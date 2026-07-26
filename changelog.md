# Changelog

All notable changes to `groupesti/laravel-license-client` are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/).

## [1.0.1]

### Added
- GitHub Actions CI workflow and README badges.

## [1.0.0]

### Added
- Offline token verification (EdDSA/RS256) with the server public key.
- Automatic real-time heartbeat for licenses that require online verification,
  with cache, grace window and fail-open behaviour.
- `LicenseClient::check()`, `LicenseCheck` result (features/limits helpers),
  `License` facade and `license:check` command.
