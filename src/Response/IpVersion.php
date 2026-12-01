<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;

enum IpVersion: int
{
    case V4 = 4;
    case V6 = 6;

    /**
     * @internal
     *
     * @throws InvalidResponseException
     */
    public static function fromPayload(Payload $payload, string $key = 'ip_version'): self
    {
        $version = $payload->int($key);

        return self::tryFrom($version)
            ?? throw new InvalidResponseException(\sprintf('Unexpected API response: unknown IP version %d.', $version));
    }
}
