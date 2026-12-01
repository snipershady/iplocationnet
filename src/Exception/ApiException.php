<?php

declare(strict_types=1);

namespace IpLocationNet\Exception;

use IpLocationNet\Endpoint;
use RuntimeException;

/**
 * The service processed the request and answered with an error "response_code".
 *
 * IPLocation.net always replies with HTTP 200: the outcome is carried by the
 * "response_code"/"response_message" fields of the body.
 */
abstract class ApiException extends RuntimeException implements IpLocationNetExceptionInterface
{
    final public function __construct(
        private readonly Endpoint $endpoint,
        private readonly int $responseCode,
        private readonly string $responseMessage,
    ) {
        parent::__construct(
            \sprintf('IPLocation.net "%s" failed with response code %d: %s', $endpoint->value, $responseCode, $responseMessage),
            $responseCode,
        );
    }

    public static function fromResponse(Endpoint $endpoint, int $responseCode, string $responseMessage): self
    {
        return match (true) {
            401 === $responseCode, 403 === $responseCode => new AuthenticationException($endpoint, $responseCode, $responseMessage),
            429 === $responseCode, 1 === preg_match('/\b(limit|quota|exceeded)\b/i', $responseMessage) => new QuotaExceededException($endpoint, $responseCode, $responseMessage),
            400 === $responseCode => new BadRequestException($endpoint, $responseCode, $responseMessage),
            default => new ApiErrorException($endpoint, $responseCode, $responseMessage),
        };
    }

    public function getEndpoint(): Endpoint
    {
        return $this->endpoint;
    }

    public function getResponseCode(): int
    {
        return $this->responseCode;
    }

    public function getResponseMessage(): string
    {
        return $this->responseMessage;
    }
}
