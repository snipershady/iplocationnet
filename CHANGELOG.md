# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `IpLocationNetClient` for the IPLocation.net API v2: `getIp()`, `ipLocation()`, `ipCountry()`,
  `macLookup()`, `proxyCheck()`, `proxyList()`, `smtpValidator()`.
- API key supplied by the caller via constructor or `setApiKey()`; `ApiKey` value object masked in debug output.
- Local validation of IP, MAC and e-mail arguments, so malformed input never consumes the daily allowance.
- Typed, immutable, `JsonSerializable` response objects.
- Exception hierarchy rooted at `IpLocationNetExceptionInterface`, with `response_code` mapped to
  `AuthenticationException`, `QuotaExceededException`, `BadRequestException`, `ApiErrorException`.
- Pluggable transport (`HttpClientInterface`): bundled cURL implementation and PSR-18 adapter.
- `AGENT_IPLOCATIONNET.md`: integration guide for AI coding agents, importable from a `CLAUDE.md`.
