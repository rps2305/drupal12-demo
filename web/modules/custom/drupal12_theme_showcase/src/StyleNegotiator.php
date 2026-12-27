<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase;

use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Theme\ThemeNegotiatorInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Activates the visitor's chosen theme for this request only.
 */
final class StyleNegotiator implements ThemeNegotiatorInterface {

  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly AdminContext $adminContext,
    private readonly StyleRegistry $registry,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match): bool {
    $route = $route_match->getRouteObject();
    $name = (string) $route_match->getRouteName();
    // Administration and the Canvas editor keep their own themes.
    if (($route && $this->adminContext->isAdminRoute($route)) || str_starts_with($name, 'canvas.api')) {
      return FALSE;
    }
    return $this->theme() !== NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function determineActiveTheme(RouteMatchInterface $route_match): ?string {
    return $this->theme();
  }

  /**
   * The installed theme for the requested style, if any.
   */
  private function theme(): ?string {
    $request = $this->requestStack->getCurrentRequest();
    $style = $request ? StyleRequest::effective($request) : NULL;
    return $style !== NULL && $this->registry->isInstalled("mercury_$style") ? "mercury_$style" : NULL;
  }

}
