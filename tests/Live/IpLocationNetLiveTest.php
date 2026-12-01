<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Live;

use IpLocationNet\ApiKey;
use IpLocationNet\Endpoint;
use IpLocationNet\Exception\ApiErrorException;
use IpLocationNet\Exception\ApiException;
use IpLocationNet\Exception\AuthenticationException;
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
use IpLocationNet\Tests\Support\EnvLocal;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Talks to the real https://api.iplocation.net.
 *
 * ip-location, proxy-check and smtp-validator have a daily allowance of 10 requests:
 * each run consumes one of each. Run on demand only: composer test:live
 */
#[Group('live')]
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
final class IpLocationNetLiveTest extends TestCase
{
    private IpLocationNetClient $client;

    #[Override]
    protected function setUp(): void
    {
        $apiKey = EnvLocal::get('IPLOCATIONNET_API_KEY');
        if (null === $apiKey) {
            self::markTestSkipped('IPLOCATIONNET_API_KEY is not defined in .env.local');
        }

        $this->client = new IpLocationNetClient();
        $this->client->setApiKey($apiKey);
    }

    public function testGetIp(): void
    {
        self::assertNotFalse(filter_var($this->client->getIp()->getIp(), \FILTER_VALIDATE_IP));
    }

    public function testIpCountry(): void
    {
        $country = $this->client->ipCountry('8.8.8.8');

        self::assertSame('US', $country->getCountryCode());
        self::assertSame(IpVersion::V4, $country->getIpVersion());
    }

    public function testIpCountryIpv6(): void
    {
        self::assertSame(IpVersion::V6, $this->client->ipCountry('2001:4860:4860::8888')->getIpVersion());
    }

    public function testMacLookup(): void
    {
        $lookup = $this->client->macLookup('00:00:00:12:34:56');

        self::assertTrue($lookup->isFound());
        self::assertSame('Xerox', $lookup->getVendor());
    }

    public function testProxyList(): void
    {
        $list = $this->client->proxyList(3);

        self::assertGreaterThan(0, \count($list));
        self::assertLessThanOrEqual(3, \count($list));
    }

    public function testIpLocation(): void
    {
        $location = $this->client->ipLocation('8.8.8.8');

        self::assertSame('US', $location->getCountryCode());
        self::assertSame(15169, $location->getAsn());
    }

    public function testProxyCheck(): void
    {
        $check = $this->client->proxyCheck('8.8.8.8');

        self::assertSame('8.8.8.8', $check->getIp());
    }

    public function testSmtpValidator(): void
    {
        try {
            $validation = $this->client->smtpValidator('postmaster@gmail.com');
        } catch (ApiErrorException $apiErrorException) {
            if (503 === $apiErrorException->getResponseCode()) {
                self::markTestSkipped('Upstream SMTP validation is unavailable: ' . $apiErrorException->getResponseMessage());
            }

            throw $apiErrorException;
        }

        self::assertTrue($validation->hasMxRecords());
    }

    public function testInvalidKeyIsRejected(): void
    {
        $this->expectException(AuthenticationException::class);

        new IpLocationNetClient('ipl_invalid_key_for_tests')->proxyList(1);
    }
}
