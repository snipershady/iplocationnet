<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit\Internal;

use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Internal\Payload;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Payload::class)]
final class PayloadTest extends TestCase
{
    public function testFromJsonAcceptsAnObject(): void
    {
        self::assertTrue(Payload::fromJson('{"a":1}')->has('a'));
        self::assertFalse(Payload::fromJson('{}')->has('a'));
        self::assertFalse(Payload::fromJson('{"a":null}')->has('a'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidJson(): iterable
    {
        yield 'html' => ['<html>', 'is not valid JSON'];
        yield 'empty' => ['', 'is not valid JSON'];
        yield 'list' => ['[1,2]', 'is not a JSON object'];
        yield 'scalar' => ['"ok"', 'is not a JSON object'];
        yield 'long' => [str_repeat('x', 200), str_repeat('x', 120) . '...'];
    }

    #[DataProvider('invalidJson')]
    public function testFromJsonRejectsNonObjects(string $json, string $message): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage($message);

        Payload::fromJson($json);
    }

    public function testString(): void
    {
        $payload = Payload::fromArray(['s' => 'text', 'i' => 4, 'f' => 1.5, 't' => true, 'n' => false, 'e' => '']);

        self::assertSame('text', $payload->string('s'));
        self::assertSame('4', $payload->string('i'));
        self::assertSame('1.5', $payload->string('f'));
        self::assertSame('1', $payload->string('t'));
        self::assertSame('0', $payload->string('n'));
        self::assertSame('', $payload->string('e'));
    }

    public function testStringRequiresTheField(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('Unexpected API response: field "missing" is missing.');

        Payload::fromArray([])->string('missing');
    }

    public function testStringRejectsNonScalars(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('field "a" is not a scalar');

        Payload::fromArray(['a' => ['x']])->string('a');
    }

    public function testNullableStringTreatsEmptyMarkersAsNull(): void
    {
        $payload = Payload::fromArray(['empty' => '', 'dash' => '-', 'spaced' => ' - ', 'value' => 'US']);

        self::assertNull($payload->nullableString('missing'));
        self::assertNull($payload->nullableString('empty'));
        self::assertNull($payload->nullableString('dash'));
        self::assertNull($payload->nullableString('spaced'));
        self::assertSame('US', $payload->nullableString('value'));
    }

    public function testInt(): void
    {
        $payload = Payload::fromArray(['int' => 200, 'string' => '200', 'padded' => ' 15169 ', 'negative' => '-8', 'zero' => '0']);

        self::assertSame(200, $payload->int('int'));
        self::assertSame(200, $payload->int('string'));
        self::assertSame(15169, $payload->int('padded'));
        self::assertSame(-8, $payload->int('negative'));
        self::assertSame(0, $payload->int('zero'));
    }

    public function testIntRequiresTheField(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('field "response_code" is not an integer');

        Payload::fromArray([])->int('response_code');
    }

    public function testNullableInt(): void
    {
        $payload = Payload::fromArray(['missing_marker' => '-', 'text' => 'n/a', 'value' => '68']);

        self::assertNull($payload->nullableInt('absent'));
        self::assertNull($payload->nullableInt('missing_marker'));
        self::assertNull($payload->nullableInt('text'));
        self::assertSame(68, $payload->nullableInt('value'));
    }

    public function testNullableIntRejectsDecimals(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('field "port" is not an integer');

        Payload::fromArray(['port' => '80.5'])->nullableInt('port');
    }

    public function testNullableFloat(): void
    {
        $payload = Payload::fromArray(['lat' => '37.4056', 'lng' => -122.0775, 'int' => 3, 'text' => 'abc', 'empty' => '']);

        self::assertSame(37.4056, $payload->nullableFloat('lat'));
        self::assertSame(-122.0775, $payload->nullableFloat('lng'));
        self::assertSame(3.0, $payload->nullableFloat('int'));
        self::assertNull($payload->nullableFloat('text'));
        self::assertNull($payload->nullableFloat('empty'));
        self::assertNull($payload->nullableFloat('absent'));
    }

    /**
     * @return iterable<string, array{mixed, bool}>
     */
    public static function booleans(): iterable
    {
        yield 'true' => [true, true];
        yield 'false' => [false, false];
        yield 'int 1' => [1, true];
        yield 'int 0' => [0, false];
        yield 'string 1' => ['1', true];
        yield 'string 0' => ['0', false];
        yield 'string true' => ['true', true];
        yield 'string no' => ['no', false];
        yield 'empty string' => ['', false];
        yield 'null' => [null, false];
    }

    #[DataProvider('booleans')]
    public function testBool(mixed $value, bool $expected): void
    {
        self::assertSame($expected, Payload::fromArray(['flag' => $value])->bool('flag'));
    }

    public function testMissingBoolIsFalse(): void
    {
        self::assertFalse(Payload::fromArray([])->bool('flag'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidBooleans(): iterable
    {
        yield 'other string' => ['maybe'];
        yield 'other int' => [2];
        yield 'float' => [1.0];
        yield 'array' => [[true]];
    }

    #[DataProvider('invalidBooleans')]
    public function testBoolRejectsAmbiguousValues(mixed $value): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('field "flag" is not a boolean');

        Payload::fromArray(['flag' => $value])->bool('flag');
    }

    public function testObject(): void
    {
        $payload = Payload::fromArray(['obj' => ['a' => 'b'], 'list' => ['a'], 'empty' => [], 'string' => '']);

        self::assertSame('b', $payload->object('obj')?->string('a'));
        self::assertNull($payload->object('list'));
        self::assertNull($payload->object('empty'));
        self::assertNull($payload->object('string'));
        self::assertNull($payload->object('absent'));
    }

    public function testObjectList(): void
    {
        $payload = Payload::fromArray(['items' => [['id' => 1], ['id' => 2]], 'empty' => []]);

        $items = $payload->objectList('items');

        self::assertCount(2, $items);
        self::assertSame(2, $items[1]->int('id'));
        self::assertSame([], $payload->objectList('empty'));
        self::assertSame([], $payload->objectList('absent'));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidLists(): iterable
    {
        yield 'string' => ['0', 'is not a list'];
        yield 'map' => [['a' => ['id' => 1]], 'is not a list'];
        yield 'scalar items' => [[1, 2], 'contains an element that is not an object'];
    }

    #[DataProvider('invalidLists')]
    public function testObjectListRejectsOtherShapes(mixed $value, string $message): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage($message);

        Payload::fromArray(['items' => $value])->objectList('items');
    }

    public function testIntMap(): void
    {
        $payload = Payload::fromArray(['mx' => ['mail.example.com' => 10, 'mx2.example.com' => '20']]);

        self::assertSame(['mail.example.com' => 10, 'mx2.example.com' => 20], $payload->intMap('mx'));
        self::assertSame([], $payload->intMap('absent'));
    }

    public function testIntMapRejectsScalars(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('field "mx" is not an object');

        Payload::fromArray(['mx' => 'mail.example.com'])->intMap('mx');
    }

    public function testIntMapRejectsNonIntegerValues(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('field "mail.example.com" is not an integer');

        Payload::fromArray(['mx' => ['mail.example.com' => 'high']])->intMap('mx');
    }
}
