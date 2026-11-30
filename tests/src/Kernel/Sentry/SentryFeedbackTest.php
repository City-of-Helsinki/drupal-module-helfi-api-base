<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Kernel\Sentry;

use Drupal\Core\Url;
use Drupal\helfi_api_base\Sentry\SentryFeedback;
use Drupal\Tests\helfi_api_base\Kernel\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Sentry feedback access, route, menu link and library.
 */
#[RunTestsInSeparateProcesses]
#[Group('helfi_api_base')]
final class SentryFeedbackTest extends KernelTestBase {
  use UserCreationTrait;

  private const PUBLIC_DSN = 'https://public@sentry.example.com/1';
  private const SERVER_DSN = 'https://server@sentry.example.com/2';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'raven',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installConfig(['system', 'helfi_api_base']);
    $this->setSentryEnvironment();

    $this->createUser();
    $this->createRole([], 'editor');
    $this->createRole([], 'other');

    $this->config('helfi_api_base.features')
      ->set('disable_sentry_feedback', FALSE)
      ->save();
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    $this->setSentryEnvironment();
    parent::tearDown();
  }

  /**
   * Tests the access check and the route that uses it.
   */
  #[DataProvider('accessProvider')]
  public function testAccess(?string $publicDsn, ?string $serverDsn, string $role, bool $disabled, bool $expected): void {
    $this->setSentryEnvironment($publicDsn, $serverDsn);
    $this->config('helfi_api_base.features')
      ->set('disable_sentry_feedback', $disabled)
      ->save();
    $account = $this->createUser([], NULL, FALSE, ['roles' => [$role]]);
    $this->setCurrentUser($account);

    $this->assertSame(
      $expected,
      $this->container->get(SentryFeedback::class)->access()->isAllowed()
    );

    $this->container->get('router.builder')->rebuild();
    $this->assertSame($expected, Url::fromRoute('helfi_api_base.sentry_feedback')->access($account));
  }

  /**
   * Tests the top-level admin menu link.
   */
  public function testMenuLink(): void {
    $this->container->get('router.builder')->rebuild();
    $manager = $this->container->get('plugin.manager.menu.link');
    $manager->rebuild();

    $definition = $manager->getDefinition('helfi_api_base.sentry_feedback');
    $this->assertSame('system.admin', $definition['parent']);
    $this->assertSame('helfi_api_base.sentry_feedback', $definition['route_name']);
    $this->assertContains('js-sentry-feedback', $definition['options']['attributes']['class']);
  }

  /**
   * Set sentry environment.
   *
   * @param string|null $publicDsn
   *   The public dsn.
   * @param string|null $serverDsn
   *   The non-public dsn.
   */
  protected function setSentryEnvironment(?string $publicDsn = NULL, ?string $serverDsn = NULL): void {
    putenv($publicDsn === NULL ? 'SENTRY_DSN_PUBLIC' : 'SENTRY_DSN_PUBLIC=' . $publicDsn);
    putenv($serverDsn === NULL ? 'SENTRY_DSN' : 'SENTRY_DSN=' . $serverDsn);
  }

  /**
   * Data provider for access tests.
   *
   * @return array<string, array{string|null, string|null, string, bool, bool}>
   *   Public DSN, DSN, role, feature disabled and expected access.
   */
  public static function accessProvider(): array {
    return [
      'public dsn, feedback role' => [self::PUBLIC_DSN, NULL, 'editor', FALSE, TRUE],
      'php dsn only, feedback role' => [NULL, self::SERVER_DSN, 'editor', FALSE, TRUE],
      'both dsns, feedback role' => [self::PUBLIC_DSN, self::SERVER_DSN, 'editor', FALSE, TRUE],
      'no dsn' => [NULL, NULL, 'editor', FALSE, FALSE],
      'other role' => [self::PUBLIC_DSN, self::SERVER_DSN, 'other', FALSE, FALSE],
      'feature disabled' => [self::PUBLIC_DSN, self::SERVER_DSN, 'editor', TRUE, FALSE],
    ];
  }

}
