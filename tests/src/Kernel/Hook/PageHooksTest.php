<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Kernel\Sentry;

use Drupal\helfi_api_base\Hook\PageHooks;
use Drupal\helfi_api_base\Sentry\SentryFeedback;
use Drupal\Tests\helfi_api_base\Kernel\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test page hooks.
 */
#[RunTestsInSeparateProcesses]
#[Group('helfi_api_base')]
final class PageHooksTest extends KernelTestBase {

  use UserCreationTrait;

  private const string DSN = 'https://server@sentry.example.com/2';
  private const string FEEDBACK_LIBRARY = 'helfi_api_base/sentry-feedback';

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

    $this->createUser();
    $this->createRole([SentryFeedback::PERMISSION], 'editor');
    $this->createRole([], 'other');
  }

  /**
   * Feedback assets are attached when every condition is met.
   */
  public function testAttachedWhenAvailable(): void {
    $this->config('helfi_api_base.features')
      ->set('disable_sentry_feedback', FALSE)
      ->save();

    putenv('SENTRY_DSN=' . self::DSN);

    $account = $this->createUser([], NULL, FALSE, ['roles' => ['editor']]);
    $this->setCurrentUser($account);

    $attachments = [
      '#attached' => [
        'library' => ['core/drupal', 'raven/raven'],
        'drupalSettings' => ['raven' => ['options' => []]],
      ],
    ];

    $pageHooks = new PageHooks(
      $this->container->get(SentryFeedback::class),
    );
    $pageHooks->pageAttachmentsAlter($attachments);

    $this->assertContains(self::FEEDBACK_LIBRARY, $attachments['#attached']['library']);
  }

  /**
   * Feedback assets are attached when every condition is met.
   */
  public function testAttachmentWhenNotAllowed(): void {
    $this->config('helfi_api_base.features')
      ->set('disable_sentry_feedback', FALSE)
      ->save();

    putenv('SENTRY_DSN=' . self::DSN);

    $account = $this->createUser([], NULL, FALSE, ['roles' => ['other']]);
    $this->setCurrentUser($account);

    $attachments = [
      '#attached' => [
        'library' => ['core/drupal', 'raven/raven'],
        'drupalSettings' => ['raven' => ['options' => []]],
      ],
    ];

    $pageHooks = new PageHooks(
      $this->container->get(SentryFeedback::class),
    );
    $pageHooks->pageAttachmentsAlter($attachments);
    $this->assertNotContains(self::FEEDBACK_LIBRARY, $attachments['#attached']['library']);
  }

}
