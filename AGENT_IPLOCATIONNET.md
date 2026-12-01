# AGENT_IPLOCATIONNET.md: `snipershady/iplocationnet`

Integration guide for AI coding agents working in a project that depends on
`snipershady/iplocationnet`, the PHP client for the IPLocation.net API v2
(PHP >= 8.4).

Import it from the consuming project's `CLAUDE.md` (or `AGENTS.md`):

```markdown
@vendor/snipershady/iplocationnet/AGENT_IPLOCATIONNET.md
```

The file ships in the Composer dist package, so that path works after
`composer require`. You can also copy it to the project root and use
`@AGENT_IPLOCATIONNET.md`.

This document describes how to **use** the library. It does not describe how to develop it.

---

## 1. Rules for agents (read first)

1. **Never hard-code the API key.** Read it from configuration (env var, secrets vault,
   framework parameter) and pass it to the client through the constructor or `setApiKey()`.
   Never commit it, log it, or put it in fixtures. `.env.local` style files are for local testing only.
2. **Depend on `IpLocationNet\IpLocationNetClientInterface`** in services, not on the concrete
   client. Wire `IpLocationNetClient` only in the composition root (DI container/factory).
3. **Protect the daily allowance.** `ipLocation()`, `proxyCheck()` and `smtpValidator()` allow
   **10 requests/day** on the free plan. Do not call them in loops, on every page view, or in
   automated tests. Cache their results (see §7) and prefer `ipCountry()` (unlimited) when only the
   country is needed.
4. **Never call the real service in unit tests.** Mock `IpLocationNetClientInterface` or inject a
   fake `HttpClientInterface` (see §8).
5. **Catch library exceptions explicitly.** Every one implements
   `IpLocationNet\Exception\IpLocationNetExceptionInterface`. Do not catch `\Exception` generically.
6. **Do not reimplement validation.** The client already validates IP/MAC/e-mail locally and throws
   `InvalidArgumentException` before any request. Do not pre-validate with `filter_var()` only
   to avoid the exception: catch it instead.
7. **Treat `null` as "no data".** Response getters return `null` for empty or `-` values
   (for example, private/LAN IPs have no country). Always handle the `null` case.
8. Classes under `IpLocationNet\Internal\` and every method marked `@internal` (all `fromPayload()`)
   are **not public API**. Do not use them.

---

## 2. Setup

```bash
composer require snipershady/iplocationnet
```

Requirements: PHP >= 8.4, `ext-curl`, `ext-json`. Get a free key at <https://api.iplocation.net/api-key>.

| Symbol | FQCN |
| --- | --- |
| Client (concrete, `final`) | `IpLocationNet\IpLocationNetClient` |
| Client contract | `IpLocationNet\IpLocationNetClientInterface` |
| API key value object | `IpLocationNet\ApiKey` |
| Endpoint enum | `IpLocationNet\Endpoint` |
| Responses | `IpLocationNet\Response\*` |
| Exceptions | `IpLocationNet\Exception\*` |
| HTTP port | `IpLocationNet\Http\HttpClientInterface` |
| Default transport | `IpLocationNet\Http\CurlHttpClient` |
| PSR-18 adapter | `IpLocationNet\Http\Psr18HttpClient` |

### Instantiation

```php
use IpLocationNet\IpLocationNetClient;

// Key in the constructor
$client = new IpLocationNetClient($apiKey);

// Or with the setter (fluent: returns the client)
$client = new IpLocationNetClient();
$client->setApiKey($apiKey);

// Full signature
new IpLocationNetClient(
    apiKey: $apiKey,                              // ApiKey|string|null, default null
    httpClient: new CurlHttpClient(),             // HttpClientInterface, default CurlHttpClient
    baseUrl: IpLocationNetClient::DEFAULT_BASE_URL, // 'https://api.iplocation.net'
);
```

Other client methods: `hasApiKey(): bool`, `getBaseUrl(): string`.

The constructor and `setApiKey()` throw `InvalidArgumentException` for an empty key, a key with
whitespace or non-printable characters, or a base URL that is not http/https.

### Symfony wiring

```yaml
# config/services.yaml
services:
    IpLocationNet\Http\CurlHttpClient:
        arguments:
            $connectTimeoutMs: 5000
            $timeoutMs: 15000

    IpLocationNet\IpLocationNetClient:
        arguments:
            $apiKey: '%env(IPLOCATIONNET_API_KEY)%'
            $httpClient: '@IpLocationNet\Http\CurlHttpClient'

    IpLocationNet\IpLocationNetClientInterface: '@IpLocationNet\IpLocationNetClient'
