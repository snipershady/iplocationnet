<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\ProxyList;
use IpLocationNet\Response\ProxyServer;
use IpLocationNet\Tests\Support\Fixture;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProxyList::class)]
#[UsesClass(Payload::class)]
#[UsesClass(ProxyServer::class)]
final class ProxyListTest extends TestCase
{
    private ProxyList $list;

    #[Override]
    protected function setUp(): void
    {
        $this->list = ProxyList::fromPayload(Payload::fromJson(Fixture::api('proxy-list')));
    }

    public function testCollection(): void
    {
        self::assertCount(2, $this->list);
        self::assertFalse($this->list->isEmpty());
        self::assertSame('81.255.13.197', ($this->list->all()[0] ?? null)?->getIp());

        $ips = [];
        foreach ($this->list as $proxy) {
            $ips[] = $proxy->getIp();
        }

        self::assertSame(['81.255.13.197', '139.59.51.139'], $ips);
    }

    public function testFilterByType(): void
    {
        $https = $this->list->filterByType('HTTPS');

        self::assertCount(1, $https);
        self::assertSame('139.59.51.139', ($https->all()[0] ?? null)?->getIp());
        self::assertTrue($this->list->filterByType('socks5')->isEmpty());
    }

    public function testFilterByCountry(): void
    {
        $french = $this->list->filterByCountry('fr');

        self::assertCount(1, $french);
        self::assertSame('Rennes', ($french->all()[0] ?? null)?->getCity());
    }

    public function testJsonSerialize(): void
    {
        self::assertSame([
            ['ip' => '81.255.13.197', 'port' => 8080, 'type' => 'http', 'uptime' => 96.3, 'country' => 'FR', 'city' => 'Rennes'],
            ['ip' => '139.59.51.139', 'port' => 80, 'type' => 'https', 'uptime' => 45.1, 'country' => 'AU', 'city' => 'Mackay'],
        ], $this->list->jsonSerialize());
    }

    public function testEmptyList(): void
    {
        self::assertTrue(ProxyList::fromPayload(Payload::fromArray(['result' => []]))->isEmpty());
    }
}
