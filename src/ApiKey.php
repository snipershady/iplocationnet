<?php

declare(strict_types=1);

namespace IpLocationNet;

use IpLocationNet\Exception\InvalidArgumentException;
use SensitiveParameter;

/**
 * IPLocation.net API key.
 *
 * The secret never shows up in var_dump()/print_r()/debug output: use reveal() to read it.
 */
final readonly class ApiKey
{
    private string $value;

    /**
     * @throws InvalidArgumentException when the key is empty or contains whitespace/control characters
     */
    public function __construct(#[SensitiveParameter] string $value)
    {
        $value = trim($value);
        if ('' === $value) {
            throw new InvalidArgumentException('The API key must not be empty.');
        }

        if (1 !== preg_match('/^[\x21-\x7E]+$/D', $value)) {
            throw new InvalidArgumentException('The API key contains invalid characters.');
        }

        $this->value = $value;
    }

    /**
     * @return array{value: string}
     */
    public function __debugInfo(): array
    {
        return ['value' => $this->mask()];
    }

    public function reveal(): string
    {
        return $this->value;
    }

    /**
     * Masked representation, safe for logs: "ipl_****kHM".
     */
    public function mask(): string
    {
        $length = \strlen($this->value);
        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return substr($this->value, 0, 4) . '****' . substr($this->value, -3);
    }
}
