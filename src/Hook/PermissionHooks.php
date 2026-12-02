<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\helfi_api_base\Sentry\SentryFeedback;

/**
 * Permission hook implementations for api base.
 */
final readonly class PermissionHooks {

  /**
   * Implements hook_platform_config_grant_permissions().
   *
   * @return array<string, string[]>
   *   Permissions to grant, keyed by role ID.
   */
  #[Hook('platform_config_grant_permissions')]
  public function grantPermissions(): array {
    $permissions = [
      SentryFeedback::PERMISSION,
    ];
    return [
      'admin' => $permissions,
      'super_administrator' => $permissions,
      'editor' => $permissions,
      'content_producer' => $permissions,
      'daycare_editor' => $permissions,
      'school_editor' => $permissions,
      'comprehensive_school_editor' => $permissions,
      'playground_editor' => $permissions,
      'survey_editor' => $permissions,
      'news_producer' => $permissions,
    ];
  }

}
