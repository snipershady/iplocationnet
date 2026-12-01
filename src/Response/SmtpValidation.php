<?php

declare(strict_types=1);

namespace IpLocationNet\Response;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use JsonSerializable;
use Override;

/**
 * Result of /v2/smtp-validator (requires an API key, daily quota).
 */
final readonly class SmtpValidation implements JsonSerializable
{
    /**
     * @param array<string, int> $mxRecords mail exchanger host => priority
     */
    public function __construct(
        private string $email,
        private bool $valid,
        private array $mxRecords,
    ) {
    }

    /**
     * @internal
     *
     * @param string $email the validated address (the service does not echo it back)
     *
     * @throws InvalidResponseException
     */
    public static function fromPayload(Payload $payload, string $email): self
    {
        return new self($email, $payload->bool('valid'), $payload->intMap('mx_records'));
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Whether the mailbox was accepted by the SMTP server.
     */
    public function isValid(): bool
    {
        return $this->valid;
    }

    /**
     * @return array<string, int> mail exchanger host => priority, lowest (preferred) first
     */
    public function getMxRecords(): array
    {
        $records = $this->mxRecords;
        asort($records);

        return $records;
    }

    public function hasMxRecords(): bool
    {
        return [] !== $this->mxRecords;
    }

    /**
     * @return array{email: string, valid: bool, mx_records: array<string, int>}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return ['email' => $this->email, 'valid' => $this->valid, 'mx_records' => $this->getMxRecords()];
    }
}
