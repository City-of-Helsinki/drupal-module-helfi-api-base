<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\ServiceMap;

use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\helfi_api_base\ServiceMap\DTO\Address;
use Drupal\helfi_api_base\ServiceMap\DTO\Location;
use Drupal\helfi_api_base\ServiceMap\DTO\StreetName;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;

/**
 * Class for interacting with Servicemap API.
 */
final class ServiceMap implements ServiceMapInterface {

  use AddressSanitizerTrait;
  use StringTranslationTrait;

  /**
   * API URL for querying data.
   */
  private const string API_URL = 'https://api.hel.fi/servicemap/v2/';

  /**
   * The request timeout in seconds.
   *
   * The address autocomplete makes a request on every keystroke, so a slow
   * API shouldn't tie up the PHP workers for long.
   */
  private const int TIMEOUT = 5;

  public function __construct(
    private readonly ClientInterface $client,
    private readonly LanguageManagerInterface $languageManager,
  ) {
  }

  /**
   * {@inheritdoc}
   */
  public function getPostalCodes(): array {
    $postalCodes = [];
    foreach ($this->getAllPages('postal_code_area/', ['page_size' => 100], self::TIMEOUT) as $result) {
      $postalCode = (string) ($result['postal_code'] ?? '');

      // Keep only Helsinki postal codes.
      if (str_starts_with($postalCode, '00')) {
        $postalCodes[] = $postalCode;
      }
    }

    return $postalCodes;
  }

  /**
   * {@inheritdoc}
   */
  public function getDivisions(Location $location, array $types, bool $geometry = FALSE, int $timeout = self::TIMEOUT): array {
    $query = [
      'type' => implode(',', $types),
      'lat' => $location->lat,
      'lon' => $location->lon,
    ];
    if ($geometry) {
      $query['geometry'] = 'true';
    }

    return $this->request('administrative_division/', [
      RequestOptions::QUERY => $query,
      RequestOptions::TIMEOUT => $timeout,
    ])['results'] ?? [];
  }

  /**
   * {@inheritdoc}
   */
  public function getAllDivisions(string $type, int $pageSize = 20, int $timeout = self::TIMEOUT): \Generator {
    return $this->getAllPages('administrative_division/', [
      'type' => $type,
      'page_size' => $pageSize,
    ], $timeout);
  }

  /**
   * {@inheritdoc}
   */
  public function search(string $address, int $limit = 1) : array {
    $query = trim((string) $this->sanitizeAddress($address));

    // Servicemap rejects an empty query.
    if ($query === '') {
      throw new ServiceMapException('The address has no searchable characters.');
    }

    $result = $this->request('search/', [
      RequestOptions::QUERY => [
        'format' => 'json',
        'municipality' => 'helsinki',
        'page_size' => $limit,
        'q' => $query,
        'type' => 'address',
        'language' => $this->languageManager->getCurrentLanguage()->getId(),
      ],
      RequestOptions::TIMEOUT => self::TIMEOUT,
    ]);

    $addresses = [];
    foreach ($result['results'] ?? [] as $row) {
      try {
        $addresses[] = new Address(
          StreetName::createFromArray((array) ($row['name'] ?? [])),
          Location::createFromArray((array) ($row['location'] ?? [])),
        );
      }
      // An address without a name or a location is skipped.
      catch (\InvalidArgumentException) {
      }
    }

    return $addresses;
  }

  /**
   * Gets the results of every page of a paginated endpoint.
   *
   * @param string $path
   *   The endpoint path, for example 'postal_code_area/'.
   * @param array<string, mixed> $query
   *   The query of the first page.
   * @param int $timeout
   *   The timeout of each request in seconds.
   *
   * @return \Generator<int, array<string, mixed>>
   *   The results from all pages. Pages are fetched as the results are
   *   iterated.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  private function getAllPages(string $path, array $query, int $timeout): \Generator {
    $url = $path;
    $options = [
      RequestOptions::QUERY => $query,
      RequestOptions::TIMEOUT => $timeout,
    ];

    do {
      $data = $this->request($url, $options);
      // Not 'yield from': each page's keys restart from zero.
      foreach ($data['results'] ?? [] as $result) {
        yield $result;
      }

      unset($options[RequestOptions::QUERY]);

      // The next page URL is absolute and holds the query.
      $url = $data['next'] ?? NULL;
    } while ($url);
  }

  /**
   * Makes a GET request and decodes the JSON response.
   *
   * @param string $url
   *   The endpoint path relative to the API URL, for example 'search/', or an
   *   absolute URL.
   * @param array<string, mixed> $options
   *   The request options.
   *
   * @return array<string, mixed>
   *   The decoded response.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  private function request(string $url, array $options): array {
    try {
      $response = $this->client->request('GET', $url, ['base_uri' => self::API_URL] + $options);
      $data = json_decode((string) $response->getBody(), TRUE, flags: JSON_THROW_ON_ERROR);
    }
    catch (GuzzleException | \JsonException $e) {
      throw new ServiceMapException($e->getMessage(), previous: $e);
    }

    if (!is_array($data)) {
      throw new ServiceMapException('Servicemap returned an unexpected response.');
    }

    return $data;
  }

}
