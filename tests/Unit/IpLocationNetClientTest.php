<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Unit;

use Closure;
use IpLocationNet\ApiKey;
use IpLocationNet\Endpoint;
use IpLocationNet\Exception\ApiException;
use IpLocationNet\Exception\AuthenticationException;
use IpLocationNet\Exception\BadRequestException;
use IpLocationNet\Exception\InvalidArgumentException;
use IpLocationNet\Exception\InvalidResponseException;
use IpLocationNet\Exception\MissingApiKeyException;
use IpLocationNet\Exception\TransportException;
use IpLocationNet\Http\CurlHttpClient;
use IpLocationNet\Http\HttpResponse;
use IpLocationNet\Internal\Payload;
use IpLocationNet\IpLocationNetClient;
use IpLocationNet\Response\IpCountry;
use IpLocationNet\Response\IpLocation;
use IpLocationNet\Response\IpVersion;
use IpLocationNet\Response\MacLookup;
use IpLocationNet\Response\ProxyCheck;
use IpLocationNet\Response\ProxyDetails;
use IpLocationNet\Response\ProxyList;
use IpLocationNet\Response\ProxyServer;
use IpLocationNet\Response\PublicIp;
use IpLocationNet\Response\SmtpValidation;
use IpLocationNet\Tests\Support\Fixture;
use IpLocationNet\Tests\Support\RecordingHttpClient;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IpLocationNetClient::class)]
#[UsesClass(ApiKey::class)]
#[UsesClass(Endpoint::class)]
#[UsesClass(ApiException::class)]
#[UsesClass(MissingApiKeyException::class)]
#[UsesClass(CurlHttpClient::class)]
#[UsesClass(HttpResponse::class)]
#[UsesClass(Payload::class)]
#[UsesClass(IpVersion::class)]
#[UsesClass(PublicIp::class)]
#[UsesClass(IpLocation::class)]
#[UsesClass(IpCountry::class)]
#[UsesClass(MacLookup::class)]
#[UsesClass(ProxyCheck::class)]
#[UsesClass(ProxyDetails::class)]
#[UsesClass(ProxyServer::class)]
#[UsesClass(ProxyList::class)]
#[UsesClass(SmtpValidation::class)]
final class IpLocationNetClientTest extends TestCase
{
    private const string KEY = 'ipl_test_key_1234567890';

    private RecordingHttpClient $http;

    #[Override]
    protected function setUp(): void
    {
        $this->http = new RecordingHttpClient();
    }

    public function testApiKeyCanBePassedToTheConstructor(): void
    {
        $client = new IpLocationNetClient(self::KEY, $this->http);

        self::assertTrue($client->hasApiKey());
    }

    public function testApiKeyObjectCanBePassedToTheConstructor(): void
    {
        $this->http->willReturn(Fixture::api('proxy-list'));
        $client = new IpLocationNetClient(new ApiKey(self::KEY), $this->http);

        $client->proxyList();

        self::assertSame('Bearer ' . self::KEY, $this->http->lastRequest()['headers']['Authorization'] ?? null);
    }

    public function testApiKeyCanBeSetWithTheSetter(): void
    {
        $client = new IpLocationNetClient(httpClient: $this->http);
        self::assertFalse($client->hasApiKey());

        self::assertSame($client, $client->setApiKey(self::KEY));
        self::assertTrue($client->hasApiKey());
    }

    public function testSetterReplacesThePreviousKey(): void
    {
        $this->http->willReturn(Fixture::api('proxy-list'));
        $client = new IpLocationNetClient('old-key', $this->http);

        $client->setApiKey(new ApiKey('new-key'))->proxyList();

        self::assertSame('Bearer new-key', $this->http->lastRequest()['headers']['Authorization'] ?? null);
    }