```

Define `IPLOCATIONNET_API_KEY` in `.env.local` (dev) or real environment/secrets (prod). In
production, prefer `bin/console secrets:set IPLOCATIONNET_API_KEY`.

### Plain PHP / other frameworks

```php
$key = getenv('IPLOCATIONNET_API_KEY');
$client = new IpLocationNetClient(is_string($key) && '' !== $key ? $key : null);
```

---

## 3. Endpoints

| Client method | HTTP endpoint | Key required | Daily allowance (free) | Returns |
| --- | --- | --- | --- | --- |
| `getIp()` | `POST /v2/get-ip` | no | unlimited | `PublicIp` |
| `ipCountry(string $ip)` | `POST /v2/ip-country` | no | unlimited | `IpCountry` |
| `macLookup(string $mac)` | `POST /v2/mac-lookup` | no | unlimited | `MacLookup` |
| `ipLocation(string $ip)` | `POST /v2/ip-location` | **yes** | **10/day** | `IpLocation` |
| `proxyCheck(string $ip)` | `POST /v2/proxy-check` | **yes** | **10/day** | `ProxyCheck` |
| `proxyList(?int $limit = null)` | `POST /v2/proxy-list` | **yes** | unlimited | `ProxyList` |
| `smtpValidator(string $email)` | `POST /v2/smtp-validator` | **yes** | **10/day** | `SmtpValidation` |

- When a key is set, it is sent to **every** endpoint as `Authorization: Bearer <key>`.
- Calling a key-required endpoint without a key throws `MissingApiKeyException` **before** any request.
- The same metadata is available at runtime: `Endpoint::IpLocation->requiresApiKey()`,
  `->hasDailyQuota()`, `->path()`.

### Input rules (validated locally, no request on failure)

| Argument | Accepted | Normalization |
| --- | --- | --- |
| `$ip` | Any valid IPv4/IPv6, including private/reserved ranges | trimmed |
| `$mac` | 12 hex digits, with `:` `-` `.` separators or none (`00:11:22:33:44:55`, `00-11-…`, `0011.2233.4455`, `001122334455`) | sent as uppercase `AA:BB:CC:DD:EE:FF` |
| `$email` | `FILTER_VALIDATE_EMAIL` (ASCII) | trimmed |
| `$limit` | `null` (service default, **the whole list, ~70 KB**) or int >= 1 | none |

Always pass a `$limit` to `proxyList()` unless you really need the whole list.

---

## 4. Response objects

All responses are `final readonly`, implement `JsonSerializable`, and convert the API's
stringly-typed values into proper PHP types. `json_encode($response)` produces snake_case keys
matching the API, with typed values.

`IpVersion` is an int-backed enum: `IpVersion::V4` (4), `IpVersion::V6` (6).

### `PublicIp` (`getIp()`)
| Getter | Type |
| --- | --- |
| `getIp()` | `string` |
| `getIpVersion()` | `IpVersion` |

### `IpCountry` (`ipCountry()`)
| Getter | Type | Notes |
| --- | --- | --- |
| `getIp()` | `string` | |
| `getIpNumber()` | `?string` | decimal form; string because IPv6 overflows int |
| `getIpVersion()` | `IpVersion` | |
| `getCountryName()` | `?string` | `null` for private/LAN IPs |
| `getCountryCode()` | `?string` | ISO 3166-1 alpha-2, `null` for private/LAN IPs |
| `getIsp()` | `?string` | for example `"Private IP Address LAN"` |

### `IpLocation` (`ipLocation()`)
| Getter | Type | Example |
| --- | --- | --- |
| `getIp()` | `string` | `"8.8.8.8"` |
| `getIpNumber()` | `?string` | |
| `getIpVersion()` | `IpVersion` | |
| `getCountryName()` | `?string` | `"United States of America"` |
| `getCountryCode()` | `?string` | `"US"` |
| `getRegionName()` | `?string` | `"California"` |
| `getCityName()` | `?string` | `"Mountain View"` |
| `getLatitude()` | `?float` | `37.4056` |
| `getLongitude()` | `?float` | `-122.0775` |
| `getTimeZone()` | `?string` | UTC offset `"-08:00"` (not a tz identifier) |
| `getIsp()` | `?string` | `"Google LLC"` |
| `getAsn()` | `?int` | `15169` |
| `getAsName()` | `?string` | `"Google LLC"` |
| `getNetworkType()` | `?string` | `"DCH"`, `"ISP"`, `"MOB"`… |
| `getNetworkTypeLabel()` | `?string` | `"(DCH) - Data Center"` |

### `MacLookup` (`macLookup()`)
| Getter | Type | Notes |
| --- | --- | --- |
| `getMac()` | `string` | as echoed by the API |
| `isFound()` | `bool` | `false` when no vendor block matches |
| `getVendor()` | `?string` | `"Xerox"` |
| `getCompany()` | `?string` | `"Xerox Corporation"` |
| `getRangeStart()` | `?string` | 12 hex digits |
| `getRangeEnd()` | `?string` | 12 hex digits |

### `ProxyCheck` (`proxyCheck()`)
| Getter | Type | Notes |
| --- | --- | --- |
| `getIp()` | `string` | |
| `getIpVersion()` | `IpVersion` | |
| `isListed()` | `bool` | present in the public proxy database |
| `isProxy()` / `isVpn()` / `isTor()` | `bool` | shortcuts to `getDetails()` |
| `isAnonymous()` | `bool` | listed **or** proxy **or** VPN **or** Tor. Use this for blocking decisions |
| `getDetails()` | `ProxyDetails` | never null |
| `getProxy()` | `?ProxyServer` | matching public proxy endpoint, when listed |

`ProxyDetails`: `isProxy()`, `isVpn()`, `isTor()`, `isAnonymous()`, `getProvider(): ?string`,
`getFraudScore(): ?int` (0–100, higher is riskier), `getProxyType(): ?string` (`"VPN"`, `"TOR"`, `"PUB"`,
`"DCH"`…), `getLastSeenDays(): ?int`, `getThreat(): ?string`.

### `ProxyList` (`proxyList()`)
`IteratorAggregate<int, ProxyServer>` and `Countable`.

| Method | Returns |
| --- | --- |
| `all()` | `list<ProxyServer>` |
| `filterByType(string $type)` | new `ProxyList` (case-insensitive: `"http"`, `"https"`, `"socks4"`, `"socks5"`) |
| `filterByCountry(string $countryCode)` | new `ProxyList` (case-insensitive ISO alpha-2) |
| `count()` / `isEmpty()` | `int` / `bool` |

`ProxyServer`: `getIp(): string`, `getPort(): int`, `getType(): string`, `getUptime(): ?float` (%),
`getCountryCode(): ?string`, `getCity(): ?string` (the last two are only filled for the list),
`getAddress(): string` (`"1.2.3.4:8080"`, IPv6 is bracketed `"[2001:db8::1]:3128"`).

### `SmtpValidation` (`smtpValidator()`)
| Getter | Type | Notes |
| --- | --- | --- |
| `getEmail()` | `string` | the address you passed (trimmed); the API does not echo it |
| `isValid()` | `bool` | mailbox accepted by the SMTP server |
| `getMxRecords()` | `array<string, int>` | host => priority, sorted lowest (preferred) first |
| `hasMxRecords()` | `bool` | |

---

## 5. Errors

IPLocation.net answers **HTTP 200 even on errors**. The outcome is in the `response_code` /
`response_message` body fields. The client maps them to exceptions:

```
IpLocationNetExceptionInterface (marker, extends \Throwable)
├── InvalidArgumentException   (\InvalidArgumentException)  bad IP/MAC/e-mail/limit/key/base URL, no request sent
├── MissingApiKeyException     (\LogicException)            key-required endpoint without key, no request sent
├── TransportException         (\RuntimeException)          DNS, connection, TLS, timeout
├── InvalidResponseException   (\RuntimeException)          body is not an API v2 JSON object (e.g. HTML 404)
└── ApiException (abstract)    (\RuntimeException)          error response_code
    ├── AuthenticationException   401/403, e.g. "Please enter valid key"
    ├── QuotaExceededException    429, or a message containing "limit" / "quota" / "exceeded"
    ├── BadRequestException       400, e.g. "Error: Invalid IP Address", "Mac Address should be 12 bytes"
    └── ApiErrorException         anything else, e.g. 503 "Email validation service unavailable"
