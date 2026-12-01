<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Exception;

use IpLocationNet\Endpoint;
use IpLocationNet\Exception\ApiErrorException;
use IpLocationNet\Exception\ApiException;
use IpLocationNet\Exception\AuthenticationException;
use IpLocationNet\Exception\BadRequestException;
use IpLocationNet\Exception\MissingApiKeyException;
use IpLocationNet\Exception\QuotaExceededException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ApiException::class)]
#[CoversClass(MissingApiKeyException::class)]
#[UsesClass(Endpoint::class)]
final class ApiExceptionTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string, class-string<ApiException>}>
     */
    public static function responses(): iterable
    {
        yield '401' => [401, 'Please enter valid key', AuthenticationException::class];
        yield '403' => [403, 'Forbidden', AuthenticationException::class];
        yield '429' => [429, 'Too many requests', QuotaExceededException::class];
        yield 'limit message' => [402, 'Daily limit reached', QuotaExceededException::class];
        yield 'quota message' => [400, 'Quota exceeded for this key', QuotaExceededException::class];
        yield '400' => [400, 'Error: Invalid IP Address', BadRequestException::class];
        yield '500' => [500, 'Internal error', ApiErrorException::class];
        yield 'unlimited is not a quota error' => [500, 'Unlimited plan misconfigured', ApiErrorException::class];
    }

    /**
     * @param class-string<ApiException> $expectedClass
     */
    #[DataProvider('responses')]
    public function testResponseCodesAreMappedToSpecificExceptions(int $code, string $message, string $expectedClass): void
    {
        $exception = ApiException::fromResponse(Endpoint::ProxyCheck, $code, $message);

        self::assertInstanceOf($expectedClass, $exception);
        self::assertSame(Endpoint::ProxyCheck, $exception->getEndpoint());
        self::assertSame($code, $exception->getResponseCode());
        self::assertSame($code, $exception->getCode());
        self::assertSame($message, $exception->getResponseMessage());
        self::assertSame(\sprintf('IPLocation.net "proxy-check" failed with response code %d: %s', $code, $message), $exception->getMessage());
    }

    public function testMissingApiKeyMessageNamesTheEndpoint(): void
    {
        $exception = MissingApiKeyException::forEndpoint(Endpoint::SmtpValidator);
        self::assertSame('The "smtp-validator" endpoint requires an API key: pass it to the constructor or call setApiKey().', $exception->getMessage());
    }
}
