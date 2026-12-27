<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\Core\Url;
use Drupal\drupal12_theme_showcase\StyleRegistry;
use Drupal\drupal12_theme_showcase\StyleRequest;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Theme hooks and the floating style selector.
 */
final class ShowcaseHooks {

  public function __construct(
    private readonly StyleRegistry $registry,
    private readonly ThemeManagerInterface $themeManager,
    private readonly AdminContext $adminContext,
    private readonly RouteMatchInterface $routeMatch,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'd12_switcher' => ['variables' => ['links' => [], 'current' => '', 'reset' => '', 'showcase' => '']],
      'd12_gallery' => ['variables' => ['styles' => [], 'active' => '', 'detailed' => FALSE]],
      'd12_compare' => ['variables' => ['left' => [], 'right' => [], 'styles' => []]],
    ];
  }

  /**
   * Implements hook_library_info_build().
   */
  #[Hook('library_info_build')]
  public function libraryInfoBuild(): array {
    $libraries = [];
    foreach ($this->registry->styles() as $id => $style) {
      $libraries["fonts-$id"] = ['css' => ['component' => ['/' . $style['path'] . '/src/fonts.css' => ['preprocess' => FALSE]]]];
    }
    return $libraries;
  }

  /**
   * Implements hook_page_attachments().
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    if (!$this->adminContext->isAdminRoute($this->routeMatch->getRouteObject())) {
      $attachments['#attached']['library'][] = 'drupal12_theme_showcase/showcase';
    }
  }

  /**
   * Implements hook_page_bottom().
   */
  #[Hook('page_bottom')]
  public function pageBottom(array &$page_bottom): void {
    $request = $this->requestStack->getCurrentRequest();
    // Not in administration, and not inside the comparison frames.
    if ($this->adminContext->isAdminRoute($this->routeMatch->getRouteObject()) || $request?->query->has('preview_style')) {
      return;
    }
    $active = preg_replace('/^mercury_/', '', $this->themeManager->getActiveTheme()->getName());
    $query = $request?->query->all() ?? [];
    $route = \Drupal::service('path.matcher')->isFrontPage() ? '<front>' : '<current>';
    $link = static function (string $style) use ($query, $route): string {
      return Url::fromRoute($route, [], ['query' => ['style' => $style] + $query])->toString();
    };
    $links = [];
    foreach ($this->registry->styles() as $id => $style) {
      $links[] = ['name' => $style['name'], 'url' => $link($id), 'active' => $id === $active, 'color' => $style['colors']['primary'] ?? 'currentColor'];
    }
    $page_bottom['d12_switcher'] = [
      '#theme' => 'd12_switcher',
      '#links' => $links,
      '#current' => ucfirst($active),
      '#reset' => $link('default'),
      '#showcase' => Url::fromRoute('drupal12_theme_showcase.showcase')->toString(),
      '#attached' => ['library' => ['drupal12_theme_showcase/switcher']],
      '#cache' => ['contexts' => ['theme', 'url', 'route']],
    ];
  }

}
