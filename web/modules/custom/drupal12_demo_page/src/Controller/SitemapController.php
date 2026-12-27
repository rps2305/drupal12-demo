<?php

declare(strict_types=1);

namespace Drupal\drupal12_demo_page\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\Url;

/**
 * Lists the pages an anonymous visitor can open.
 */
final class SitemapController extends ControllerBase {

  public function sitemap(): CacheableResponse {
    $cache = (new CacheableMetadata())->addCacheContexts(['url.site'])->addCacheTags(['config:system.site']);
    $front = $this->config('system.site')->get('page.front');
    $anonymous = new AnonymousUserSession();
    $urls = [Url::fromRoute('<front>', [], ['absolute' => TRUE])->toString()];
    foreach (['canvas_page', 'node'] as $type) {
      if (!$this->entityTypeManager()->hasDefinition($type)) {
        continue;
      }
      $cache->addCacheTags($this->entityTypeManager()->getDefinition($type)->getListCacheTags());
      $storage = $this->entityTypeManager()->getStorage($type);
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('status', 1)->execute();
      foreach ($storage->loadMultiple($ids) as $entity) {
        $url = $entity->toUrl('canonical', ['absolute' => TRUE]);
        if ($entity->access('view', $anonymous) && !str_ends_with($url->toString(), $front)) {
          $urls[] = $url->toString();
        }
      }
    }
    $urls[] = Url::fromRoute('drupal12_theme_showcase.showcase', [], ['absolute' => TRUE])->toString();

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (array_unique($urls) as $url) {
      $xml .= '<url><loc>' . htmlspecialchars($url, ENT_XML1) . "</loc></url>\n";
    }
    $response = new CacheableResponse($xml . "</urlset>\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    return $response->addCacheableDependency($cache);
  }

}
