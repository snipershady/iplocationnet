<?php

declare(strict_types=1);

namespace IpLocationNet;

use IpLocationNet\Exception\ApiException;
use IpLocationNet\Exception\InvalidArgumentException;
use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Exception\MissingApiKeyException;
use IpLocationNet\Exception\TransportException;
use IpLocationNet\Response\IpCountry;
use IpLocationNet\Response\IpLocation;
use IpLocationNet\Response\MacLookup;
use IpLocationNet\Response\ProxyCheck;
use IpLocationNet\Response\ProxyList;
use IpLocationNet\Response\PublicIp;
use IpLocationNet\Response\SmtpValidation;

/**
 * IPLocation.net API v2 operations.
 *
 * Depend on this interface in your application code so the client can be replaced by a test double.
 */
interface IpLocationNetClientInterface
{
    /**
     * Public IP address of the caller (no API key needed).
     *
     * @throws ApiException|InvalidResponseException|TransportException
     */
    public function getIp(): PublicIp;

    /**
     * Full IP-to-location lookup. Requires an API key; counted against the daily allowance.
     *
     * @throws InvalidArgumentException|MissingApiKeyException|ApiException|InvalidResponseException|TransportException
     */
    public function ipLocation(string $ip): IpLocation;

    /**
     * Country of an IP address (no API key needed).
     *
     * @throws InvalidArgumentException|ApiException|InvalidResponseException|TransportException
     */
    public function ipCountry(string $ip): IpCountry;

    /**
     * Vendor of a MAC address (no API key needed). Accepts ":", "-", "." separators or none.
     *
     * @throws InvalidArgumentException|ApiException|InvalidResponseException|TransportException
     */
    public function macLookup(string $mac): MacLookup;

    /**
     * Proxy/VPN/Tor detection. Requires an API key; counted against the daily allowance.
     *
     * @throws InvalidArgumentException|MissingApiKeyException|ApiException|InvalidResponseException|TransportException
     */
    public function proxyCheck(string $ip): ProxyCheck;

    /**
     * Public proxies list. Requires an API key.
     *
     * @param positive-int|null $limit maximum number of entries, null for the service default
     *
     * @throws InvalidArgumentException|MissingApiKeyException|ApiException|InvalidResponseException|TransportException
     */
    public function proxyList(?int $limit = null): ProxyList;

    /**
     * SMTP mailbox validation. Requires an API key; counted against the daily allowance.
     *
     * @throws InvalidArgumentException|MissingApiKeyException|ApiException|InvalidResponseException|TransportException
     */
    public function smtpValidator(string $email): SmtpValidation;
}
