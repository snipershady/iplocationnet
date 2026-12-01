<?php

declare(strict_types=1);

namespace IpLocationNet\Http;

use CurlHandle;
use IpLocationNet\Exception\InvalidArgumentException;
use IpLocationNet\Exception\TransportException;
use Override;

/**
 * Default transport based on ext-curl: no third-party dependency required.
 */
final readonly class CurlHttpClient implements HttpClientInterface
{
    public const string DEFAULT_USER_AGENT = 'snipershady-iplocationnet-php';

    /**
     * @param int              $connectTimeoutMs connection timeout in milliseconds (> 0)
     * @param int              $timeoutMs        whole request timeout in milliseconds (> 0)
     * @param non-empty-string $userAgent
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        private int $connectTimeoutMs = 10_000,
        private int $timeoutMs = 30_000,
        private string $userAgent = self::DEFAULT_USER_AGENT,
    ) {
        if ($connectTimeoutMs < 1 || $timeoutMs < 1) {
            throw new InvalidArgumentException('Timeouts must be positive integers (milliseconds).');
        }

        if ('' === trim($userAgent)) {
            throw new InvalidArgumentException('The User-Agent must not be empty.');
        }
    }

    #[Override]
    public function post(string $url, array $headers, string $body): HttpResponse
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $handle = curl_init();
        // curl_init() fails only when libcurl cannot allocate a handle (out of memory).
        $handle instanceof CurlHandle || throw new TransportException('Unable to initialize cURL.');

        curl_setopt_array($handle, [
            \CURLOPT_URL => $url,
            \CURLOPT_POST => true,
            \CURLOPT_POSTFIELDS => $body,
            \CURLOPT_HTTPHEADER => $headerLines,
            \CURLOPT_USERAGENT => $this->userAgent,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_FOLLOWLOCATION => false,
            \CURLOPT_PROTOCOLS => \CURLPROTO_HTTP | \CURLPROTO_HTTPS,
            \CURLOPT_CONNECTTIMEOUT_MS => $this->connectTimeoutMs,
            \CURLOPT_TIMEOUT_MS => $this->timeoutMs,
            \CURLOPT_ENCODING => '',
            \CURLOPT_SSL_VERIFYPEER => true,
            \CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $responseBody = curl_exec($handle);
        if (!\is_string($responseBody)) {
            throw new TransportException(\sprintf('HTTP request to "%s" failed: [%d] %s', $url, curl_errno($handle), curl_error($handle)));
        }

        return new HttpResponse(curl_getinfo($handle, \CURLINFO_RESPONSE_CODE), $responseBody);
    }
}
