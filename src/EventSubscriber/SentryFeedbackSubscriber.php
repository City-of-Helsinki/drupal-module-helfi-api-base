<?php

declare(strict_types=1);

namespace Drupal\helfi_api_base\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\csp\CspEvents;
use Drupal\csp\Event\PolicyAlterEvent;
use Drupal\csp\PolicyHelper;
use Drupal\helfi_api_base\Environment\EnvironmentResolverInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event subscriber for CSP policy alteration.
 *
 * CSP directives for Sentry feedback.
 *
 * @package Drupal\helfi_api_base\EventSubscriber
 */
class SentryFeedbackSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected readonly ConfigFactoryInterface $configFactory,
    protected readonly ModuleHandlerInterface $moduleHandler,
    protected readonly EnvironmentResolverInterface $environmentResolver,
    #[Autowire(service: 'csp.policy_helper')]
    protected readonly PolicyHelper $policyHelper,
  ) {
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events = [];

    if (class_exists(CspEvents::class)) {
      $events[CspEvents::POLICY_ALTER] = 'policyAlter';
    }

    return $events;
  }

  /**
   * Alter CSP policies.
   *
   * @param \Drupal\csp\Event\PolicyAlterEvent $event
   *   The policy alter event.
   */
  public function policyAlter(PolicyAlterEvent $event): void {
    if (!$this->moduleHandler->moduleExists('raven')) {
      return;
    }

    $policy = $event->getPolicy();
    $policy->fallbackAwareAppendIfEnabled('script-src', ['https://browser.sentry-cdn.com']);
  }

}
