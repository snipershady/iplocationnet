<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * A public proxy endpoint, as listed by /v2/proxy-list or matched by /v2/proxy-check.
 */
final readonly class ProxyServer implements JsonSerializable
{
    public function __construct(
        private string $ip,
        private int $port,
        private string $type,
        private ?float $uptime,
        private ?string $countryCode = null,
        private ?string $city = null,
    ) {
    }

    /**
     * @internal
     *
     * @throws InvalidResponseException
     */
    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('ip'),
            $payload->int('port'),
            $payload->string('type'),
            $payload->nullableFloat('uptime'),
            $payload->nullableString('country'),
            $payload->nullableString('city'),
        );
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    public function getPort(): int
    {
        return $this->port;
    }

    /**
     * Protocol, e.g. "http", "https", "socks4", "socks5".
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Uptime percentage (0-100).
     */
    public function getUptime(): ?float
    {
        return $this->uptime;
    }

    /**
     * ISO 3166-1 alpha-2 code (only for /v2/proxy-list).
     */
    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    /**
     * Only for /v2/proxy-list.
     */
    public function getCity(): ?string
    {
        return $this->city;
    }

    /**
     * "ip:port", ready to be used as a proxy address.
     */
    public function getAddress(): string
    {
        return str_contains($this->ip, ':')
            ? \sprintf('[%s]:%d', $this->ip, $this->port)
            : \sprintf('%s:%d', $this->ip, $this->port);
    }

    /**
     * @return array{ip: string, port: int, type: string, uptime: ?float, country: ?string, city: ?string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'ip' => $this->ip,
            'port' => $this->port,
            'type' => $this->type,
            'uptime' => $this->uptime,
            'country' => $this->countryCode,
            'city' => $this->city,
        ];
    }
}
