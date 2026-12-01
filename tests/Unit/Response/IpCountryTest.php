<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\IpCountry;
use IpLocationNet\Response\IpVersion;
use IpLocationNet\Tests\Support\Fixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IpCountry::class)]
#[UsesClass(Payload::class)]
#[UsesClass(IpVersion::class)]
final class IpCountryTest extends TestCase
{
    public function testFromPayload(): void
    {
        $country = IpCountry::fromPayload(Payload::fromJson(Fixture::api('ip-country')));

        self::assertSame('8.8.8.8', $country->getIp());
        self::assertSame('134744072', $country->getIpNumber());
        self::assertSame(IpVersion::V4, $country->getIpVersion());
        self::assertSame('United States of America', $country->getCountryName());
        self::assertSame('US', $country->getCountryCode());
        self::assertSame('Google LLC', $country->getIsp());
        self::assertSame([
            'ip' => '8.8.8.8',
            'ip_number' => '134744072',
            'ip_version' => 4,
            'country_name' => 'United States of America',
            'country_code2' => 'US',
            'isp' => 'Google LLC',
        ], $country->jsonSerialize());
    }

    public function testPrivateAddressHasNoCountry(): void
    {
        $country = IpCountry::fromPayload(Payload::fromJson(Fixture::api('ip-country-private')));

        self::assertNull($country->getCountryName());
        self::assertNull($country->getCountryCode());
        self::assertSame('Private IP Address LAN', $country->getIsp());
    }
}
