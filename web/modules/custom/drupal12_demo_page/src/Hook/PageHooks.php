<?php

declare(strict_types=1);

namespace Drupal\drupal12_demo_page\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;

/**
 * Structured data for the front page.
 */
final class PageHooks {

  /**
   * Implements hook_page_attachments().
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    $attachments['#cache']['contexts'][] = 'url.path.is_front';
    if (!\Drupal::service('path.matcher')->isFrontPage()) {
      return;
    }
    $data = [
      '@context' => 'https://schema.org',
      '@type' => 'WebSite',
      'name' => \Drupal::config('system.site')->get('name'),
      'url' => Url::fromRoute('<front>', [], ['absolute' => TRUE])->toString(),
    ];
    $attachments['#attached']['html_head'][] = [[
      '#type' => 'html_tag',
      '#tag' => 'script',
      '#attributes' => ['type' => 'application/ld+json'],
      '#value' => json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES),
    ], 'drupal12_demo_page_website'];
  }

}
