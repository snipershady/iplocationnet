<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Support;

use IpLocationNet\Http\HttpClientInterface;
use IpLocationNet\Http\HttpResponse;
use LogicException;
use Override;
use Throwable;

/**
 * Fake transport: records every request and replays queued responses.
 */
final class RecordingHttpClient implements HttpClientInterface
{
    /** @var list<array{url: string, headers: array<string, string>, body: string}> */
    private array $requests = [];

    /** @var list<HttpResponse|Throwable> */
    private array $queue = [];

    public function willReturn(string $body, int $statusCode = 200): self
    {
        $this->queue[] = new HttpResponse($statusCode, $body);

        return $this;
    }

    public function willThrow(Throwable $throwable): self
    {
        $this->queue[] = $throwable;

        return $this;
    }

    #[Override]
    public function post(string $url, array $headers, string $body): HttpResponse
    {
        $this->requests[] = ['url' => $url, 'headers' => $headers, 'body' => $body];

        $next = array_shift($this->queue) ?? throw new LogicException('No response queued for ' . $url);
        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next;
    }

    /**
     * @return list<array{url: string, headers: array<string, string>, body: string}>
     */
    public function requests(): array
    {
        return $this->requests;
    }

    /**
     * @return array{url: string, headers: array<string, string>, body: string}
     */
    public function lastRequest(): array
    {
        $requests = $this->requests;
        $last = end($requests);

        return false !== $last ? $last : throw new LogicException('No request sent.');
    }
}
