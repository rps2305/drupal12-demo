<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase\StackMiddleware;

use Drupal\drupal12_theme_showcase\StyleRequest;
use Drupal\page_cache\StackMiddleware\PageCache;
use Symfony\Component\HttpFoundation\Request;

/**
 * Internal Page Cache that keeps a separate entry for every chosen style.
 *
 * Core keys anonymous pages on URL and format only, which would serve one
 * visitor's style to the next one.
 */
final class StylePageCache extends PageCache {

  /**
   * {@inheritdoc}
   */
  protected function getCacheId(Request $request) {
    return parent::getCacheId($request) . ':' . (StyleRequest::effective($request) ?? 'default');
  }

}
