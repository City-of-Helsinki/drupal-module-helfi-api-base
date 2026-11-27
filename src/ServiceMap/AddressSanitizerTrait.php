<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\ServiceMap;

/**
 * Address sanitizer.
 */
trait AddressSanitizerTrait {

  /**
   * Sanitizes the given address.
   *
   * @param string $address
   *   The address.
   *
   * @return string|null
   *   The sanitized address.
   */
  public function sanitizeAddress(string $address) : ?string {
    // ServiceMap API only allows letters, numbers, spaces and .,'+-&|.
    // \p{L} - Unicode letters (a-z, A-Z, ä, ö, å, etc.)
    // \p{N} - Unicode numbers (0-9).
    return preg_replace("/[^\p{L}\p{N} .,'+\-&|]/u", '', $address);
  }

}
