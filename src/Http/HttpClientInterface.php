<?php

declare(strict_types=1);

namespace IpLocationNet\Http;

use IpLocationNet\Exception\TransportException;

/**
 * Port towards the network: the client only needs to POST a JSON body.
 *
 * Implementations must return every HTTP response (whatever the status code)
 * and throw TransportException only when no response could be obtained.
 */
interface HttpClientInterface
{
    /**
     * @param non-empty-string      $url
     * @param array<string, string> $headers header name => value
     *
     * @throws TransportException
     */
    public function post(string $url, array $headers, string $body): HttpResponse;
}
