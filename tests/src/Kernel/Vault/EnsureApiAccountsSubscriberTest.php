<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_api_base\Kernel\EventSubscriber;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\helfi_api_base\Traits\EnvironmentResolverTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\helfi_api_base\Environment\EnvironmentEnum;
use Drupal\helfi_api_base\Environment\Project;
use Drupal\helfi_api_base\Event\PostDeployEvent;
use Drupal\user\Entity\Role;
use Drupal\user\UserInterface;

/**
 * Tests EnsureApiAccountSubscriber.
 *
 * @coversDefaultClass \Drupal\helfi_api_base\Vault\EnsureApiAccountsSubscriber
 *
 * @group helfi_api_base
 */
class EnsureApiAccountsSubscriberTest extends KernelTestBase {

  use UserCreationTrait;
  use EnvironmentResolverTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'migrate',
    'field',
    'text',
    'filter',
    'diff',
    'helfi_api_base',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp() : void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('action');
    $this->setActiveProject(Project::ASUMINEN, EnvironmentEnum::Test);

    $this->config('helfi_api_base.api_accounts')
      ->set('accounts', [
        [
          'username' => 'helfi-admin',
          'password' => '123',
          'roles' => [],
        ],
      ])
      ->save();
    /** @var \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler */
    $moduleHandler = $this->container->get('module_handler');
    $moduleHandler->loadInclude('helfi_api_base', 'install');
    // Make sure install hook is run.
    helfi_api_base_install();
  }

  /**
   * Tests that we can add 'key_auth' api keys.
   *
   * @covers ::getSubscribedEvents
   * @covers ::onPostDeploy
   * @covers ::__construct
   */
  public function testKeyAuth(): void {
    $field_storage = \Drupal::entityTypeManager()->getStorage('field_storage_config')->create([
      'field_name' => 'api_key',
      'entity_type' => 'user',
      'type' => 'text',
    ]);
    $field_storage->save();
    $field = \Drupal::entityTypeManager()->getStorage('field_config')->create([
      'field_name' => 'api_key',
      'entity_type' => 'user',
      'bundle' => 'user',
      'label' => 'Api key',
    ]);
    $field->save();

    /** @var \Symfony\Contracts\EventDispatcher\EventDispatcherInterface $service */
    $service = $this->container->get('event_dispatcher');
    $service->dispatch(new PostDeployEvent());
    $account = $this->loadUserByName('helfi-admin');
    $this->assertInstanceOf(UserInterface::class, $account);
    $this->assertTrue($account->hasField('api_key'));

    // Make sure we can add 'api_key' field.
    $this->config('helfi_api_base.api_accounts')
      ->set('accounts', [
        [
          'username' => 'helfi-admin',
          'password' => '123',
          'api_key' => '123',
        ],
      ])
      ->save();

    $service->dispatch(new PostDeployEvent());
    $account = $this->loadUserByName('helfi-admin');
    $this->assertEquals('123', $account->get('api_key')->value);
  }

  /**
   * Tests that existing API account's password is reset.
   *
   * @covers ::getSubscribedEvents
   * @covers ::onPostDeploy
   * @covers ::__construct
   */
  public function testPasswordReset(): void {
    /** @var \Drupal\Core\Messenger\MessengerInterface $messenger */
    $messenger = $this->container->get('messenger');

    $this->assertFalse($this->loadUserByName('helfi-admin'));
    // Make sure account is created if one does not exist yet.
    /** @var \Symfony\Contracts\EventDispatcher\EventDispatcherInterface $service */
    $service = $this->container->get('event_dispatcher');
    $service->dispatch(new PostDeployEvent());
    $account = $this->loadUserByName('helfi-admin');
    $this->assertInstanceOf(UserInterface::class, $account);
    $this->assertTrue(password_verify('123', $account->getPassword()));

    Role::create(['id' => 'test', 'label' => 'Test'])->save();
    Role::create(['id' => 'test2', 'label' => 'Test2'])->save();
    // Make sure we can change the password and add roles.
    $this->config('helfi_api_base.api_accounts')
      ->set('accounts', [
        [
          'username' => 'helfi-admin',
          'password' => '666',
          'roles' => ['test', 'test2', 'test3'],
        ],
      ])
      ->save();
    $service->dispatch(new PostDeployEvent());
    $account = $this->loadUserByName('helfi-admin');
    $this->assertInstanceOf(UserInterface::class, $account);
    $this->assertEquals('drupal+helfi-admin@hel.fi', $account->getEmail());
    $this->assertTrue($account->hasRole('test'));
    $this->assertFalse($account->isBlocked());
    $this->assertTrue($account->hasRole('test2'));
    $this->assertFalse($account->hasRole('test3'));
    $this->assertTrue(password_verify('666', $account->getPassword()));

    $messages = $messenger->messagesByType('status');
    $this->assertCount(1, $messages);

    $found = array_filter($messages, function (string $message) {
      return $message === '[helfi_api_base]: Account helfi-admin not found. Creating a new account.';
    });
    $this->assertCount(1, $found);

    $messages = $messenger->messagesByType('error');
    $this->assertCount(1, $messages);
    $found = array_filter($messenger->messagesByType('error'), function (string $message) {
      return $message === 'Role test3 not found. Skipping.';
    });
    $this->assertCount(1, $found);
  }

  /**
   * Loads a user by name.
   *
   * @param string $name
   *   The username.
   *
   * @return \Drupal\user\UserInterface|false
   *   The user or FALSE if not found.
   */
  private function loadUserByName(string $name): UserInterface|false {
    $users = \Drupal::entityTypeManager()
      ->getStorage('user')
      ->loadByProperties(['name' => $name]);

    return reset($users);
  }

}
