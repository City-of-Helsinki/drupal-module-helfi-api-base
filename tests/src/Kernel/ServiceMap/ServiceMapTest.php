<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Kernel\ServiceMap;

use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\helfi_api_base\ServiceMap\DTO\Address;
use Drupal\helfi_api_base\ServiceMap\DTO\Location;
use Drupal\helfi_api_base\ServiceMap\ServiceMap;
use Drupal\helfi_api_base\ServiceMap\ServiceMapException;
use Drupal\Tests\helfi_api_base\Kernel\KernelTestBase;
use Drupal\Tests\helfi_api_base\Traits\ApiTestTrait;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests linked events helper service.
 */
#[Group('helfi_api_base')]
#[RunTestsInSeparateProcesses]
class ServiceMapTest extends KernelTestBase {

  use ApiTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
  ];

  /**
   * Tests search().
   */
  public function testSearch() : void {
    $sut = $this->getSut([
      new Response(body: (string) json_encode([
        'results' => [
          [
            'name' => ['fi' => 'Kotikatu 1'],
            'location' => ['coordinates' => [24.9, 60.1], 'type' => 'Point'],
          ],
          // An address without a location is skipped.
          ['name' => ['fi' => 'Kotikatu 2']],
        ],
      ])),
    ]);

    $addresses = $sut->search('Kotikatu', 10);

    $this->assertCount(1, $addresses);
    $this->assertInstanceOf(Address::class, $addresses[0]);
    $this->assertEquals('Kotikatu 1', $addresses[0]->streetName->getName('fi'));
    $this->assertEquals(24.9, $addresses[0]->location->lon);
    $this->assertEquals(60.1, $addresses[0]->location->lat);
    $this->assertEquals('Point', $addresses[0]->location->type);
  }

  /**
   * Tests that Helsinki postal codes are collected from every page.
   */
  public function testGetPostalCodes() : void {
    $sut = $this->getSut([
      new Response(body: (string) json_encode([
        'next' => 'https://example.com/next-page',
        'results' => [
          ['postal_code' => '00100', 'name' => NULL],
          ['postal_code' => NULL, 'name' => NULL],
        ],
      ])),
      new Response(body: (string) json_encode([
        'next' => NULL,
        'results' => [
          ['postal_code' => '00200', 'name' => NULL],
          ['postal_code' => '02100', 'name' => NULL],
        ],
      ])),
    ]);

    $this->assertEquals(['00100', '00200'], $sut->getPostalCodes());
  }

  /**
   * Tests getDivisions().
   */
  public function testGetDivisions() : void {
    $sut = $this->getSut([
      new Response(body: (string) json_encode([
        'results' => [['id' => 1], ['id' => 2]],
      ])),
    ]);

    $this->assertEquals(
      [['id' => 1], ['id' => 2]],
      $sut->getDivisions(new Location(60.1, 24.9, 'Point'), ['statistical_district']),
    );
  }

  /**
   * Tests that getAllDivisions() yields divisions from every page.
   */
  public function testGetAllDivisions() : void {
    $sut = $this->getSut([
      new Response(body: (string) json_encode([
        'next' => 'https://example.com/next-page',
        'results' => [['id' => 1]],
      ])),
      new Response(body: (string) json_encode([
        'next' => NULL,
        'results' => [['id' => 2]],
      ])),
    ]);

    $this->assertEquals(
      [['id' => 1], ['id' => 2]],
      iterator_to_array($sut->getAllDivisions('statistical_district'), FALSE),
    );
  }

  /**
   * Tests that a failed request throws.
   *
   * @param string $method
   *   The method to call.
   * @param array<mixed> $arguments
   *   The method arguments.
   * @param string|\GuzzleHttp\Exception\GuzzleException $response
   *   The response body, or the exception the client throws.
   */
  #[DataProvider('exceptionProvider')]
  public function testException(string $method, array $arguments, string|GuzzleException $response) : void {
    $this->expectException(ServiceMapException::class);

    // The response is built here: a stream does not survive being passed
    // from the data provider to a separate process.
    $result = $this->getSut([
      is_string($response) ? new Response(body: $response) : $response,
    ])->$method(...$arguments);

    // Generators make the request only when iterated.
    if ($result instanceof \Generator) {
      iterator_to_array($result);
    }
  }

  /**
   * Data provider for testException().
   *
   * @return array<string, array{string, array<mixed>, string|\GuzzleHttp\Exception\GuzzleException}>
   *   The method, its arguments and the response body or exception.
   */
  public static function exceptionProvider() : array {
    $connectException = new ConnectException('Fail.', new Request('GET', 'test'));
    $location = new Location(60.1, 24.9, 'Point');

    return [
      'search' => ['search', ['Kotikatu'], $connectException],
      'getPostalCodes' => ['getPostalCodes', [], $connectException],
      'getDivisions' => ['getDivisions', [$location, ['statistical_district']], $connectException],
      'getAllDivisions' => ['getAllDivisions', ['statistical_district'], $connectException],
      'empty body' => ['search', ['Kotikatu'], ''],
      'invalid json' => ['search', ['Kotikatu'], 'nope'],
      'null' => ['search', ['Kotikatu'], 'null'],
    ];
  }

  /**
   * Gets the SUT.
   *
   * @param \Psr\Http\Message\ResponseInterface[]|\GuzzleHttp\Exception\GuzzleException[] $responses
   *   The mocked responses.
   */
  private function getSut(array $responses) : ServiceMap {
    return new ServiceMap(
      $this->createMockHttpClient($responses),
      $this->container->get(LanguageManagerInterface::class),
    );
  }

}
