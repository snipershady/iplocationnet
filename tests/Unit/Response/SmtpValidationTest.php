<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Response;

use IpLocationNet\Internal\Payload;
use IpLocationNet\Response\SmtpValidation;
use IpLocationNet\Tests\Support\Fixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SmtpValidation::class)]
#[UsesClass(Payload::class)]
final class SmtpValidationTest extends TestCase
{
    public function testFromPayload(): void
    {
        $validation = SmtpValidation::fromPayload(Payload::fromJson(Fixture::api('smtp-validator')), 'john@example.com');

        self::assertSame('john@example.com', $validation->getEmail());
        self::assertTrue($validation->isValid());
        self::assertTrue($validation->hasMxRecords());
        self::assertSame(['mail.example.com' => 10, 'mail2.example.com' => 20], $validation->getMxRecords());
        self::assertSame([
            'email' => 'john@example.com',
            'valid' => true,
            'mx_records' => ['mail.example.com' => 10, 'mail2.example.com' => 20],
        ], $validation->jsonSerialize());
    }

    public function testInvalidMailboxWithoutMx(): void
    {
        $validation = SmtpValidation::fromPayload(Payload::fromArray(['valid' => 0, 'mx_records' => []]), 'nobody@invalid.test');

        self::assertFalse($validation->isValid());
        self::assertFalse($validation->hasMxRecords());
    }
}
