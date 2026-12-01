<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * Result of /v2/mac-lookup (OUI vendor of a MAC address).
 */
final readonly class MacLookup implements JsonSerializable
{
    public function __construct(
        private string $mac,
        private bool $found,
        private ?string $vendor,
        private ?string $company,
        private ?string $rangeStart,
        private ?string $rangeEnd,
    ) {
    }

    /**
     * @internal
     *
     * @throws InvalidResponseException
     */
    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('mac'),
            $payload->bool('result'),
            $payload->nullableString('vendor'),
            $payload->nullableString('company'),
            $payload->nullableString('start'),
            $payload->nullableString('end'),
        );
    }

    public function getMac(): string
    {
        return $this->mac;
    }

    /**
     * Whether the address belongs to a registered vendor block.
     */
    public function isFound(): bool
    {
        return $this->found;
    }

    public function getVendor(): ?string
    {
        return $this->vendor;
    }

    public function getCompany(): ?string
    {
        return $this->company;
    }

    /**
     * First address of the vendor block, 12 hex digits.
     */
    public function getRangeStart(): ?string
    {
        return $this->rangeStart;
    }

    /**
     * Last address of the vendor block, 12 hex digits.
     */
    public function getRangeEnd(): ?string
    {
        return $this->rangeEnd;
    }

    /**
     * @return array{mac: string, result: bool, vendor: ?string, company: ?string, start: ?string, end: ?string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'mac' => $this->mac,
            'result' => $this->found,
            'vendor' => $this->vendor,
            'company' => $this->company,
            'start' => $this->rangeStart,
            'end' => $this->rangeEnd,
        ];
    }
}
