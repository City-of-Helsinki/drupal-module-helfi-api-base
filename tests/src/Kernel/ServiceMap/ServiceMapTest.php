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
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\RequestOptions;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Psr\Http\Message\RequestInterface;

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
   *
   * @return \Drupal\helfi_api_base\ServiceMap\ServiceMap
   *   The SUT.
   */
  private function getSut(ObjectProphecy $client) : ServiceMap {
    $sut = new ServiceMap(
      $client->reveal(),
      $this->container->get(LanguageManagerInterface::class),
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
      ->willReturn(new Response(body: (string) json_encode([
        'results' => [
          [
            'name' => ['fi' => 'Kotikatu 1'],
            'location' => ['coordinates' => [24.9, 60.1], 'type' => 'Point'],
          ],
          // An address without a location is skipped.
          ['name' => ['fi' => 'Kotikatu 2']],
        ],
      ])));

    $addresses = $this->getSut($client)->search('Kotikatu', 10);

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

    $this->expectException(ServiceMapException::class);
    $this->getSut($client)->search('123');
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

    $this->assertEquals(['00100', '00200'], $this->getSut($client)->getPostalCodes());
  }

  /**
   * Tests that a failed postal code request throws.
   */
  public function testGetPostalCodesException() : void {
    $client = $this->prophesize(ClientInterface::class);
    $client->request('GET', Argument::any(), Argument::any())
      ->willThrow(new ConnectException('Fail.', $this->prophesize(RequestInterface::class)->reveal()));

    $this->expectException(ServiceMapException::class);
    $this->getSut($client)->getPostalCodes();
  }

}
