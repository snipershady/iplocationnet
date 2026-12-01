<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * Result of /v2/ip-country.
 *
 * Country fields are null when the address cannot be resolved (e.g. private/LAN ranges).
 */
final readonly class IpCountry implements JsonSerializable
{
    public function __construct(
        private string $ip,
        private ?string $ipNumber,
        private IpVersion $ipVersion,
        private ?string $countryName,
        private ?string $countryCode,
        private ?string $isp,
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
            $payload->nullableString('ip_number'),
            IpVersion::fromPayload($payload),
            $payload->nullableString('country_name'),
            $payload->nullableString('country_code2'),
            $payload->nullableString('isp'),
        );
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    /**
     * Decimal representation of the address (string: IPv6 numbers overflow int).
     */
    public function getIpNumber(): ?string
    {
        return $this->ipNumber;
    }

    public function getIpVersion(): IpVersion
    {
        return $this->ipVersion;
    }

    public function getCountryName(): ?string
    {
        return $this->countryName;
    }

    /**
     * ISO 3166-1 alpha-2 code.
     */
    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    public function getIsp(): ?string
    {
        return $this->isp;
    }

    /**
     * @return array{ip: string, ip_number: ?string, ip_version: int, country_name: ?string, country_code2: ?string, isp: ?string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'ip' => $this->ip,
            'ip_number' => $this->ipNumber,
            'ip_version' => $this->ipVersion->value,
            'country_name' => $this->countryName,
            'country_code2' => $this->countryCode,
            'isp' => $this->isp,
        ];
    }
}
