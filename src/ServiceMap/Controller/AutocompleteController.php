<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\ServiceMap\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\helfi_api_base\ServiceMap\AddressSanitizerTrait;
use Drupal\helfi_api_base\ServiceMap\ServiceMapException;
use Drupal\helfi_api_base\ServiceMap\ServiceMapInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Returns autocomplete results.
 */
final class AutocompleteController extends ControllerBase {

  use AddressSanitizerTrait;
  use AutowireTrait;

  public function __construct(
    private readonly ServiceMapInterface $serviceMap,
  ) {
  }

  /**
   * Serves autocomplete suggestions.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The result as JSON.
   */
  public function addressSuggestions(Request $request) : JsonResponse {
    $q = trim((string) $this->sanitizeAddress((string) $request->query->get('q', '')));

    // The autocomplete script expects a JSON array even on errors.
    if ($q === '') {
      return new JsonResponse([], Response::HTTP_BAD_REQUEST);
    }

    try {
      $results = $this->serviceMap->search($q, 10);
    }
    // Show no suggestions when the request fails. The query is typed by the
    // user on every keystroke, so failures are expected and not logged.
    catch (ServiceMapException) {
      $results = [];
    }

    $suggestions = [];
    foreach ($results as $result) {
      $name = $result->streetName->getName($this->languageManager()->getCurrentLanguage()->getId());

      $suggestions[] = [
        'label' => $name,
        'value' => $name,
      ];
    }

    return new JsonResponse($suggestions);
  }

}
