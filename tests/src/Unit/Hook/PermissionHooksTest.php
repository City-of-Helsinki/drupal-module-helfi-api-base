<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\Unit\Hook;

use Drupal\helfi_api_base\Hook\PermissionHooks;
use Drupal\helfi_api_base\Sentry\SentryFeedback;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the AI functionality permissions.
 */
#[Group('helfi_api_base')]
#[CoversClass(PermissionHooks::class)]
class PermissionHooksTest extends UnitTestCase {

  /**
   * Test the permissions hook.
   */
  public function testPermissions(): void {
    $permissions = new PermissionHooks()->grantPermissions();

    foreach (['admin', 'editor'] as $role) {
      $this->assertArrayHasKey($role, $permissions);
      $this->assertSame([
        SentryFeedback::PERMISSION,
      ], $permissions[$role]);
    }
  }

}
