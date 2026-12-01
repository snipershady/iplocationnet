<?php

declare(strict_types=1);

namespace IpLocationNet\Exception;

/**
 * The API key is missing, invalid or not allowed to use the endpoint (response code 401/403).
 */
final class AuthenticationException extends ApiException
{
}
