<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\ServiceMap;

use Drupal\helfi_api_base\ServiceMap\DTO\ParkingZone;
use Drupal\helfi_api_base\ServiceMap\DTO\Location;

/**
 * Resolves the resident parking zone for a geographic location.
 */
interface ResidentParkingZoneServiceInterface {

  /**
   * Gets the resident parking zone containing the given location.
   *
   * @param \Drupal\helfi_api_base\ServiceMap\DTO\Location $location
   *   The location to look up.
   *
   * @return \Drupal\helfi_api_base\ServiceMap\DTO\ParkingZone|null
   *   The parking zone, or NULL when the location has no resident parking zone.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  public function getParkingZone(Location $location): ?ParkingZone;

  /**
   * Gets the names of all resident parking zones.
   *
   * @return string[]
   *   The parking zone names in Finnish.
   *
   * @throws \Drupal\helfi_api_base\ServiceMap\ServiceMapException
   */
  public function getParkingZoneNames(): array;

}
