<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Integration;

use IpLocationNet\Exception\TransportException;
use IpLocationNet\Http\CurlHttpClient;
use IpLocationNet\Http\HttpResponse;
use IpLocationNet\Tests\Support\LocalServer;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlHttpClient::class)]
#[UsesClass(HttpResponse::class)]
final class CurlHttpClientTest extends TestCase
{
    private static string $baseUrl;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        self::$baseUrl = LocalServer::start();
    }

    public function testPostsBodyAndHeaders(): void
    {
        $response = new CurlHttpClient(userAgent: 'test-agent/1.0')->post(
            self::$baseUrl . '/echo',
            ['Content-Type' => 'application/json', 'Authorization' => 'Bearer secret'],
            '{"ip":"8.8.8.8"}',
        );

        self::assertSame(200, $response->getStatusCode());

        $echo = json_decode($response->getBody(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($echo);
        self::assertSame('POST', $echo['method'] ?? null);
        self::assertSame('{"ip":"8.8.8.8"}', $echo['body'] ?? null);
        self::assertIsArray($echo['headers'] ?? null);
        self::assertSame('application/json', $echo['headers']['content-type'] ?? null);
        self::assertSame('Bearer secret', $echo['headers']['authorization'] ?? null);
        self::assertSame('test-agent/1.0', $echo['headers']['user-agent'] ?? null);
    }

    public function testErrorStatusesAreReturnedNotThrown(): void
    {
        $response = new CurlHttpClient()->post(self::$baseUrl . '/status/503', [], '{}');

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('{}', $response->getBody());
    }

    public function testTimeoutRaisesTransportException(): void
    {
        $this->expectException(TransportException::class);
        $this->expectExceptionMessageMatches('/^HTTP request to ".+\/sleep" failed: \[28\] /');

        new CurlHttpClient(timeoutMs: 300)->post(self::$baseUrl . '/sleep', [], '{}');
    }

    public function testConnectionFailureRaisesTransportException(): void
    {
        $this->expectException(TransportException::class);

        // Port 9 (discard) on loopback: nothing listens there.
        new CurlHttpClient(connectTimeoutMs: 500)->post('http://127.0.0.1:9/', [], '{}');
    }

    public function testNonHttpProtocolsAreRefused(): void
    {
        $this->expectException(TransportException::class);

        new CurlHttpClient()->post('file:///etc/hostname', [], '{}');
    }
}
