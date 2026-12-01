<?php

declare(strict_types=1);

namespace IpLocationNet\Exception;

/**
 * An argument was rejected locally, before any HTTP request was sent (no quota is consumed).
 */
final class InvalidArgumentException extends \InvalidArgumentException implements IpLocationNetExceptionInterface
{
}
