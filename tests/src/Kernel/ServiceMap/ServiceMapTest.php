<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Kernel\ServiceMap;

use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\helfi_api_base\ServiceMap\DTO\Address;
use Drupal\helfi_api_base\ServiceMap\ServiceMap;
use Drupal\helfi_api_base\ServiceMap\ServiceMapException;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\helfi_api_base\Traits\ApiTestTrait;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Tests linked events helper service.
 */
class ServiceMapTest extends KernelTestBase {

  use ProphecyTrait;
  use ApiTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'diff',
    'helfi_api_base',
  ];

  /**
   * Gets the SUT.
   *
   * @param \Prophecy\Prophecy\ObjectProphecy<\GuzzleHttp\ClientInterface> $client
   *   The client mock.
   * @param \Prophecy\Prophecy\ObjectProphecy<\Psr\Log\LoggerInterface> $logger
   *   The logger mock.
   *
   * @return \Drupal\helfi_api_base\ServiceMap\ServiceMap
   *   The SUT.
   */
  private function getSut(ObjectProphecy $client, ObjectProphecy $logger) : ServiceMap {
    $sut = new ServiceMap(
      $client->reveal(),
      $this->container->get(LanguageManagerInterface::class),
      $logger->reveal(),
    );
    return $sut;
  }

  /**
   * Tests search().
   */
  public function testSearch() : void {
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', 'search/', Argument::withEntry(RequestOptions::TIMEOUT, 5))
      ->shouldBeCalled()
      ->willReturn(new Response(body: json_encode([
        'results' => [
          [
            'name' => ['fi' => 'Kotikatu 1'],
            'location' => ['coordinates' => [24.9, 60.1], 'type' => 'Point'],
          ],
          // An address without a location is skipped.
          ['name' => ['fi' => 'Kotikatu 2']],
        ],
      ])));
    $logger = $this->prophesize(LoggerInterface::class);

    $addresses = $this->getSut($client, $logger)->search('Kotikatu', 10);

    $this->assertCount(1, $addresses);
    $this->assertInstanceOf(Address::class, $addresses[0]);
    $this->assertEquals('Kotikatu 1', $addresses[0]->streetName->getName('fi'));
    $this->assertEquals(24.9, $addresses[0]->location->lon);
    $this->assertEquals(60.1, $addresses[0]->location->lat);
    $this->assertEquals('Point', $addresses[0]->location->type);
  }

  /**
   * Tests that search() throws when the request fails.
   */
  public function testSearchException() : void {
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', Argument::any(), Argument::any())
      ->willReturn(new Response(body: ''));
    $logger = $this->prophesize(LoggerInterface::class);
    $logger->log(Argument::cetera())->shouldNotBeCalled();

    $this->expectException(ServiceMapException::class);
    $this->getSut($client, $logger)->search('123');
  }

  /**
   * Tests that the deprecated query() returns no results on failure.
   */
  #[IgnoreDeprecations]
  public function testQueryGuzzleException() : void {
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', Argument::any(), Argument::any())
      ->shouldBeCalled()
      ->willThrow(
        new ClientException(
          'Fail.',
          $this->prophesize(RequestInterface::class)->reveal(),
          new Response(400)
        )
      );
    $logger = $this->prophesize(LoggerInterface::class);
    $logger->log(LogLevel::ERROR, Argument::any(), Argument::any())->shouldBeCalled();

    $sut = $this->getSut($client, $logger);
    $this->assertEmpty($sut->query('123'));
  }

  /**
   * Tests that the connection errors, like timeouts, are not logged.
   */
  #[IgnoreDeprecations]
  public function testQueryConnectException() : void {
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', Argument::any(), Argument::any())
      ->shouldBeCalled()
      ->willThrow(
        new ConnectException(
          'cURL error 28: Operation timed out',
          $this->prophesize(RequestInterface::class)->reveal(),
        )
      );
    $logger = $this->prophesize(LoggerInterface::class);
    $logger->log(Argument::cetera())->shouldNotBeCalled();

    $sut = $this->getSut($client, $logger);
    $this->assertEmpty($sut->query('123'));
  }

  /**
   * Tests the deprecated getAddressData().
   */
  #[IgnoreDeprecations]
  public function testGetAddressData() : void {
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', Argument::any(), Argument::any())
      ->shouldBeCalled()
      ->willReturn(
        new Response(body: ''),
        new Response(body: json_encode([
          'results' => [
            [
              'name' => ['fi' => '123'],
              'location' => ['coordinates' => [123, 321], 'type' => 'Point'],
            ],
          ],
        ])),
      );
    $logger = $this->prophesize(LoggerInterface::class);
    $sut = $this->getSut($client, $logger);
    // The first request fails to an invalid response.
    $this->assertNull($sut->getAddressData('123'));
    $address = $sut->getAddressData('123');
    $this->assertInstanceOf(Address::class, $address);
    $this->assertEquals('123', $address->streetName->getName('fi'));
  }

  /**
   * Tests that Helsinki postal codes are collected from every page.
   */
  public function testGetPostalCodes() : void {
    $nextPage = 'https://example.com/next-page';
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', Argument::containingString('postal_code_area'), Argument::withKey(RequestOptions::QUERY))
      ->shouldBeCalledOnce()
      ->willReturn(new Response(body: (string) json_encode([
        'next' => $nextPage,
        'results' => [
          ['postal_code' => '00100', 'name' => NULL],
          ['postal_code' => NULL, 'name' => NULL],
        ],
      ])));
    $client->request('GET', $nextPage, Argument::not(Argument::withKey(RequestOptions::QUERY)))
      ->shouldBeCalledOnce()
      ->willReturn(new Response(body: (string) json_encode([
        'next' => NULL,
        'results' => [
          ['postal_code' => '00200', 'name' => NULL],
          ['postal_code' => '02100', 'name' => NULL],
        ],
      ])));
    $logger = $this->prophesize(LoggerInterface::class);

    $this->assertEquals(['00100', '00200'], $this->getSut($client, $logger)->getPostalCodes());
  }

  /**
   * Tests that a failed postal code request throws.
   */
  public function testGetPostalCodesException() : void {
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', Argument::any(), Argument::any())
      ->willThrow(new ConnectException('Fail.', $this->prophesize(RequestInterface::class)->reveal()));
    $logger = $this->prophesize(LoggerInterface::class);

    $this->expectException(ServiceMapException::class);
    $this->getSut($client, $logger)->getPostalCodes();
  }

}
