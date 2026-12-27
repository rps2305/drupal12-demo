<?php

declare(strict_types=1);

namespace Drupal\drupal12_demo_page\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Wraps the main content in <main>.
 *
 * A Canvas page variant replaces the theme's page.html.twig, which is where
 * that element normally comes from.
 */
final class MainLandmarkSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly AdminContext $adminContext,
    private readonly RouteMatchInterface $routeMatch,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Before the main content renderer turns the array into a response.
    return [KernelEvents::VIEW => ['wrap', 10]];
  }

  public function wrap(ViewEvent $event): void {
    $result = $event->getControllerResult();
    $route = $this->routeMatch->getRouteObject();
    // Error pages are built in a subrequest.
    if ((!$event->isMainRequest() && !$event->getRequest()->attributes->has('exception')) || !is_array($result) || $event->getRequest()->getRequestFormat() !== 'html'
      || ($route && $this->adminContext->isAdminRoute($route))
      || !$this->configFactory->get('canvas.settings')->get('default_page_variant')) {
      return;
    }
    $wrapped = ['main' => ['#prefix' => Markup::create('<main>'), 'content' => $result, '#suffix' => Markup::create('</main>')]];
    if (isset($result['#title'])) {
      $wrapped['#title'] = $result['#title'];
    }
    $event->setControllerResult($wrapped);
  }

}
