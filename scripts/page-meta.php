<?php

/**
 * @file
 * Fills empty Canvas page descriptions. Never overwrites edited values.
 *
 * Usage: dr php:script ../scripts/page-meta.php
 */

declare(strict_types=1);

$descriptions = [
  '/home' => 'A Drupal 12 demonstration site showing twelve Mercury Styler themes, with articles and reusable components.',
  '/about-drupal-12' => 'An introduction to Drupal 12 and what this demonstration site shows about the new release.',
  '/whats-new' => 'An overview of what is new in Drupal 12, shown with the content and components of this demo site.',
  '/drupal-canvas' => 'How Drupal Canvas is used to build the landing pages of this demonstration site from components.',
  '/mercury-styler' => 'How Mercury Styler turns one set of content into twelve distinct designs on this demo site.',
  '/components' => 'A library of the components used to build the pages of this Drupal 12 demonstration site.',
];

foreach (\Drupal::entityTypeManager()->getStorage('canvas_page')->loadMultiple() as $page) {
  $alias = $page->toUrl()->toString();
  if (!isset($descriptions[$alias]) || $page->get('description')->value) {
    continue;
  }
  $page->set('description', $descriptions[$alias]);
  // "Home | Site name" is too short to describe the front page.
  if ($alias === '/home') {
    $tags = json_decode((string) $page->get('metatags')->value, TRUE) ?: [];
    $tags['title'] = 'Drupal 12 Demo Site: Mercury Styler themes';
    $page->set('metatags', json_encode($tags));
  }
  $page->save();
  echo "Described $alias\n";
}
