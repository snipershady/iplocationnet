<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\IpVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IpVersion::class)]
#[UsesClass(Payload::class)]
final class IpVersionTest extends TestCase
{
    public function testReadsIntegerAndStringVersions(): void
    {
        self::assertSame(IpVersion::V4, IpVersion::fromPayload(Payload::fromArray(['ip_version' => 4])));
        self::assertSame(IpVersion::V6, IpVersion::fromPayload(Payload::fromArray(['v' => '6']), 'v'));
    }

    public function testUnknownVersionIsRejected(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('unknown IP version 5');

        IpVersion::fromPayload(Payload::fromArray(['ip_version' => '5']));
    }
}
