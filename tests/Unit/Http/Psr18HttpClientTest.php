<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Http;

use IpLocationNet\Exception\TransportException;
use IpLocationNet\Http\HttpResponse;
use IpLocationNet\Http\Psr18HttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

#[CoversClass(Psr18HttpClient::class)]
#[UsesClass(HttpResponse::class)]
final class Psr18HttpClientTest extends TestCase
{
    public function testSendsAJsonPostAndReturnsTheResponse(): void
    {
        $psrClient = new class implements ClientInterface {
            public ?RequestInterface $request = null;

            #[Override]
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return new Response(201, [], '{"ok":true}');
            }
        };
        $factory = new Psr17Factory();

        $response = new Psr18HttpClient($psrClient, $factory, $factory)->post(
            'https://api.iplocation.net/v2/get-ip',
            ['Content-Type' => 'application/json', 'Authorization' => 'Bearer k'],
            '{"ip":"8.8.8.8"}',
        );

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('{"ok":true}', $response->getBody());
        self::assertNotNull($psrClient->request);
        self::assertSame('POST', $psrClient->request->getMethod());
        self::assertSame('https://api.iplocation.net/v2/get-ip', (string) $psrClient->request->getUri());
        self::assertSame('application/json', $psrClient->request->getHeaderLine('Content-Type'));
        self::assertSame('Bearer k', $psrClient->request->getHeaderLine('Authorization'));
        self::assertSame('{"ip":"8.8.8.8"}', (string) $psrClient->request->getBody());
    }

    public function testClientExceptionsBecomeTransportExceptions(): void
    {
        $failure = new class('DNS failure') extends RuntimeException implements ClientExceptionInterface {
        };
        $psrClient = new readonly class($failure) implements ClientInterface {
            public function __construct(private ClientExceptionInterface $failure)
            {
            }

            #[Override]
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                throw $this->failure;
            }
        };
        $factory = new Psr17Factory();

        try {
            new Psr18HttpClient($psrClient, $factory, $factory)->post('https://example.test/v2/get-ip', [], '{}');
            self::fail('A TransportException was expected.');
        } catch (TransportException $transportException) {
            self::assertSame('HTTP request to "https://example.test/v2/get-ip" failed: DNS failure', $transportException->getMessage());
            self::assertSame($failure, $transportException->getPrevious());
        }
    }
}
