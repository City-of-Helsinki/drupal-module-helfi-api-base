<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Unit\ServiceMap;

use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\helfi_api_base\ServiceMap\DTO\Location;
use Drupal\helfi_api_base\ServiceMap\ServiceMap;
use Drupal\helfi_api_base\ServiceMap\ServiceMapException;
use Drupal\Tests\helfi_api_base\Traits\ApiTestTrait;
use Drupal\Tests\UnitTestCase;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\NullLogger;

/**
 * Tests the Servicemap administrative division lookups.
 */
#[CoversClass(ServiceMap::class)]
#[Group('helfi_api_base')]
class AdministrativeDivisionTest extends UnitTestCase {

  use ApiTestTrait;

  /**
   * Tests that a failing request throws.
   */
  public function testRequestFailure(): void {
    $sut = $this->createServiceMap($this->createMockHttpClient([new Response(500)]));

    $this->expectException(ServiceMapException::class);
    $sut->getDivisions(new Location(60.1684819, 24.9516176, 'Point'), ['statistical_district']);
  }

  /**
   * Tests the query sent for a location lookup.
   */
  public function testGetDivisionsQuery(): void {
    $history = [];
    $sut = $this->createServiceMap($this->createMockHistoryMiddlewareHttpClient($history, [
      new Response(200, body: '{"results": []}'),
      new Response(200, body: '{"results": []}'),
    ]));
    $location = new Location(60.18, 24.94, 'Point');

    $sut->getDivisions($location, ['sub_district', 'statistical_district']);
    $sut->getDivisions($location, ['resident_parking_zone'], geometry: TRUE);

    $uri = $history[0]['request']->getUri();
    $this->assertSame('https://api.hel.fi/servicemap/v2/administrative_division/', (string) $uri->withQuery(''));
    parse_str($uri->getQuery(), $query);
    $this->assertSame(['type' => 'sub_district,statistical_district', 'lat' => '60.18', 'lon' => '24.94'], $query);
    parse_str($history[1]['request']->getUri()->getQuery(), $query);
    $this->assertSame('true', $query['geometry']);
  }

  /**
   * Tests that every page is fetched.
   */
  public function testGetAllDivisions(): void {
    $nextPage = 'https://example.com/next-page';
    $history = [];
    $sut = $this->createServiceMap($this->createMockHistoryMiddlewareHttpClient($history, [
      new Response(200, body: json_encode(['next' => $nextPage, 'results' => [['id' => 1]]], JSON_THROW_ON_ERROR)),
      new Response(200, body: json_encode(['next' => NULL, 'results' => [['id' => 2]]], JSON_THROW_ON_ERROR)),
    ]));

    $this->assertSame([['id' => 1], ['id' => 2]], iterator_to_array($sut->getAllDivisions('resident_parking_zone')));
    $this->assertCount(2, $history);
    $this->assertStringContainsString('type=resident_parking_zone', $history[0]['request']->getUri()->getQuery());
    $this->assertSame($nextPage, (string) $history[1]['request']->getUri(), 'The next page is requested with its own query.');
  }

  /**
   * Tests that an invalid response throws.
   */
  #[DataProvider('invalidResponseProvider')]
  public function testInvalidResponse(string $body): void {
    $sut = $this->createServiceMap($this->createMockHttpClient([new Response(200, body: $body)]));

    $this->expectException(ServiceMapException::class);
    $sut->getDivisions(new Location(60.18, 24.94, 'Point'), ['statistical_district']);
  }

  /**
   * Data provider for testInvalidResponse().
   *
   * @return array<string, array{string}>
   *   The response bodies.
   */
  public static function invalidResponseProvider(): array {
    return [
      'invalid json' => ['nope'],
      'empty' => [''],
      'null' => ['null'],
      'scalar' => ['123'],
    ];
  }

  /**
   * Creates the service with the given HTTP client.
   *
   * @param \GuzzleHttp\ClientInterface $client
   *   The HTTP client.
   *
   * @return \Drupal\helfi_api_base\ServiceMap\ServiceMap
   *   The service.
   */
  private function createServiceMap(ClientInterface $client): ServiceMap {
    return new ServiceMap($client, $this->createMock(LanguageManagerInterface::class), new NullLogger());
  }

}
