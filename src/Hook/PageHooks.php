<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\helfi_api_base\Sentry\SentryFeedback;

/**
 * Page hook implementations.
 */
final readonly class PageHooks {

  public function __construct(
    private SentryFeedback $sentryFeedback,
  ) {}

  /**
   * Implements hook_page_attachments_alter().
   *
   * @phpstan-param array<mixed> $attachments
   */
  #[Hook('page_attachments_alter')]
  public function pageAttachmentsAlter(array &$attachments): void {
    $this->handleFeedbackFeatureAttachments($attachments);
  }

  /**
   * Add the sentry-feedback js-script if needed.
   *
   * @param array $attachments
   *   The attachments.
   *
   * @phpstan-param array<mixed> $attachments
   */
  private function handleFeedbackFeatureAttachments(array &$attachments): void {
    $access = $this->sentryFeedback->access();

    CacheableMetadata::createFromRenderArray($attachments)
      ->addCacheableDependency($access)
      ->applyTo($attachments);

    if (!$access->isAllowed()) {
      return;
    }

    if ($this->sentryFeedback->access()->isAllowed()) {
      $attachments['#attached']['library'][] = 'helfi_api_base/sentry-feedback';
      $attachments['#attached']['drupalSettings']['helfiSentryFeedback'] = [
        'dsn' => getenv('SENTRY_DSN'),
        'environment' => getenv('SENTRY_ENVIRONMENT') ?: NULL,
      ];
    }
  }

}
