<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\IpVersion;
use IpLocationNet\Response\ProxyCheck;
use IpLocationNet\Response\ProxyDetails;
use IpLocationNet\Response\ProxyServer;
use IpLocationNet\Tests\Support\Fixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProxyCheck::class)]
#[UsesClass(Payload::class)]
#[UsesClass(IpVersion::class)]
#[UsesClass(ProxyDetails::class)]
#[UsesClass(ProxyServer::class)]
final class ProxyCheckTest extends TestCase
{
    public function testListedProxy(): void
    {
        $check = ProxyCheck::fromPayload(Payload::fromJson(Fixture::api('proxy-check')));

        self::assertSame('139.59.51.139', $check->getIp());
        self::assertSame(IpVersion::V4, $check->getIpVersion());
        self::assertTrue($check->isListed());
        self::assertTrue($check->isProxy());
        self::assertTrue($check->isVpn());
        self::assertFalse($check->isTor());
        self::assertTrue($check->isAnonymous());
        self::assertSame('Example VPN', $check->getDetails()->getProvider());
        $proxy = $check->getProxy();
        self::assertInstanceOf(ProxyServer::class, $proxy);
        self::assertSame(99.2, $proxy->getUptime());
        self::assertSame('139.59.51.139:80', $proxy->getAddress());
    }

    public function testCleanAddressUsesTopLevelFields(): void
    {
        $check = ProxyCheck::fromPayload(Payload::fromJson(Fixture::api('proxy-check-clean')));

        self::assertFalse($check->isListed());
        self::assertFalse($check->isAnonymous());
        self::assertNull($check->getProxy());
        self::assertSame(0, $check->getDetails()->getFraudScore());
    }

    public function testListedButNotFlaggedIsStillAnonymous(): void
    {
        $check = new ProxyCheck('1.2.3.4', IpVersion::V4, listed: true, details: new ProxyDetails(isProxy: false, isVpn: false, isTor: false));

        self::assertTrue($check->isAnonymous());
    }

    public function testJsonSerialize(): void
    {
        $check = ProxyCheck::fromPayload(Payload::fromJson(Fixture::api('proxy-check')));

        self::assertSame([
            'ip' => '139.59.51.139',
            'ip_version' => 4,
            'result' => true,
            'proxy' => ['ip' => '139.59.51.139', 'port' => 80, 'type' => 'https', 'uptime' => 99.2, 'country' => null, 'city' => null],
            'proxy_details' => [
                'is_proxy' => true,
                'is_vpn' => true,
                'is_tor' => false,
                'provider' => 'Example VPN',
                'fraud_score' => 68,
                'proxy_type' => 'VPN',
                'last_seen_days' => 1,
                'threat' => null,
            ],
        ], $check->jsonSerialize());
    }
}
