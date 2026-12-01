<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * Result of /v2/ip-location (full geolocation, requires an API key, daily quota).
 */
final readonly class IpLocation implements JsonSerializable
{
    public function __construct(
        private string $ip,
        private ?string $ipNumber,
        private IpVersion $ipVersion,
        private ?string $countryName,
        private ?string $countryCode,
        private ?string $regionName,
        private ?string $cityName,
        private ?float $latitude,
        private ?float $longitude,
        private ?string $timeZone,
        private ?string $isp,
        private ?int $asn,
        private ?string $asName,
        private ?string $networkType,
        private ?string $networkTypeLabel,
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
            $payload->nullableString('region_name'),
            $payload->nullableString('city_name'),
            $payload->nullableFloat('latitude'),
            $payload->nullableFloat('longitude'),
            $payload->nullableString('time_zone'),
            $payload->nullableString('isp'),
            $payload->nullableInt('asn'),
            $payload->nullableString('as_name'),
            $payload->nullableString('network_type'),
            $payload->nullableString('network_type_label'),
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

    public function getRegionName(): ?string
    {
        return $this->regionName;
    }

    public function getCityName(): ?string
    {
        return $this->cityName;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    /**
     * UTC offset, e.g. "-08:00".
     */
    public function getTimeZone(): ?string
    {
        return $this->timeZone;
    }

    public function getIsp(): ?string
    {
        return $this->isp;
    }

    /**
     * Autonomous System Number.
     */
    public function getAsn(): ?int
    {
        return $this->asn;
    }

    public function getAsName(): ?string
    {
        return $this->asName;
    }

    /**
     * Network type code, e.g. "DCH" (data center), "ISP", "MOB"...
     */
    public function getNetworkType(): ?string
    {
        return $this->networkType;
    }

    /**
     * Human readable network type, e.g. "(DCH) - Data Center".
     */
    public function getNetworkTypeLabel(): ?string
    {
        return $this->networkTypeLabel;
    }

    /**
     * @return array{ip: string, ip_number: ?string, ip_version: int, country_name: ?string, country_code2: ?string, region_name: ?string, city_name: ?string, latitude: ?float, longitude: ?float, time_zone: ?string, isp: ?string, asn: ?int, as_name: ?string, network_type: ?string, network_type_label: ?string}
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
            'region_name' => $this->regionName,
            'city_name' => $this->cityName,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'time_zone' => $this->timeZone,
            'isp' => $this->isp,
            'asn' => $this->asn,
            'as_name' => $this->asName,
            'network_type' => $this->networkType,
            'network_type_label' => $this->networkTypeLabel,
        ];
    }
}
