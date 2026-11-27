<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\ServiceMap;

use Drupal\helfi_api_base\ServiceMap\DTO\Address;
use Drupal\helfi_api_base\ServiceMap\DTO\Location;

/**
 * Interface for ServiceMap implementations.
 */
interface ServiceMapInterface {

  /**
   * Searches Helsinki addresses.
   *
   * @param string $address
   *   The address to search for.
   * @param int $limit
   *   The maximum number of results.
   *
   * @return \Drupal\helfi_api_base\ServiceMap\DTO\Address[]
   *   The matching addresses, best match first.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  public function search(string $address, int $limit = 1): array;

  /**
   * Gets the best matching address.
   *
   * @param string $address
   *   The address.
   *
   * @return \Drupal\helfi_api_base\ServiceMap\DTO\Address|null
   *   The address, or NULL when nothing matches or the request fails.
   *
   * @deprecated Use ::search() instead.
   */
  public function getAddressData(string $address): ?Address;

  /**
   * Queries location data based on address.
   *
   * @param string $address
   *   Address to query against.
   * @param int $page_size
   *   Maximum number of results.
   *
   * @return \Drupal\helfi_api_base\ServiceMap\DTO\Address[]
   *   Array of results.
   *
   * @deprecated Use ::search() instead.
   */
  public function query(string $address, int $page_size = 1): array;

  /**
   * Gets all Helsinki postal codes.
   *
   * @return string[]
   *   The postal codes.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  public function getPostalCodes(): array;

  /**
   * Gets the administrative divisions containing the given location.
   *
   * @param \Drupal\helfi_api_base\ServiceMap\DTO\Location $location
   *   The location, in WGS84.
   * @param string[] $types
   *   The division types, for example 'district'.
   * @param bool $geometry
   *   Whether to include the division boundaries.
   * @param int $timeout
   *   The request timeout in seconds.
   *
   * @return array<int, array<string, mixed>>
   *   The division rows.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  public function getDivisions(Location $location, array $types, bool $geometry = FALSE, int $timeout = 5): array;

  /**
   * Gets every administrative division of the given type.
   *
   * @param string $type
   *   The division type.
   * @param int $pageSize
   *   The number of divisions per request.
   * @param int $timeout
   *   The timeout of each request in seconds.
   *
   * @return \Generator<int, array<string, mixed>>
   *   The division rows from all pages. Pages are fetched as the rows are
   *   iterated, so a failing request throws during the iteration.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  public function getAllDivisions(string $type, int $pageSize = 20, int $timeout = 5): \Generator;

}
