<?php

declare(strict_types=1);

namespace IpLocationNet\Internal;

use IpLocationNet\Exception\InvalidResponseException;

/**
 * Typed, lenient reader over a decoded API v2 JSON object.
 *
 * The service is inconsistent with scalar types (e.g. "response_code" is
 * sometimes 200 and sometimes "200"): this class normalizes them and turns
 * any truly unexpected shape into an InvalidResponseException.
 *
 * @internal
 */
final readonly class Payload
{
    /** Values the service uses for "no data". */
    private const array EMPTY_MARKERS = ['', '-'];

    /**
     * @param array<array-key, mixed> $data
     */
    private function __construct(private array $data)
    {
    }

    /**
     * @throws InvalidResponseException
     */
    public static function fromJson(string $json): self
    {
        if (!json_validate($json)) {
            throw new InvalidResponseException(\sprintf('The response is not valid JSON: "%s".', self::excerpt($json)));
        }

        $data = json_decode($json, associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        if (!\is_array($data) || ([] !== $data && array_is_list($data))) {
            throw new InvalidResponseException(\sprintf('The response is not a JSON object: "%s".', self::excerpt($json)));
        }

        return new self($data);
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function has(string $key): bool
    {
        return \array_key_exists($key, $this->data) && null !== $this->data[$key];
    }

    /**
     * @throws InvalidResponseException when the field is missing or not a scalar
     */
    public function string(string $key): string
    {
        return $this->nullableScalar($key) ?? throw $this->error($key, 'is missing');
    }

    /**
     * Returns null for missing fields and for the "no data" markers "" and "-".
     *
     * @throws InvalidResponseException when the field is not a scalar
     */
    public function nullableString(string $key): ?string
    {
        $value = $this->nullableScalar($key);

        return null === $value || \in_array(trim($value), self::EMPTY_MARKERS, strict: true) ? null : $value;
    }

    /**
     * @throws InvalidResponseException when the field is missing or not an integer
     */
    public function int(string $key): int
    {
        return $this->nullableInt($key) ?? throw $this->error($key, 'is not an integer');
    }

    /**
     * @throws InvalidResponseException when the field holds a non-integer number
     */
    public function nullableInt(string $key): ?int
    {
        $value = $this->nullableString($key);
        if (null === $value) {
            return null;
        }

        $int = filter_var(trim($value), \FILTER_VALIDATE_INT);
        if (\is_int($int)) {
            return $int;
        }

        if (is_numeric($value)) {
            throw $this->error($key, 'is not an integer');
        }

        return null;
    }

    /**
     * @throws InvalidResponseException when the field is not a scalar
     */
    public function nullableFloat(string $key): ?float
    {
        $value = $this->nullableString($key);

        return null !== $value && is_numeric(trim($value)) ? (float) trim($value) : null;
    }

    /**
     * Accepts true/false, 1/0, "1"/"0", "true"/"false", "yes"/"no"; missing or empty means false.
     *
     * @throws InvalidResponseException when the value cannot be read as a boolean
     */
    public function bool(string $key): bool
    {
        $value = $this->data[$key] ?? false;
        if (\is_bool($value)) {
            return $value;
        }

        if (\is_int($value) || \is_string($value)) {
            $bool = filter_var($value, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE);
            if (\is_bool($bool)) {
                return $bool;
            }
        }

        throw $this->error($key, 'is not a boolean');
    }

    /**
     * Nested JSON object, or null when the field is missing/empty/not an object.
     */
    public function object(string $key): ?self
    {
        $value = $this->data[$key] ?? null;

        return \is_array($value) && [] !== $value && !array_is_list($value) ? new self($value) : null;
    }

    /**
     * @throws InvalidResponseException when the field is not a list of objects
     *
     * @return list<self>
     */
    public function objectList(string $key): array
    {
        $value = $this->data[$key] ?? [];
        if (!\is_array($value) || !array_is_list($value)) {
            throw $this->error($key, 'is not a list');
        }

        $list = [];
        foreach ($value as $item) {
            if (!\is_array($item)) {
                throw $this->error($key, 'contains an element that is not an object');
            }

            $list[] = new self($item);
        }

        return $list;
    }

    /**
     * JSON object of string keys to integers, e.g. {"mx.example.com": 10}.
     *
     * @throws InvalidResponseException
     *
     * @return array<string, int>
     */
    public function intMap(string $key): array
    {
        $value = $this->data[$key] ?? [];
        if (!\is_array($value)) {
            throw $this->error($key, 'is not an object');
        }

        $map = [];
        foreach (array_keys($value) as $name) {
            $map[(string) $name] = self::fromArray($value)->int((string) $name);
        }

        return $map;
    }

    /**
     * @throws InvalidResponseException when the field is not a scalar
     */
    private function nullableScalar(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return match (true) {
            null === $value => null,
            \is_string($value) => $value,
            \is_int($value), \is_float($value) => (string) $value,
            \is_bool($value) => $value ? '1' : '0',
            default => throw $this->error($key, 'is not a scalar'),
        };
    }

    private function error(string $key, string $problem): InvalidResponseException
    {
        return new InvalidResponseException(\sprintf('Unexpected API response: field "%s" %s.', $key, $problem));
    }

    private static function excerpt(string $body): string
    {
        $body = trim($body);

        return \strlen($body) > 120 ? substr($body, 0, 120) . '...' : $body;
    }
}
