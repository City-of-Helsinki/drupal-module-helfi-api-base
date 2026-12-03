<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Unit\Ahjo;

use Drupal\Tests\UnitTestCase;
use Drupal\helfi_api_base\Ahjo\OrganizationType;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests OrganizationType.
 */
#[Group('helfi_api_base')]
class OrganizationTypeTest extends UnitTestCase {

  /**
   * Tests labels.
   */
  public function testGetLabel(): void {
    foreach (OrganizationType::cases() as $case) {
      $this->assertIsString($case->getLabel()->getUntranslatedString());
    }
  }

  /**
   * Tests plural labels.
   */
  public function testGetPluralLabel(): void {
    $expected = [
      OrganizationType::COUNCIL,
      OrganizationType::BOARD,
      OrganizationType::PUBLIC_OFFICIAL,
      OrganizationType::TRUSTEE,
      OrganizationType::COMMITTEE,
      OrganizationType::DIVISION,
      OrganizationType::WORKING_COMMITTEE,
    ];

    foreach (OrganizationType::cases() as $case) {
      $label = $case->getPluralLabel();
      if (in_array($case, $expected, TRUE)) {
        $this->assertIsString($label?->getUntranslatedString());
      }
      else {
        $this->assertNull($label);
      }
    }
  }

}
