<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * Result of /v2/get-ip: the public address the request came from.
 */
final readonly class PublicIp implements JsonSerializable
{
    public function __construct(
        private string $ip,
        private IpVersion $ipVersion,
    ) {
    }

    /**
     * @internal
     *
     * @throws InvalidResponseException
     */
    public static function fromPayload(Payload $payload): self
    {
        return new self($payload->string('ip'), IpVersion::fromPayload($payload));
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
     * @return array{ip: string, ip_version: int}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return ['ip' => $this->ip, 'ip_version' => $this->ipVersion->value];
    }
}
