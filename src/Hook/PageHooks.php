<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\Hook;

use Drupal\Core\Asset\AttachedAssetsInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\Order;
use Drupal\helfi_api_base\Sentry\SentryFeedback;

/**
 * Page hook implementations.
 */
final readonly class PageHooks {

  public function __construct(
    private ConfigFactoryInterface $configFactory,
    private SentryFeedback $sentryFeedback,
  ) {}

  /**
   * Implements hook_js_settings_alter().
   *
   * @phpstan-param array<mixed> $settings
   * @phpstan-param AttachedAssetsInterface $assets
   */
  #[Hook('js_settings_alter', order: Order::Last)]
  public function jsSettingsAlter(array &$variables): void {
    // If public dsn is set, no need to do anything, feedback can be sent.
    if (getenv('SENTRY_DSN_PUBLIC')) {
      return;
    }

    $sentryDsn = getenv('SENTRY_DSN');
    if (
      $sentryDsn &&
      $this->sentryFeedback->hasAllowedRole()
    ) {
      // Public dsn in not set, we need to use the normal dsn to send feedback.
      $variables['raven']['options']['dsn'] = $sentryDsn;
      return;
    }

    unset($variables['raven']['options']['dsn']);
  }

  /**
   * Implements hook_page_attachments_alter().
   */
  #[Hook('page_attachments_alter')]
  public function pageAttachmentsAlter(array &$attachments): void {
    $this->handleFeedbackFeatureAttachments($attachments);
  }

  /**
   * Add the sentry-feedback js-script if needed.
   *
   * @param array $attachments
   *
   * @phpstan-param array<mixed> $attachments
   */
  private function handleFeedbackFeatureAttachments(array &$attachments): void {
    $attachments['#cache']['contexts'][] = 'user.roles';

    $sentryDsn = getenv('SENTRY_DSN_PUBLIC') ?: getenv('SENTRY_DSN');
    $disabled = $this->configFactory->get('helfi_api_base.features')->get('disable_sentry_feedback') ?? TRUE;
    if ($disabled || !$sentryDsn) {
      return;
    }

    if ($this->sentryFeedback->hasAllowedRole()) {
      $attachments['#attached']['library'][] = 'helfi_api_base/sentry-feedback';
      return;
    }

    // Drop Raven's libraries and settings for everyone else.
    if (isset($attachments['#attached']['library']) && !getenv('SENTRY_DSN_PUBLIC')) {
      $attachments['#attached']['library'] = array_values(array_filter(
        $attachments['#attached']['library'],
        static fn (string $library): bool => !str_starts_with($library, 'raven/'),
      ));
    }
    unset($attachments['#attached']['drupalSettings']['raven']);
  }

}
