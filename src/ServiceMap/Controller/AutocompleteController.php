<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\ServiceMap\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Utility\Error;
use Drupal\helfi_api_base\ServiceMap\ServiceMapException;
use Drupal\helfi_api_base\ServiceMap\ServiceMapInterface;
use GuzzleHttp\Exception\ConnectException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Returns autocomplete results.
 */
final class AutocompleteController extends ControllerBase {

  use AutowireTrait;

  public function __construct(
    private readonly ServiceMapInterface $serviceMap,
    #[Autowire(service: 'logger.channel.helfi_api_base')]
    private readonly LoggerInterface $logger,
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
    if (!($q = $request->query->get('q'))) {
      throw new BadRequestHttpException("q parameter is required");
    }

    try {
      $results = $this->serviceMap->search($q, 10);
    }
    catch (ServiceMapException $e) {
      // Don't log the connection errors, like timeouts. The API is expected
      // to be slow or unavailable at times.
      if (!$e->getPrevious() instanceof ConnectException) {
        Error::logException($this->logger, $e);
      }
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
