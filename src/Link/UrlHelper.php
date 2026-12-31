<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\Link;

use Drupal\Component\Utility\UrlHelper as CoreUrlHelper;
use Drupal\Core\Url;

/**
 * Helper class for dealing with URLs.
 */
final class UrlHelper {

  /**
   * Parses the embedded url.
   *
   * @param string $value
   *   The url.
   * @param bool $matchRoute
   *   Whether to match local paths to a route. This is expensive, but required
   *   to convert the path to its current alias, for example. Set to FALSE if
   *   the path should be used as is.
   *
   * @return \Drupal\Core\Url
   *   The URL.
   */
  public static function parse(string $value, bool $matchRoute = TRUE) : Url {
    if (!$matchRoute && str_starts_with($value, '/') && !str_starts_with($value, '//')) {
      $parts = CoreUrlHelper::parse($value);

      // The path is encoded again when the URL is rendered.
      return Url::fromUri('base:' . rawurldecode($parts['path']), [
        'query' => $parts['query'],
        'fragment' => $parts['fragment'],
      ]);
    }

    if (str_starts_with($value, '/') || str_starts_with($value, '#')) {
      return Url::fromUserInput($value);
    }

    // Unify telephone links.
    if (str_starts_with($value, 'tel:')) {
      // Remove any whitespace.
      $value = preg_replace('/\s+/u', '', $value);
    }

    try {
      return Url::fromUri($value);
    }
    catch (\InvalidArgumentException) {
      // Default to https://{value} if previous attempt failed.
      // If this fails too, the result should be logged.
      return Url::fromUri(sprintf('https://%s', $value));
    }
  }

}