```

`ApiException` exposes `getEndpoint(): Endpoint`, `getResponseCode(): int` (also `getCode()`),
`getResponseMessage(): string`.

Note: the exact payload for "daily allowance exhausted" is not documented by the provider. The
`QuotaExceededException` mapping is a best effort. If you need certainty, also handle `ApiException`.

### Recommended handling

```php
use IpLocationNet\Exception\ApiException;
use IpLocationNet\Exception\AuthenticationException;
use IpLocationNet\Exception\InvalidArgumentException;
use IpLocationNet\Exception\QuotaExceededException;
use IpLocationNet\Exception\TransportException;

try {
    $location = $this->ipLocation->ipLocation($ip);
} catch (InvalidArgumentException) {
    return null;                         // user input was not an IP
} catch (QuotaExceededException) {
    return $this->countryOnly($ip);      // fall back to ipCountry() (unlimited)
} catch (AuthenticationException $e) {
    $this->logger->critical('IPLocation.net key rejected', ['message' => $e->getResponseMessage()]);
    throw $e;                            // configuration error: surface it
} catch (TransportException | ApiException $e) {
    $this->logger->warning($e->getMessage());
    return null;                         // degrade gracefully, service unavailable
}
```

Geolocation and proxy detection are usually **non-critical**. Do not let a failure break the user's
request: degrade gracefully, except for `AuthenticationException` and `MissingApiKeyException`,
which are configuration bugs.

---

## 6. HTTP transport

Default: `CurlHttpClient(int $connectTimeoutMs = 10_000, int $timeoutMs = 30_000, string $userAgent = 'snipershady-iplocationnet-php')`.
It allows only HTTP/HTTPS, verifies TLS, does not follow redirects, and returns non-2xx responses
instead of throwing. In a web request path, lower the timeouts (e.g. 2 000 / 5 000 ms).

PSR-18 (Symfony HttpClient, Guzzle…):

```php
use IpLocationNet\Http\Psr18HttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Component\HttpClient\Psr18Client;

