<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\IpLocation;
use IpLocationNet\Response\IpVersion;
use IpLocationNet\Tests\Support\Fixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IpLocation::class)]
#[UsesClass(Payload::class)]
#[UsesClass(IpVersion::class)]
final class IpLocationTest extends TestCase
{
    public function testFromDocumentedPayload(): void
    {
        $location = IpLocation::fromPayload(Payload::fromJson(Fixture::api('ip-location')));

        self::assertSame('8.8.8.8', $location->getIp());
        self::assertNull($location->getIpNumber());
        self::assertSame(IpVersion::V4, $location->getIpVersion());
        self::assertSame('United States of America', $location->getCountryName());
        self::assertSame('US', $location->getCountryCode());
        self::assertSame('California', $location->getRegionName());
        self::assertSame('Mountain View', $location->getCityName());
        self::assertSame(37.4056, $location->getLatitude());
        self::assertSame(-122.0775, $location->getLongitude());
        self::assertSame('-08:00', $location->getTimeZone());
        self::assertSame('Google LLC', $location->getIsp());
        self::assertSame(15169, $location->getAsn());
        self::assertSame('Google LLC', $location->getAsName());
        self::assertSame('DCH', $location->getNetworkType());
        self::assertSame('(DCH) - Data Center', $location->getNetworkTypeLabel());
    }

    public function testJsonSerialize(): void
    {
        $location = IpLocation::fromPayload(Payload::fromJson(Fixture::api('ip-location')));

        self::assertSame([
            'ip' => '8.8.8.8',
            'ip_number' => null,
            'ip_version' => 4,
            'country_name' => 'United States of America',
            'country_code2' => 'US',
            'region_name' => 'California',
            'city_name' => 'Mountain View',
            'latitude' => 37.4056,
            'longitude' => -122.0775,
            'time_zone' => '-08:00',
            'isp' => 'Google LLC',
            'asn' => 15169,
            'as_name' => 'Google LLC',
            'network_type' => 'DCH',
            'network_type_label' => '(DCH) - Data Center',
        ], $location->jsonSerialize());
    }

    public function testUnresolvedFieldsAreNull(): void
    {
        $location = IpLocation::fromPayload(Payload::fromArray(['ip' => '10.0.0.1', 'ip_version' => 4, 'latitude' => '-', 'asn' => '-', 'city_name' => '-']));

        self::assertNull($location->getLatitude());
        self::assertNull($location->getAsn());
        self::assertNull($location->getCityName());
    }
}
