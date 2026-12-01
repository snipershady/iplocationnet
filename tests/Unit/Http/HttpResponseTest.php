<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Http;

use IpLocationNet\Http\HttpResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HttpResponse::class)]
final class HttpResponseTest extends TestCase
{
    public function testAccessors(): void
    {
        $response = new HttpResponse(404, '{}');

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('{}', $response->getBody());
    }
}
