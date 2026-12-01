<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\MacLookup;
use IpLocationNet\Tests\Support\Fixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MacLookup::class)]
#[UsesClass(Payload::class)]
final class MacLookupTest extends TestCase
{
    public function testFromPayload(): void
    {
        $lookup = MacLookup::fromPayload(Payload::fromJson(Fixture::api('mac-lookup')));

        self::assertSame('00:00:00:12:34:56', $lookup->getMac());
        self::assertTrue($lookup->isFound());
        self::assertSame('Xerox', $lookup->getVendor());
        self::assertSame('Xerox Corporation', $lookup->getCompany());
        self::assertSame('000000000000', $lookup->getRangeStart());
        self::assertSame('000000FFFFFF', $lookup->getRangeEnd());
        self::assertSame([
            'mac' => '00:00:00:12:34:56',
            'result' => true,
            'vendor' => 'Xerox',
            'company' => 'Xerox Corporation',
            'start' => '000000000000',
            'end' => '000000FFFFFF',
        ], $lookup->jsonSerialize());
    }

    public function testUnknownVendor(): void
    {
        $lookup = MacLookup::fromPayload(Payload::fromArray(['mac' => 'FE:FF:FF:FF:FF:FF', 'vendor' => '', 'result' => '0']));

        self::assertFalse($lookup->isFound());
        self::assertNull($lookup->getVendor());
    }
}
