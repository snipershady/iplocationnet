<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use ArrayIterator;
use Countable;
use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use IteratorAggregate;
use JsonSerializable;
use Override;

/**
 * Result of /v2/proxy-list.
 *
 * @implements IteratorAggregate<int, ProxyServer>
 */
final readonly class ProxyList implements IteratorAggregate, Countable, JsonSerializable
{
    /**
     * @param list<ProxyServer> $proxies
     */
    public function __construct(private array $proxies)
    {
    }

    /**
     * @internal
     *
     * @throws InvalidResponseException
     */
    public static function fromPayload(Payload $payload): self
    {
        return new self(array_map(ProxyServer::fromPayload(...), $payload->objectList('result')));
    }

    /**
     * @return list<ProxyServer>
     */
    public function all(): array
    {
        return $this->proxies;
    }

    /**
     * @param string $type e.g. "http", "https"
     */
    public function filterByType(string $type): self
    {
        return new self(array_values(array_filter(
            $this->proxies,
            static fn (ProxyServer $proxy): bool => 0 === strcasecmp($proxy->getType(), $type),
        )));
    }

    /**
     * @param string $countryCode ISO 3166-1 alpha-2 code
     */
    public function filterByCountry(string $countryCode): self
    {
        return new self(array_values(array_filter(
            $this->proxies,
            static fn (ProxyServer $proxy): bool => 0 === strcasecmp((string) $proxy->getCountryCode(), $countryCode),
        )));
    }

    /**
     * @return ArrayIterator<int, ProxyServer>
     */
    #[Override]
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->proxies);
    }

    #[Override]
    public function count(): int
    {
        return \count($this->proxies);
    }

    public function isEmpty(): bool
    {
        return [] === $this->proxies;
    }

    /**
     * @return list<array{ip: string, port: int, type: string, uptime: ?float, country: ?string, city: ?string}>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return array_map(static fn (ProxyServer $proxy): array => $proxy->jsonSerialize(), $this->proxies);
    }
}
