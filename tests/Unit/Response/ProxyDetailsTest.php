<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\ProxyDetails;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProxyDetails::class)]
#[UsesClass(Payload::class)]
final class ProxyDetailsTest extends TestCase
{
    public function testFromPayload(): void
    {
        $details = ProxyDetails::fromPayload(Payload::fromArray([
            'provider' => 'Example VPN',
            'fraud_score' => '68',
            'proxy_type' => 'VPN',
            'last_seen_days' => '1',
            'threat' => '',
            'is_proxy' => true,
            'is_vpn' => '1',
            'is_tor' => false,
        ]));

        self::assertTrue($details->isProxy());
        self::assertTrue($details->isVpn());
        self::assertFalse($details->isTor());
        self::assertTrue($details->isAnonymous());
        self::assertSame('Example VPN', $details->getProvider());
        self::assertSame(68, $details->getFraudScore());
        self::assertSame('VPN', $details->getProxyType());
        self::assertSame(1, $details->getLastSeenDays());
        self::assertNull($details->getThreat());
        self::assertSame([
            'is_proxy' => true,
            'is_vpn' => true,
            'is_tor' => false,
            'provider' => 'Example VPN',
            'fraud_score' => 68,
            'proxy_type' => 'VPN',
            'last_seen_days' => 1,
            'threat' => null,
        ], $details->jsonSerialize());
    }

    /**
     * @return iterable<string, array{bool, bool, bool, bool}>
     */
    public static function anonymity(): iterable
    {
        yield 'clean' => [false, false, false, false];
        yield 'proxy' => [true, false, false, true];
        yield 'vpn' => [false, true, false, true];
        yield 'tor' => [false, false, true, true];
    }

    #[DataProvider('anonymity')]
    public function testIsAnonymous(bool $proxy, bool $vpn, bool $tor, bool $expected): void
    {
        self::assertSame($expected, new ProxyDetails($proxy, $vpn, $tor)->isAnonymous());
    }
}
