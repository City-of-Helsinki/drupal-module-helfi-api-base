<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\Sentry;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * The sentry feedback class.
 */
final class SentryFeedback {

  use AutowireTrait;
  use StringTranslationTrait;

  /**
   * Roles which can send feedback.
   */
  public const array ALLOWED_ROLES = [
    'admin',
    'super_administrator',
    'editor',
    'content_producer',
    'daycare_editor',
    'school_editor',
    'comprehensive_school_editor',
    'playground_editor',
  ];

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly AccountInterface $currentUser,
  ) {
  }

  /**
   * Build the Sentry-feedback button.
   *
   * @return array<mixed>
   *   The build array.
   */
  public function build(): array {
    return [
      'button' => [
        '#type' => 'html_tag',
        '#tag' => 'button',
        '#value' => $this->t('Give feedback'),
        '#attributes' => [
          'type' => 'button',
          'class' => ['button', 'button--primary', 'js-sentry-feedback'],
          'disabled' => 'disabled',
        ],
      ],
    ];
  }

  /**
   * Access callback for the feedback route and menu link.
   */
  public function access(): AccessResultInterface {
    return AccessResult::allowedIf(
      $this->isEnabled() &&
      $this->hasDsn() &&
      $this->hasAllowedRole()
    )
      ->addCacheContexts(['user.roles']);
  }

  /**
   * Checks whether the account has one of the feedback roles.
   */
  public function hasAllowedRole(): bool {
    return (bool) array_intersect($this->currentUser->getRoles(), self::ALLOWED_ROLES);
  }

  /**
   * Checks whether a DSN is available for the browser client.
   */
  public function hasDsn(): bool {
    return (bool) (getenv('SENTRY_DSN_PUBLIC') ?: getenv('SENTRY_DSN'));
  }

  /**
   * Is the feature enabled.
   *
   * @return bool
   *   The feature is enabled.
   */
  public function isEnabled(): bool {
    $config = $this->configFactory->get('helfi_api_base.features');
    return $config->get('disable_sentry_feedback') === FALSE;
  }

}
