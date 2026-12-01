<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\ProxyServer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProxyServer::class)]
#[UsesClass(Payload::class)]
final class ProxyServerTest extends TestCase
{
    public function testFromPayload(): void
    {
        $proxy = ProxyServer::fromPayload(Payload::fromArray(['ip' => '139.59.51.139', 'country' => 'AU', 'city' => 'Mackay', 'port' => 80, 'type' => 'https', 'uptime' => '45.10']));

        self::assertSame('139.59.51.139', $proxy->getIp());
        self::assertSame(80, $proxy->getPort());
        self::assertSame('https', $proxy->getType());
        self::assertSame(45.1, $proxy->getUptime());
        self::assertSame('AU', $proxy->getCountryCode());
        self::assertSame('Mackay', $proxy->getCity());
        self::assertSame('139.59.51.139:80', $proxy->getAddress());
        self::assertSame(['ip' => '139.59.51.139', 'port' => 80, 'type' => 'https', 'uptime' => 45.1, 'country' => 'AU', 'city' => 'Mackay'], $proxy->jsonSerialize());
    }

    public function testIpv6AddressIsBracketed(): void
    {
        self::assertSame('[2001:db8::1]:3128', new ProxyServer('2001:db8::1', 3128, 'http', uptime: null)->getAddress());
    }
}
