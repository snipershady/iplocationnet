<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\IpVersion;
use IpLocationNet\Response\PublicIp;
use IpLocationNet\Tests\Support\Fixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PublicIp::class)]
#[UsesClass(Payload::class)]
#[UsesClass(IpVersion::class)]
final class PublicIpTest extends TestCase
{
    public function testFromPayload(): void
    {
        $publicIp = PublicIp::fromPayload(Payload::fromJson(Fixture::api('get-ip')));

        self::assertSame('203.0.113.10', $publicIp->getIp());
        self::assertSame(IpVersion::V4, $publicIp->getIpVersion());
        self::assertSame('{"ip":"203.0.113.10","ip_version":4}', json_encode($publicIp, \JSON_THROW_ON_ERROR));
    }
}
