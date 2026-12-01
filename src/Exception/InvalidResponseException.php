<?php

declare(strict_types=1);

namespace IpLocationNet\Exception;

use RuntimeException;

/**
 * The service answered with something that is not a well-formed API v2 payload.
 */
final class InvalidResponseException extends RuntimeException implements IpLocationNetExceptionInterface
{
}
