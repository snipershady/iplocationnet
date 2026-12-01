<?php

declare(strict_types=1);

namespace IpLocationNet\Http;

use IpLocationNet\Exception\TransportException;
use Override;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Adapter for any PSR-18 client (Symfony HttpClient, Guzzle, Buzz...).
 */
final readonly class Psr18HttpClient implements HttpClientInterface
{
    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    #[Override]
    public function post(string $url, array $headers, string $body): HttpResponse
    {
        $request = $this->requestFactory
            ->createRequest('POST', $url)
            ->withBody($this->streamFactory->createStream($body));

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $clientException) {
            throw new TransportException(\sprintf('HTTP request to "%s" failed: %s', $url, $clientException->getMessage()), 0, $clientException);
        }

        return new HttpResponse($response->getStatusCode(), (string) $response->getBody());
    }
}
