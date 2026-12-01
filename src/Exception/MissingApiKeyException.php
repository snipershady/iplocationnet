<?php

declare(strict_types=1);

namespace IpLocationNet\Exception;

use IpLocationNet\Endpoint;
use LogicException;

/**
 * The endpoint requires an API key but none was configured on the client.
 */
final class MissingApiKeyException extends LogicException implements IpLocationNetExceptionInterface
{
    public static function forEndpoint(Endpoint $endpoint): self
    {
        return new self(\sprintf('The "%s" endpoint requires an API key: pass it to the constructor or call setApiKey().', $endpoint->value));
    }
}
