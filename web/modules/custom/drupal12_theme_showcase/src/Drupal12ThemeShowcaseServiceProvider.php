<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\drupal12_theme_showcase\StackMiddleware\StylePageCache;

/**
 * Swaps in the style aware page cache.
 */
final class Drupal12ThemeShowcaseServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition('http_middleware.page_cache')) {
      $container->getDefinition('http_middleware.page_cache')->setClass(StylePageCache::class);
    }
  }

}
