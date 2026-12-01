<?php

declare(strict_types=1);

namespace IpLocationNet;

/**
 * The IPLocation.net API v2 endpoints.
 */
enum Endpoint: string
{
    case GetIp = 'get-ip';
    case IpLocation = 'ip-location';
    case IpCountry = 'ip-country';
    case MacLookup = 'mac-lookup';
    case ProxyCheck = 'proxy-check';
    case ProxyList = 'proxy-list';
    case SmtpValidator = 'smtp-validator';

    public function path(): string
    {
        return '/v2/' . $this->value;
    }

    /**
     * Whether the endpoint answers 401 without a Bearer API key.
     */
    public function requiresApiKey(): bool
    {
        return match ($this) {
            self::IpLocation, self::ProxyCheck, self::ProxyList, self::SmtpValidator => true,
            self::GetIp, self::IpCountry, self::MacLookup => false,
        };
    }

    /**
     * Whether every successful call is counted against a (small) daily allowance.
     */
    public function hasDailyQuota(): bool
    {
        return match ($this) {
            self::IpLocation, self::ProxyCheck, self::SmtpValidator => true,
            self::GetIp, self::IpCountry, self::MacLookup, self::ProxyList => false,
        };
    }
}
