<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * Risk intelligence returned by /v2/proxy-check.
 */
final readonly class ProxyDetails implements JsonSerializable
{
    public function __construct(
        private bool $isProxy,
        private bool $isVpn,
        private bool $isTor,
        private ?string $provider = null,
        private ?int $fraudScore = null,
        private ?string $proxyType = null,
        private ?int $lastSeenDays = null,
        private ?string $threat = null,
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
            $payload->bool('is_proxy'),
            $payload->bool('is_vpn'),
            $payload->bool('is_tor'),
            $payload->nullableString('provider'),
            $payload->nullableInt('fraud_score'),
            $payload->nullableString('proxy_type'),
            $payload->nullableInt('last_seen_days'),
            $payload->nullableString('threat'),
        );
    }

    public function isProxy(): bool
    {
        return $this->isProxy;
    }

    public function isVpn(): bool
    {
        return $this->isVpn;
    }

    public function isTor(): bool
    {
        return $this->isTor;
    }

    /**
     * True when the address is a proxy, a VPN or a Tor exit node.
     */
    public function isAnonymous(): bool
    {
        return $this->isProxy || $this->isVpn || $this->isTor;
    }

    public function getProvider(): ?string
    {
        return $this->provider;
    }

    /**
     * Risk score 0-100: the higher, the riskier.
     */
    public function getFraudScore(): ?int
    {
        return $this->fraudScore;
    }

    /**
     * E.g. "VPN", "PUB", "TOR", "DCH".
     */
    public function getProxyType(): ?string
    {
        return $this->proxyType;
    }

    public function getLastSeenDays(): ?int
    {
        return $this->lastSeenDays;
    }

    public function getThreat(): ?string
    {
        return $this->threat;
    }

    /**
     * @return array{is_proxy: bool, is_vpn: bool, is_tor: bool, provider: ?string, fraud_score: ?int, proxy_type: ?string, last_seen_days: ?int, threat: ?string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'is_proxy' => $this->isProxy,
            'is_vpn' => $this->isVpn,
            'is_tor' => $this->isTor,
            'provider' => $this->provider,
            'fraud_score' => $this->fraudScore,
            'proxy_type' => $this->proxyType,
            'last_seen_days' => $this->lastSeenDays,
            'threat' => $this->threat,
        ];
    }
}
