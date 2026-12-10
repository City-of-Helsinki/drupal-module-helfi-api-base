<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Kernel\ServiceMap\Controller;

use Drupal\helfi_api_base\ServiceMap\Controller\AutocompleteController;
use Drupal\Tests\helfi_api_base\Kernel\KernelTestBase;
use Drupal\helfi_api_base\ServiceMap\ServiceMapException;
use Drupal\Tests\helfi_api_base\Traits\ApiTestTrait;
use Drupal\Tests\helfi_api_base\Traits\TestLoggerTrait;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Kernel test for AutocompleteController.
 */
#[RunTestsInSeparateProcesses]
#[Group('helfi_api_base')]
class AutocompleteControllerTest extends KernelTestBase {

  use ApiTestTrait;
  use TestLoggerTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp() : void {
    parent::setUp();
    $this->setUpMockLogger();
  }

  /**
   * Tests the addressSuggestions method.
   *
   * @see https://api.hel.fi/servicemap/v2/search/?format=json&municipality=helsinki&page_size=10&q=Kalev&type=address&language=en
   */
  public function testAddressSuggestions() : void {
    $results = [
      [
        'object_type' => 'address',
        'name' => ['fi' => 'Kalevankatu 1', 'sv' => 'Kalevagatan 1', 'en' => 'Kalevankatu 1'],
        'location' => ['type' => 'Point', 'coordinates' => [24.9398014, 60.1683424]],
      ],
      [
        'object_type' => 'address',
        'name' => ['fi' => 'Kalevankatu 2', 'sv' => 'Kalevagatan 2', 'en' => 'Kalevankatu 2'],
        'location' => ['type' => 'Point', 'coordinates' => [24.9405228, 60.1678491]],
      ],
    ];

    $this->setupMockHttpClient([
      new Response(200, body: json_encode(['results' => $results], JSON_THROW_ON_ERROR)),
    ]);

    $sut = AutocompleteController::create($this->container);

    $response = $sut->addressSuggestions(new Request(['q' => 'Kalev']));
    $this->assertSame([
      ['label' => 'Kalevankatu 1', 'value' => 'Kalevankatu 1'],
      ['label' => 'Kalevankatu 2', 'value' => 'Kalevankatu 2'],
    ], json_decode((string) $response->getContent(), TRUE));
  }

  /**
   * Tests that a missing or unsearchable query is rejected without a request.
   *
   * @param array<string, string> $query
   *   The request query.
   */
  #[DataProvider('invalidQueryProvider')]
  public function testInvalidQuery(array $query) : void {
    // The mock client throws if Servicemap is queried.
    $this->setupMockHttpClient([]);

    $response = AutocompleteController::create($this->container)
      ->addressSuggestions(new Request($query));

    $this->assertSame(400, $response->getStatusCode());
    $this->assertSame('[]', $response->getContent());
  }

  /**
   * Data provider for testInvalidQuery().
   *
   * @return array<string, array{array<string, string>}>
   *   The test data.
   */
  public static function invalidQueryProvider() : array {
    return [
      'missing' => [[]],
      'empty' => [['q' => '']],
      'only invalid characters' => [['q' => '!!??']],
      'only spaces' => [['q' => '   ']],
      'invalid utf-8' => [['q' => "\xff"]],
    ];
  }

  /**
   * Tests that errors yield no suggestions and only server errors log.
   */
  public function testRequestFailure() : void {
    $request = new GuzzleRequest('GET', 'search/');
    $this->setupMockHttpClient([
      new ConnectException('Timeout', $request),
      new ClientException('Client error', $request, new Response(400)),
      new ServerException('Server error', $request, new Response(500)),
    ]);
    $this->expectLogMessage('Server error', ServiceMapException::class);

    $sut = AutocompleteController::create($this->container);

    foreach (['connection error', 'client error', 'server error'] as $case) {
      $response = $sut->addressSuggestions(new Request(['q' => 'Kalev']));
      $this->assertSame('[]', $response->getContent(), $case);
    }
  }

}
