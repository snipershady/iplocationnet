<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Support;

/**
 * Reads variables for the live suite: real environment first, then the git-ignored .env.local file.
 */
final class EnvLocal
{
    public static function get(string $name): ?string
    {
        $value = getenv($name);
        if (\is_string($value) && '' !== trim($value)) {
            return trim($value);
        }

        $file = __DIR__ . '/../../.env.local';
        if (!is_file($file)) {
            return null;
        }

        $lines = file($file, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES);
        foreach (false === $lines ? [] : $lines as $line) {
            if (1 === preg_match('/^\s*' . preg_quote($name, '/') . '\s*=\s*(["\']?)(.*)\1\s*$/', $line, $matches) && '' !== $matches[2]) {
                return $matches[2];
            }
        }

        return null;
    }
}