$factory = new Psr17Factory();
$client = new IpLocationNetClient($apiKey, new Psr18HttpClient(new Psr18Client(), $factory, $factory));
```

`Psr18HttpClient` wraps `ClientExceptionInterface` into `TransportException`.

Custom transport: implement
`HttpClientInterface::post(string $url, array<string,string> $headers, string $body): HttpResponse`.
Return every HTTP response (`new HttpResponse($status, $body)`) and throw `TransportException` only
when no response was obtained.

---

## 7. Caching (strongly recommended for limited endpoints)

Results change rarely. Wrap the interface with a decorator:

```php
use IpLocationNet\IpLocationNetClientInterface;
use IpLocationNet\Response\IpLocation;
use Psr\SimpleCache\CacheInterface;

final readonly class CachedIpLocationNetClient implements IpLocationNetClientInterface
{
    public function __construct(
        private IpLocationNetClientInterface $inner,
        private CacheInterface $cache,
        private int $ttl = 86_400,
    ) {
    }

    #[\Override]
    public function ipLocation(string $ip): IpLocation
    {
        $key = 'iplocationnet.location.' . md5($ip);
        $cached = $this->cache->get($key);
        if ($cached instanceof IpLocation) {
            return $cached;
        }

        $location = $this->inner->ipLocation($ip);
        $this->cache->set($key, $location, $this->ttl);

        return $location;
    }

    // Delegate the other six methods to $this->inner (cache proxyCheck/smtpValidator the same way).
}
```

Response objects are plain readonly value objects, so they serialize safely with PHP caches.
`ApiKey` is not part of any response.

---

## 8. Testing code that uses the library

**Mock the interface** (preferred):

```php
use IpLocationNet\IpLocationNetClientInterface;
use IpLocationNet\Response\IpCountry;
use IpLocationNet\Response\IpVersion;

$client = $this->createStub(IpLocationNetClientInterface::class);
$client->method('ipCountry')->willReturn(new IpCountry(
    ip: '8.8.8.8',
    ipNumber: '134744072',
    ipVersion: IpVersion::V4,
    countryName: 'United States of America',
    countryCode: 'US',
    isp: 'Google LLC',
));
```

All response constructors are public. Use named arguments:

| Class | Constructor (in order) |
| --- | --- |
| `PublicIp` | `ip, ipVersion` |
| `IpCountry` | `ip, ipNumber, ipVersion, countryName, countryCode, isp` |
| `IpLocation` | `ip, ipNumber, ipVersion, countryName, countryCode, regionName, cityName, latitude, longitude, timeZone, isp, asn, asName, networkType, networkTypeLabel` |
| `MacLookup` | `mac, found, vendor, company, rangeStart, rangeEnd` |
| `ProxyDetails` | `isProxy, isVpn, isTor, provider = null, fraudScore = null, proxyType = null, lastSeenDays = null, threat = null` |
| `ProxyServer` | `ip, port, type, uptime, countryCode = null, city = null` |
| `ProxyCheck` | `ip, ipVersion, listed, details, proxy = null` |
| `ProxyList` | `list<ProxyServer> proxies` |
| `SmtpValidation` | `email, valid, array<string,int> mxRecords` |

Simulate errors:

```php
use IpLocationNet\Endpoint;
use IpLocationNet\Exception\QuotaExceededException;

