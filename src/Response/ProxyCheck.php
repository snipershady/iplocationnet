<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * Result of /v2/proxy-check (requires an API key, daily quota).
 */
final readonly class ProxyCheck implements JsonSerializable
{
    public function __construct(
        private string $ip,
        private IpVersion $ipVersion,
        private bool $listed,
        private ProxyDetails $details,
        private ?ProxyServer $proxy = null,
    ) {
    }

    /**
     * @internal
     *
     * @throws InvalidResponseException
     */
    public static function fromPayload(Payload $payload): self
    {
        $proxy = $payload->object('proxy');

        return new self(
            $payload->string('ip'),
            IpVersion::fromPayload($payload),
            $payload->bool('result'),
            // "proxy_details" is the canonical block; the same fields are mirrored at top level.
            ProxyDetails::fromPayload($payload->object('proxy_details') ?? $payload),
            $proxy instanceof Payload ? ProxyServer::fromPayload($proxy) : null,
        );
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    public function getIpVersion(): IpVersion
    {
        return $this->ipVersion;
    }

    /**
     * Whether the address appears in the public proxy database ("result" field).
     */
    public function isListed(): bool
    {
        return $this->listed;
    }

    public function getDetails(): ProxyDetails
    {
        return $this->details;
    }

    /**
     * The matching public proxy endpoint, when the address is listed.
     */
    public function getProxy(): ?ProxyServer
    {
        return $this->proxy;
    }

    public function isProxy(): bool
    {
        return $this->details->isProxy();
    }

    public function isVpn(): bool
    {
        return $this->details->isVpn();
    }

    public function isTor(): bool
    {
        return $this->details->isTor();
    }

    /**
     * True when the address is listed or flagged as proxy, VPN or Tor.
     */
    public function isAnonymous(): bool
    {
        return $this->listed || $this->details->isAnonymous();
    }

    /**
     * @return array{ip: string, ip_version: int, result: bool, proxy: ?array{ip: string, port: int, type: string, uptime: ?float, country: ?string, city: ?string}, proxy_details: array{is_proxy: bool, is_vpn: bool, is_tor: bool, provider: ?string, fraud_score: ?int, proxy_type: ?string, last_seen_days: ?int, threat: ?string}}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'ip' => $this->ip,
            'ip_version' => $this->ipVersion->value,
            'result' => $this->listed,
            'proxy' => $this->proxy?->jsonSerialize(),
            'proxy_details' => $this->details->jsonSerialize(),
        ];
    }
}
