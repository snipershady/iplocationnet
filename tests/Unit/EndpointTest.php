<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit;

use IpLocationNet\Endpoint;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Endpoint::class)]
final class EndpointTest extends TestCase
{
    /**
     * @return iterable<string, array{Endpoint, string, bool, bool}>
     */
    public static function endpoints(): iterable
    {
        yield 'get-ip' => [Endpoint::GetIp, '/v2/get-ip', false, false];
        yield 'ip-location' => [Endpoint::IpLocation, '/v2/ip-location', true, true];
        yield 'ip-country' => [Endpoint::IpCountry, '/v2/ip-country', false, false];
        yield 'mac-lookup' => [Endpoint::MacLookup, '/v2/mac-lookup', false, false];
        yield 'proxy-check' => [Endpoint::ProxyCheck, '/v2/proxy-check', true, true];
        yield 'proxy-list' => [Endpoint::ProxyList, '/v2/proxy-list', true, false];
        yield 'smtp-validator' => [Endpoint::SmtpValidator, '/v2/smtp-validator', true, true];
    }

    #[DataProvider('endpoints')]
    public function testEndpointMetadata(Endpoint $endpoint, string $path, bool $requiresApiKey, bool $hasDailyQuota): void
    {
        self::assertSame($path, $endpoint->path());
        self::assertSame($requiresApiKey, $endpoint->requiresApiKey());
        self::assertSame($hasDailyQuota, $endpoint->hasDailyQuota());
    }

    public function testEveryEndpointIsCovered(): void
    {
        self::assertCount(\count(Endpoint::cases()), iterator_to_array(self::endpoints()));
    }
}
