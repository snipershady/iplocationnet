<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit;

use IpLocationNet\ApiKey;
use IpLocationNet\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ApiKey::class)]
final class ApiKeyTest extends TestCase
{
    private const string SECRET = 'ipl_VeryLongSecretKey123456789kHM';

    public function testRevealReturnsTheTrimmedKey(): void
    {
        self::assertSame(self::SECRET, new ApiKey("  \t" . self::SECRET . "\n")->reveal());
    }

    public function testMask(): void
    {
        self::assertSame('ipl_****kHM', new ApiKey(self::SECRET)->mask());
        self::assertSame('********', new ApiKey('12345678')->mask());
    }

    public function testSecretIsHiddenFromDebugOutput(): void
    {
        $key = new ApiKey(self::SECRET);

        self::assertStringNotContainsString(self::SECRET, print_r($key, return: true));
        self::assertSame(['value' => 'ipl_****kHM'], $key->__debugInfo());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidKeys(): iterable
    {
        yield 'empty' => ['', 'must not be empty'];
        yield 'blank' => ["  \n", 'must not be empty'];
        yield 'inner space' => ['ipl abc', 'invalid characters'];
        yield 'header injection' => ["ipl\r\nX-Evil: 1", 'invalid characters'];
        yield 'non ascii' => ['ipl_è', 'invalid characters'];
    }

    #[DataProvider('invalidKeys')]
    public function testInvalidKeysAreRejected(string $key, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new ApiKey($key);
    }
}