    public function testEmptyApiKeyIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new IpLocationNetClient('   ', $this->http);
    }

    public function testDefaultsToTheProductionBaseUrlAndCurlTransport(): void
    {
        $client = new IpLocationNetClient();

        self::assertSame('https://api.iplocation.net', $client->getBaseUrl());
        self::assertFalse($client->hasApiKey());
    }

    public function testBaseUrlTrailingSlashIsRemoved(): void
    {
        $this->http->willReturn(Fixture::api('get-ip'));
        $client = new IpLocationNetClient(httpClient: $this->http, baseUrl: 'http://localhost:8080/');

        $client->getIp();

        self::assertSame('http://localhost:8080/v2/get-ip', $this->http->lastRequest()['url']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidBaseUrls(): iterable
    {
        yield 'empty' => [''];
        yield 'not an url' => ['api.iplocation.net'];
        yield 'unsupported scheme' => ['ftp://api.iplocation.net'];
    }

    #[DataProvider('invalidBaseUrls')]
    public function testInvalidBaseUrlIsRejected(string $baseUrl): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid base URL');

        new IpLocationNetClient(httpClient: $this->http, baseUrl: $baseUrl);
    }

    public function testGetIp(): void
    {
        $this->http->willReturn(Fixture::api('get-ip'));

        $publicIp = new IpLocationNetClient(httpClient: $this->http)->getIp();

        self::assertSame('203.0.113.10', $publicIp->getIp());
        self::assertSame(IpVersion::V4, $publicIp->getIpVersion());
        self::assertSame([
            'url' => 'https://api.iplocation.net/v2/get-ip',
            'headers' => ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
            'body' => '{}',
        ], $this->http->lastRequest());
    }

    public function testKeyIsSentAlsoToEndpointsThatDoNotRequireIt(): void
    {
        $this->http->willReturn(Fixture::api('get-ip'));

        new IpLocationNetClient(self::KEY, $this->http)->getIp();

        self::assertSame('Bearer ' . self::KEY, $this->http->lastRequest()['headers']['Authorization'] ?? null);
    }

    public function testIpLocation(): void
    {
        $this->http->willReturn(Fixture::api('ip-location'));

        $location = new IpLocationNetClient(self::KEY, $this->http)->ipLocation(' 8.8.8.8 ');

        self::assertSame('Mountain View', $location->getCityName());
        self::assertSame('https://api.iplocation.net/v2/ip-location', $this->http->lastRequest()['url']);
        self::assertSame('{"ip":"8.8.8.8"}', $this->http->lastRequest()['body']);
    }

    public function testIpCountry(): void
    {
        $this->http->willReturn(Fixture::api('ip-country-v6'));

        $country = new IpLocationNetClient(httpClient: $this->http)->ipCountry('2001:4860:4860::8888');

        self::assertSame('US', $country->getCountryCode());
        self::assertSame(IpVersion::V6, $country->getIpVersion());
        self::assertSame('{"ip":"2001:4860:4860::8888"}', $this->http->lastRequest()['body']);
        self::assertArrayNotHasKey('Authorization', $this->http->lastRequest()['headers']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function macFormats(): iterable
    {
        yield 'colons' => ['00:00:00:12:34:56'];
        yield 'dashes' => ['00-00-00-12-34-56'];
        yield 'cisco dots' => ['0000.0012.3456'];
        yield 'bare lowercase' => [' 000000123456 '];
    }

    #[DataProvider('macFormats')]
    public function testMacLookupNormalizesTheAddress(string $mac): void
    {
        $this->http->willReturn(Fixture::api('mac-lookup'));

        $lookup = new IpLocationNetClient(httpClient: $this->http)->macLookup($mac);

        self::assertSame('Xerox', $lookup->getVendor());
        self::assertSame('{"mac":"00:00:00:12:34:56"}', $this->http->lastRequest()['body']);
    }

    public function testMacIsUppercased(): void
    {
        $this->http->willReturn(Fixture::api('mac-lookup'));

        new IpLocationNetClient(httpClient: $this->http)->macLookup('aa:bb:cc:dd:ee:ff');

        self::assertSame('{"mac":"AA:BB:CC:DD:EE:FF"}', $this->http->lastRequest()['body']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidMacs(): iterable
    {
        yield 'too short' => ['00:00:00:12:34'];
        yield 'not hex' => ['ZZ:00:00:12:34:56'];
        yield 'empty' => [''];
    }

    #[DataProvider('invalidMacs')]
    public function testInvalidMacIsRejectedWithoutCallingTheService(string $mac): void
    {
        try {
            new IpLocationNetClient(httpClient: $this->http)->macLookup($mac);
            self::fail('An InvalidArgumentException was expected.');
        } catch (InvalidArgumentException $invalidArgumentException) {
            self::assertStringContainsString('is not a valid MAC address', $invalidArgumentException->getMessage());
        }

        self::assertSame([], $this->http->requests());
    }

    public function testProxyCheck(): void
    {
        $this->http->willReturn(Fixture::api('proxy-check'));

        $check = new IpLocationNetClient(self::KEY, $this->http)->proxyCheck('139.59.51.139');

        self::assertTrue($check->isVpn());
        self::assertSame('https://api.iplocation.net/v2/proxy-check', $this->http->lastRequest()['url']);
        self::assertSame('{"ip":"139.59.51.139"}', $this->http->lastRequest()['body']);
    }

    public function testProxyListWithoutLimit(): void
    {
        $this->http->willReturn(Fixture::api('proxy-list'));

        $list = new IpLocationNetClient(self::KEY, $this->http)->proxyList();

        self::assertCount(2, $list);
        self::assertSame('{}', $this->http->lastRequest()['body']);
    }

    public function testProxyListWithLimit(): void
    {
        $this->http->willReturn(Fixture::api('proxy-list'));

        new IpLocationNetClient(self::KEY, $this->http)->proxyList(2);

        self::assertSame('{"limit":2}', $this->http->lastRequest()['body']);
    }

    public function testProxyListRejectsNonPositiveLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('0 given');

        // @phpstan-ignore argument.type (deliberately violating the positive-int contract)
        new IpLocationNetClient(self::KEY, $this->http)->proxyList(0);
    }

    public function testSmtpValidator(): void
    {
        $this->http->willReturn(Fixture::api('smtp-validator'));

        $validation = new IpLocationNetClient(self::KEY, $this->http)->smtpValidator(' john@example.com ');

        self::assertTrue($validation->isValid());
        self::assertSame('john@example.com', $validation->getEmail());
        self::assertSame('{"email":"john@example.com"}', $this->http->lastRequest()['body']);
    }

    public function testInvalidEmailIsRejectedWithoutCallingTheService(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"john@" is not a valid e-mail address.');

        new IpLocationNetClient(self::KEY, $this->http)->smtpValidator('john@');
    }

    /**
     * @return iterable<string, array{Closure(IpLocationNetClient): mixed}>
     */
    public static function ipOperations(): iterable
    {
        yield 'ip-location' => [static fn (IpLocationNetClient $client): IpLocation => $client->ipLocation('999.1.1.1')];
        yield 'ip-country' => [static fn (IpLocationNetClient $client): IpCountry => $client->ipCountry('not-an-ip')];
        yield 'proxy-check' => [static fn (IpLocationNetClient $client): ProxyCheck => $client->proxyCheck('')];
    }

    /**
     * @param Closure(IpLocationNetClient): mixed $operation
     */
    #[DataProvider('ipOperations')]
    public function testInvalidIpIsRejectedWithoutCallingTheService(Closure $operation): void
    {
        try {
            $operation(new IpLocationNetClient(self::KEY, $this->http));
            self::fail('An InvalidArgumentException was expected.');
        } catch (InvalidArgumentException $invalidArgumentException) {
            self::assertStringContainsString('is not a valid IPv4 or IPv6 address', $invalidArgumentException->getMessage());
        }

        self::assertSame([], $this->http->requests());
    }

    /**
     * @return iterable<string, array{Endpoint, Closure(IpLocationNetClient): mixed}>
     */
    public static function keyedOperations(): iterable
    {
        yield 'ip-location' => [Endpoint::IpLocation, static fn (IpLocationNetClient $client): IpLocation => $client->ipLocation('8.8.8.8')];
        yield 'proxy-check' => [Endpoint::ProxyCheck, static fn (IpLocationNetClient $client): ProxyCheck => $client->proxyCheck('8.8.8.8')];
        yield 'proxy-list' => [Endpoint::ProxyList, static fn (IpLocationNetClient $client): ProxyList => $client->proxyList()];
        yield 'smtp-validator' => [Endpoint::SmtpValidator, static fn (IpLocationNetClient $client): SmtpValidation => $client->smtpValidator('john@example.com')];
    }

    /**
     * @param Closure(IpLocationNetClient): mixed $operation
     */
    #[DataProvider('keyedOperations')]
    public function testEndpointsRequiringAKeyFailFastWithoutOne(Endpoint $endpoint, Closure $operation): void
    {
        try {
            $operation(new IpLocationNetClient(httpClient: $this->http));
            self::fail('A MissingApiKeyException was expected.');
        } catch (MissingApiKeyException $missingApiKeyException) {
            self::assertStringContainsString('"' . $endpoint->value . '"', $missingApiKeyException->getMessage());
        }

        self::assertSame([], $this->http->requests());
    }

    public function testErrorResponseCodeIsTurnedIntoAnApiException(): void
    {
        $this->http->willReturn(Fixture::api('error-invalid-key'));

        try {
            new IpLocationNetClient('wrong-key', $this->http)->ipLocation('8.8.8.8');
            self::fail('An AuthenticationException was expected.');
        } catch (AuthenticationException $authenticationException) {
            self::assertSame(401, $authenticationException->getResponseCode());
            self::assertSame('Please enter valid key', $authenticationException->getResponseMessage());
            self::assertSame(Endpoint::IpLocation, $authenticationException->getEndpoint());
        }
    }

    public function testBadRequestResponse(): void
    {
        $this->http->willReturn(Fixture::api('error-invalid-ip'));

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('Error: Invalid IP Address');

        new IpLocationNetClient(httpClient: $this->http)->ipCountry('8.8.8.8');
    }

    public function testErrorWithoutMessage(): void
    {
        $this->http->willReturn('{"response_code":500}');

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Unknown error');

        new IpLocationNetClient(httpClient: $this->http)->getIp();
    }

    public function testUnreadableBodyIsReportedWithTheHttpStatus(): void
    {
        $this->http->willReturn('<!DOCTYPE html><html></html>', 404);

        try {
            new IpLocationNetClient(httpClient: $this->http)->getIp();
            self::fail('An InvalidResponseException was expected.');
        } catch (InvalidResponseException $invalidResponseException) {
            self::assertSame('IPLocation.net "get-ip" answered HTTP 404 with an unreadable body.', $invalidResponseException->getMessage());
            self::assertInstanceOf(InvalidResponseException::class, $invalidResponseException->getPrevious());
        }
    }

    public function testMissingResponseCodeIsAnInvalidResponse(): void
    {
        $this->http->willReturn('{"ip":"203.0.113.10"}');

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('"response_code"');

        new IpLocationNetClient(httpClient: $this->http)->getIp();
    }

    public function testTransportFailuresPropagate(): void
    {
        $this->http->willThrow(new TransportException('connection refused'));

        $this->expectException(TransportException::class);

        new IpLocationNetClient(httpClient: $this->http)->getIp();
    }
}
