<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Integration;

use IpLocationNet\ApiKey;
use IpLocationNet\Endpoint;
use IpLocationNet\Exception\ApiException;
use IpLocationNet\Exception\AuthenticationException;
use IpLocationNet\Exception\InvalidResponseException;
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
use IpLocationNet\Tests\Support\LocalServer;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end: client + real cURL transport against a local fake of the service.
 */
#[CoversClass(IpLocationNetClient::class)]
#[UsesClass(ApiKey::class)]
#[UsesClass(Endpoint::class)]
#[UsesClass(ApiException::class)]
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
    private static string $baseUrl;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        self::$baseUrl = LocalServer::start();
    }

    public function testEveryEndpointThroughCurl(): void
    {
        $client = new IpLocationNetClient(baseUrl: self::$baseUrl);
        $client->setApiKey('test-key');

        self::assertSame('203.0.113.10', $client->getIp()->getIp());
        self::assertSame('Mountain View', $client->ipLocation('8.8.8.8')->getCityName());
        self::assertSame('US', $client->ipCountry('8.8.8.8')->getCountryCode());
        self::assertSame('Xerox', $client->macLookup('00:00:00:12:34:56')->getVendor());
        self::assertTrue($client->proxyCheck('139.59.51.139')->isVpn());
        self::assertCount(2, $client->proxyList(2));
        self::assertTrue($client->smtpValidator('john@example.com')->isValid());
    }

    public function testWrongKeyIsAnAuthenticationError(): void
    {
        $this->expectException(AuthenticationException::class);

        new IpLocationNetClient('wrong-key', baseUrl: self::$baseUrl)->ipLocation('8.8.8.8');
    }

    public function testHtmlPageIsAnInvalidResponse(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('answered HTTP 404 with an unreadable body');

        new IpLocationNetClient(baseUrl: self::$baseUrl . '/html')->getIp();
    }
}
