<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Kernel;

use Drupal\helfi_api_base\Link\UrlHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests Url helper.
 */
#[Group('helfi_api_base')]
#[RunTestsInSeparateProcesses]
#[CoversClass(UrlHelper::class)]
class UrlHelperTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'remote_entity_test',
  ];

  /**
   * Tests URL parsing.
   */
  #[DataProvider(methodName: 'getUrlMap')]
  public function testParse(string $url, string $expected, bool $matchRoute = TRUE) : void {
    $url = UrlHelper::parse($url, $matchRoute);
    $this->assertEquals($expected, $url->toString(TRUE)->getGeneratedUrl());
  }

  /**
   * Tests that local paths are matched to a route by default.
   */
  public function testParseMatchesRoute() : void {
    $this->assertTrue(UrlHelper::parse('/admin')->isRouted());
    $this->assertFalse(UrlHelper::parse('/admin', FALSE)->isRouted());
  }

  /**
   * Tests that an invalid link throws an exception.
   */
  public function testInvalidLink() : void {
    $caught = FALSE;
    try {
      UrlHelper::parse('@');
    }
    catch (\InvalidArgumentException $e) {
      $caught = TRUE;
      $this->assertEquals("The URI 'https://@' is malformed.", $e->getMessage());
    }
    $this->assertTrue($caught);
  }

  /**
   * Data provider for ::testIsExternal().
   *
   * @return array[]
   *   The data.
   */
  public static function getUrlMap() : array {
    return [
      ['entity:remote_entity_test/1', '/rmt/1'],
      ['internal:/test', '/test'],
      ['https://www.hel.fi', 'https://www.hel.fi'],
      ['/test', '/test'],
      // Make sure scheme defaults to https.
      ['www.hel.fi', 'https://www.hel.fi'],
      ['#123', '#123'],
      // Local paths are used as is when route matching is disabled.
      ['/fi/path?foo=bar&baz=1#fragment', '/fi/path?foo=bar&baz=1#fragment', FALSE],
      ['/fi/p%C3%A4iv%C3%A4koti', '/fi/p%C3%A4iv%C3%A4koti', FALSE],
      ['https://www.hel.fi/fi', 'https://www.hel.fi/fi', FALSE],
    ];
  }

}
