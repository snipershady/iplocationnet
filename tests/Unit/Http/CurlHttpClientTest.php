<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Http;

use IpLocationNet\Exception\InvalidArgumentException;
use IpLocationNet\Http\CurlHttpClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlHttpClient::class)]
final class CurlHttpClientTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, string, string}>
     */
    public static function invalidOptions(): iterable
    {
        yield 'zero connect timeout' => [0, 1000, 'agent', 'Timeouts must be positive'];
        yield 'negative timeout' => [1000, -1, 'agent', 'Timeouts must be positive'];
        yield 'blank user agent' => [1000, 1000, ' ', 'User-Agent must not be empty'];
    }

    #[DataProvider('invalidOptions')]
    public function testInvalidOptionsAreRejected(int $connectTimeoutMs, int $timeoutMs, string $userAgent, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        // @phpstan-ignore argument.type (deliberately violating the non-empty-string contract)
        new CurlHttpClient($connectTimeoutMs, $timeoutMs, $userAgent);
    }
}
