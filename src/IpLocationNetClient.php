<?php

declare(strict_types=1);

namespace IpLocationNet;

use IpLocationNet\Exception\ApiException;
use IpLocationNet\Exception\InvalidArgumentException;
use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Exception\MissingApiKeyException;
use IpLocationNet\Exception\TransportException;
use IpLocationNet\Http\CurlHttpClient;
use IpLocationNet\Http\HttpClientInterface;
use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\IpCountry;
use IpLocationNet\Response\IpLocation;
use IpLocationNet\Response\MacLookup;
use IpLocationNet\Response\ProxyCheck;
use IpLocationNet\Response\ProxyList;
use IpLocationNet\Response\PublicIp;
use IpLocationNet\Response\SmtpValidation;
use Override;
use SensitiveParameter;

/**
 * Client for the IPLocation.net API v2 (https://api.iplocation.net/docs/v2).
 *
 * The API key is supplied by the caller, through the constructor or setApiKey():
 *
 *     $client = new IpLocationNetClient();
 *     $client->setApiKey($_ENV['IPLOCATIONNET_API_KEY']);
 *     $location = $client->ipLocation('8.8.8.8');
 *
 * Arguments are validated locally, so a malformed IP/MAC/e-mail never consumes the daily allowance.
 */
final class IpLocationNetClient implements IpLocationNetClientInterface
{
    public const string DEFAULT_BASE_URL = 'https://api.iplocation.net';

    private ?ApiKey $apiKey = null;

    /** @var non-empty-string */
    private readonly string $baseUrl;

    /**
     * @throws InvalidArgumentException when the API key or the base URL is malformed
     */
    public function __construct(
        #[SensitiveParameter]
        ApiKey|string|null $apiKey = null,
        private readonly HttpClientInterface $httpClient = new CurlHttpClient(),
        string $baseUrl = self::DEFAULT_BASE_URL,
    ) {
        $validatedUrl = filter_var(rtrim($baseUrl, '/'), \FILTER_VALIDATE_URL);
        if (!\is_string($validatedUrl) || '' === $validatedUrl || !\in_array(parse_url($validatedUrl, \PHP_URL_SCHEME), ['http', 'https'], strict: true)) {
            throw new InvalidArgumentException(\sprintf('Invalid base URL "%s".', $baseUrl));
        }

        $this->baseUrl = $validatedUrl;
        if (null !== $apiKey) {
            $this->setApiKey($apiKey);
        }
    }

    /**
     * @throws InvalidArgumentException when the key is empty or malformed
     */
    public function setApiKey(#[SensitiveParameter] ApiKey|string $apiKey): self
    {
        $this->apiKey = $apiKey instanceof ApiKey ? $apiKey : new ApiKey($apiKey);

        return $this;
    }

    public function hasApiKey(): bool
    {
        return $this->apiKey instanceof ApiKey;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    #[Override]
    public function getIp(): PublicIp
    {
        return PublicIp::fromPayload($this->call(Endpoint::GetIp));
    }

    #[Override]
    public function ipLocation(string $ip): IpLocation
    {
        return IpLocation::fromPayload($this->call(Endpoint::IpLocation, ['ip' => $this->assertIp($ip)]));
    }

    #[Override]
    public function ipCountry(string $ip): IpCountry
    {
        return IpCountry::fromPayload($this->call(Endpoint::IpCountry, ['ip' => $this->assertIp($ip)]));
    }

    #[Override]
    public function macLookup(string $mac): MacLookup
    {
        return MacLookup::fromPayload($this->call(Endpoint::MacLookup, ['mac' => $this->normalizeMac($mac)]));
    }

    #[Override]
    public function proxyCheck(string $ip): ProxyCheck
    {
        return ProxyCheck::fromPayload($this->call(Endpoint::ProxyCheck, ['ip' => $this->assertIp($ip)]));
    }

    #[Override]
    public function proxyList(?int $limit = null): ProxyList
    {
        if (null !== $limit && $limit < 1) {
            throw new InvalidArgumentException(\sprintf('The proxy list limit must be a positive integer, %d given.', $limit));
        }

        return ProxyList::fromPayload($this->call(Endpoint::ProxyList, null === $limit ? [] : ['limit' => $limit]));
    }

    #[Override]
    public function smtpValidator(string $email): SmtpValidation
    {
        $email = $this->assertEmail($email);

        return SmtpValidation::fromPayload($this->call(Endpoint::SmtpValidator, ['email' => $email]), $email);
    }

    /**
     * @param array<string, int|string> $parameters
     *
     * @throws MissingApiKeyException|ApiException|InvalidResponseException|TransportException
     */
    private function call(Endpoint $endpoint, array $parameters = []): Payload
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        if ($this->apiKey instanceof ApiKey) {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey->reveal();
        } elseif ($endpoint->requiresApiKey()) {
            throw MissingApiKeyException::forEndpoint($endpoint);
        }

        $response = $this->httpClient->post(
            $this->baseUrl . $endpoint->path(),
            $headers,
            json_encode($parameters, \JSON_THROW_ON_ERROR | \JSON_FORCE_OBJECT | \JSON_UNESCAPED_SLASHES),
        );

        try {
            $payload = Payload::fromJson($response->getBody());
        } catch (InvalidResponseException $invalidResponseException) {
            throw new InvalidResponseException(\sprintf('IPLocation.net "%s" answered HTTP %d with an unreadable body.', $endpoint->value, $response->getStatusCode()), 0, $invalidResponseException);
        }

        $responseCode = $payload->int('response_code');
        if (200 !== $responseCode) {
            throw ApiException::fromResponse($endpoint, $responseCode, $payload->nullableString('response_message') ?? 'Unknown error');
        }

        return $payload;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function assertIp(string $ip): string
    {
        $ip = trim($ip);
        if (!\is_string(filter_var($ip, \FILTER_VALIDATE_IP))) {
            throw new InvalidArgumentException(\sprintf('"%s" is not a valid IPv4 or IPv6 address.', $ip));
        }

        return $ip;
    }

    /**
     * Accepts 001122334455, 00:11:22:33:44:55, 00-11-22-33-44-55 and 0011.2233.4455.
     *
     * @throws InvalidArgumentException
     */
    private function normalizeMac(string $mac): string
    {
        $hex = strtoupper(str_replace([':', '-', '.'], '', trim($mac)));
        if (1 !== preg_match('/^[0-9A-F]{12}$/D', $hex)) {
            throw new InvalidArgumentException(\sprintf('"%s" is not a valid MAC address.', $mac));
        }

        return implode(':', str_split($hex, 2));
    }

    /**
     * @throws InvalidArgumentException
     */
    private function assertEmail(string $email): string
    {
        $email = trim($email);
        if (!\is_string(filter_var($email, \FILTER_VALIDATE_EMAIL))) {
            throw new InvalidArgumentException(\sprintf('"%s" is not a valid e-mail address.', $email));
        }

        return $email;
    }
}
