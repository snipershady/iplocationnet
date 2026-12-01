<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Support;

use RuntimeException;

/**
 * Recorded API v2 responses (tests/Fixtures/api).
 */
final class Fixture
{
    public static function api(string $name): string
    {
        $contents = file_get_contents(__DIR__ . '/../Fixtures/api/' . $name . '.json');
        if (false === $contents) {
            throw new RuntimeException(\sprintf('Fixture "%s" not found.', $name));
        }

        return $contents;
    }
}