$client->method('ipLocation')->willThrowException(
    new QuotaExceededException(Endpoint::IpLocation, 429, 'Daily limit reached'),
);
```

**Fake transport** (to exercise the real client and JSON parsing): implement `HttpClientInterface`
returning `new HttpResponse(200, '{"ip":"8.8.8.8","ip_version":4,…,"response_code":"200","response_message":"OK"}')`.

Live tests against the real API must be opt-in (separate PHPUnit suite/group), never part of CI by
default, because every run consumes the daily allowance.

---

## 9. Raw API reference (v2)

Base URL `https://api.iplocation.net`. All endpoints use `POST` with a JSON body
(`Content-Type: application/json`). Query string parameters are ignored. Unknown paths return an
HTML 404 page. Scalar types are inconsistent (e.g. `"200"` vs `200`, `"4"` vs `4`), which is why
the library normalizes them.

```jsonc
// POST /v2/get-ip  {}
{"ip":"203.0.113.10","ip_version":4,"response_code":200,"response_message":"OK"}

// POST /v2/ip-country  {"ip":"8.8.8.8"}
{"ip":"8.8.8.8","ip_number":"134744072","ip_version":4,"country_name":"United States of America","country_code2":"US","isp":"Google LLC","response_code":"200","response_message":"OK"}

// POST /v2/ip-location  {"ip":"8.8.8.8"}  + Bearer
{"ip":"8.8.8.8","ip_number":"","ip_version":"4","country_name":"United States of America","country_code2":"US","isp":"Google LLC","city_name":"Mountain View","region_name":"California","latitude":"37.4056","longitude":"-122.0775","time_zone":"-08:00","asn":"15169","as_name":"Google LLC","network_type":"DCH","network_type_label":"(DCH) - Data Center","response_code":"200","response_message":"OK"}

// POST /v2/mac-lookup  {"mac":"00:00:00:12:34:56"}
{"mac":"00:00:00:12:34:56","vendor":"Xerox","company":"Xerox Corporation","start":"000000000000","end":"000000FFFFFF","result":"1","response_code":"200","response_message":"OK"}

// POST /v2/proxy-check  {"ip":"139.59.51.139"}  + Bearer
{"ip":"139.59.51.139","ip_version":"4","result":"1","proxy":{"ip":"139.59.51.139","port":80,"type":"https","uptime":"99.20"},"proxy_details":{"provider":"Example VPN","fraud_score":"68","proxy_type":"VPN","last_seen_days":"1","threat":"","is_proxy":true,"is_vpn":true,"is_tor":false},"provider":"Example VPN","fraud_score":"68","proxy_type":"VPN","is_proxy":true,"is_vpn":true,"is_tor":false,"response_code":"200","response_message":"OK"}

// POST /v2/proxy-list  {"limit":2}  + Bearer
{"result":[{"ip":"139.59.51.139","country":"AU","city":"Mackay","port":80,"type":"https","uptime":"45.10"}],"response_code":"200","response_message":"OK"}

// POST /v2/smtp-validator  {"email":"john@example.com"}  + Bearer
{"valid":1,"mx_records":{"mail.example.com":10},"response_code":"200","response_message":"OK"}

// Errors (always HTTP 200)
{"result":"0","response_code":"401","response_message":"Please enter valid key"}
{"ip":"notanip","ip_number":"","ip_version":"","country_name":"","country_code2":"","isp":"","response_code":"400","response_message":"Error: Invalid IP Address"}
{"mac":"zz","vendor":"","company":"","start":"","end":"","result":"0","response_code":"400","response_message":"Mac Address should be 12 bytes"}
{"valid":0,"response_code":"503","response_message":"Email validation service unavailable"}
```

Official docs: <https://api.iplocation.net/docs/v2>.

---

## 10. Quick checklist for agents

- [ ] Key comes from configuration/env, never from source code.
- [ ] Services type-hint `IpLocationNetClientInterface`.
- [ ] `ipLocation` / `proxyCheck` / `smtpValidator` results are cached, and never called in loops or default test suites.
- [ ] `proxyList()` is called with an explicit `$limit`.
- [ ] Every `?` getter is null-checked.
- [ ] Library exceptions are caught specifically, and failures degrade gracefully except for auth/config errors.
- [ ] Unit tests use stubs or fake transports, never the network.
- [ ] Timeouts are lowered when the client runs inside a web request.
