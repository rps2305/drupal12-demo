<?php

/**
 * @file
 * Creates the demonstration content. Safe to run repeatedly.
 *
 * Every item has a fixed UUID derived from its name. Items that exist are left
 * exactly as they are, so manual edits survive.
 *
 * Run: dr php:script ../scripts/seed-content.php
 */

use Drupal\canvas\Entity\Component;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\File\FileExists;

$project = dirname(DRUPAL_ROOT);
$manager = \Drupal::entityTypeManager();
$uuid = static function (string $name): string {
  $h = md5("drupal12-demo:$name");
  return sprintf('%s-%s-3%s-8%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 13, 3), substr($h, 17, 3), substr($h, 20, 12));
};
$created = [];
// Articles are credited to the editor account, not the administrator.
$editor = user_load_by_name('editor');
$author = $editor ? $editor->id() : 1;
// Returns the existing entity, or creates it.
$ensure = static function (string $type, string $name, callable $values) use ($manager, $uuid, &$created) {
  $existing = $manager->getStorage($type)->loadByProperties(['uuid' => $uuid("$type:$name")]);
  if ($existing) {
    return reset($existing);
  }
  $entity = $manager->getStorage($type)->create(['uuid' => $uuid("$type:$name")] + $values());
  $entity->save();
  $created[$type] = ($created[$type] ?? 0) + 1;
  return $entity;
};
$alias = static function (string $path, string $source) use ($manager): void {
  if (!$manager->getStorage('path_alias')->loadByProperties(['alias' => $source])) {
    $manager->getStorage('path_alias')->create(['path' => $path, 'alias' => $source])->save();
  }
};

// Media. Files in content/media (from Pexels) take precedence.
$bundled = DRUPAL_ROOT . '/modules/contrib/mercury_styler/images';
$info = Yaml::decode(file_get_contents("$bundled/images.yml"));
$fetched = is_file("$project/content/media/credits.yml") ? Yaml::decode(file_get_contents("$project/content/media/credits.yml")) : [];
$media = [];
$directory = 'public://demo';
\Drupal::service('file_system')->prepareDirectory($directory, 1);
foreach (Yaml::decode(file_get_contents("$project/content/media-manifest/media.yml")) as $key => [$category]) {
  $pexels = isset($fetched[$key]) && is_file("$project/content/media/$key.jpg");
  $source = $pexels ? "$project/content/media/$key.jpg" : "$bundled/$key.jpg";
  $meta = $pexels ? $fetched[$key] : [
    'alt' => $info["$key.jpg"]['alt'],
    'author' => $info["$key.jpg"]['credit']['author'],
    'source' => $info["$key.jpg"]['credit']['source'],
    'license' => $info["$key.jpg"]['credit']['license'],
  ];
  $media[$key] = $ensure('media', $key, static function () use ($source, $key, $category, $meta, $ensure): array {
    $file = $ensure('file', $key, static function () use ($source, $key): array {
      $uri = \Drupal::service('file_system')->copy($source, "public://demo/$key.jpg", FileExists::Replace);
      return ['uri' => $uri, 'filename' => "$key.jpg", 'status' => 1];
    });
    return [
      'bundle' => 'image',
      'name' => $category . ': ' . $meta['alt'],
      'field_media_image' => ['target_id' => $file->id(), 'alt' => $meta['alt']],
      'field_photographer' => $meta['author'],
      'field_source_url' => ['uri' => $meta['source']],
      'field_license' => $meta['license'],
      'status' => 1,
    ];
  });
}

$term = static fn (string $vid, string $name) => $ensure('taxonomy_term', "$vid:$name", static fn () => ['vid' => $vid, 'name' => $name])->id();

// Articles, then their relations.
$articles = [];
$related = [];
foreach (glob("$project/content/articles/*.html") as $file) {
  $slug = basename($file, '.html');
  [, $front, $body] = preg_split('/^---$/m', file_get_contents($file), 3);
  $data = Yaml::decode($front);
  $articles[$slug] = $ensure('node', $slug, static fn () => [
    'type' => 'article',
    'title' => $data['title'],
    'uid' => $author,
    'created' => strtotime((is_int($data['date']) ? gmdate('Y-m-d', $data['date']) : $data['date']) . ' 09:00 Europe/Amsterdam'),
    'field_summary' => $data['summary'],
    'body' => ['value' => trim($body), 'format' => 'basic_html'],
    'field_image' => $media[$data['image']]->id(),
    'field_category' => $term('category', $data['category']),
    'field_tags' => array_map(static fn ($t) => $term('tags', $t), $data['tags']),
    'path' => ['alias' => "/articles/$slug", 'pathauto' => 0],
    'status' => 1,
  ]);
  $related[$slug] = $data['related'] ?? [];
}
foreach ($related as $slug => $targets) {
  if (isset($created['node']) && $articles[$slug]->get('field_related')->isEmpty()) {
    $articles[$slug]->set('field_related', array_values(array_filter(array_map(static fn ($t) => isset($articles[$t]) ? $articles[$t]->id() : NULL, $targets))))->save();
  }
}

// Basic pages.
$basic = [
  'about' => ['About This Project', 'What this demonstration is and how it is put together.', 'flatpack-instructions', '<h2>Purpose</h2><p>Drupal 12 Demo Site is a place to experiment with Drupal 12, Drupal Canvas and the twelve Mercury Styler styles. All styles show the same content so that only the design differs.</p><h2>How it is built</h2><p>Drupal core, Canvas, Mercury and twelve generated themes, with a small module for the style selector. It is developed with DDEV and runs in Docker Compose.</p><h2 id="photography">Photography</h2><p>Photographs are stored in the media library with alternative text, photographer, source address and licence. The current set comes from Unsplash, shipped with Mercury Styler under the Unsplash License. Quotes, testimonials and prices on the component page are fictional examples.</p>'],
];
foreach ($basic as $slug => [$title, $summary, $image, $body]) {
  $ensure('node', "page:$slug", static fn () => [
    'type' => 'page', 'title' => $title, 'uid' => 1, 'field_summary' => $summary,
    'field_image' => $media[$image]->id(),
    'body' => ['value' => $body, 'format' => 'full_html'],
    'field_gallery' => [$media['tangram-wood-blocks']->id(), $media['meadow-greenhouse-trays']->id()],
    'field_cta' => ['uri' => 'internal:/theme-showcase', 'title' => 'See the twelve styles'],
    'path' => ['alias' => "/$slug", 'pathauto' => 0], 'status' => 1,
  ]);
}

// Canvas pages.
$tree = static function (array $spec, string $page) use ($uuid, $media): array {
  $items = [];
  $n = 0;
  $add = static function (array $node, ?string $parent, ?string $slot) use (&$add, &$items, &$n, $uuid, $page, $media): void {
    [$id, $inputs, $slots] = $node + [1 => [], 2 => []];
    $component = Component::load($id) ?: throw new \RuntimeException("Missing component $id");
    if (str_starts_with($id, 'sdc.')) {
      $definition = \Drupal::service('plugin.manager.sdc')->getDefinition(str_replace(['sdc.', '.'], ['', ':'], $id));
      foreach ($definition['props']['required'] ?? [] as $prop) {
        $inputs += [$prop => $definition['props']['properties'][$prop]['examples'][0] ?? NULL];
      }
    }
    else {
      $inputs += $component->getSettings()['default_settings'] ?? [];
      unset($inputs['id'], $inputs['provider']);
    }
    foreach ($inputs as $name => $value) {
      if (isset($value['$media'])) {
        $inputs[$name] = ['target_id' => $media[$value['$media']]->id()];
      }
    }
    $item = ['uuid' => $uuid("$page:" . $n++), 'component_id' => $id, 'component_version' => $component->getActiveVersion(), 'inputs' => $inputs];
    if ($parent) {
      $item += ['parent_uuid' => $parent, 'slot' => $slot];
    }
    $items[] = $item;
    foreach ($slots as $name => $children) {
      foreach ($children as $child) {
        $add($child, $item['uuid'], $name);
      }
    }
  };
  foreach ($spec as $node) {
    $add($node, NULL, NULL);
  }
  return $items;
};
foreach (require "$project/content/pages/pages.php" as $slug => [$title, $spec]) {
  $page = $ensure('canvas_page', $slug, static function () use ($title, $spec, $slug, $tree): array {
    return ['title' => $title, 'status' => 1, 'owner' => 1, 'page_variant' => 'landing', 'path' => ['alias' => "/$slug"], 'components' => $tree($spec, $slug)];
  });
  if (isset($created['canvas_page'])) {
    $violations = $page->validate();
    foreach ($violations as $violation) {
      echo "$slug: {$violation->getPropertyPath()}: {$violation->getMessage()}\n";
    }
  }
}

// Menus.
$menus = [
  'main' => ['Home' => '<front>', 'Drupal 12' => '/about-drupal-12', 'Articles' => '/articles', 'Drupal Canvas' => '/drupal-canvas', 'Mercury Styler' => '/mercury-styler', 'Theme Showcase' => '/theme-showcase', 'Components' => '/components', 'About' => '/about'],
  'footer' => ['About this project' => '/about', "What's new" => '/whats-new', 'Theme showcase' => '/theme-showcase', 'Contact' => '/contact', 'Drupal documentation' => 'https://www.drupal.org/docs', 'Drupal community' => 'https://www.drupal.org/community', 'Mercury Styler' => 'https://www.drupal.org/project/mercury_styler', 'Photography' => '/about#photography', 'Log in' => '/user/login'],
];
foreach ($menus as $menu => $links) {
  $weight = 0;
  foreach ($links as $title => $target) {
    $link = match (TRUE) {
      $target === '<front>' => 'route:<front>',
      str_starts_with($target, 'http') => $target,
      default => "internal:$target",
    };
    $ensure('menu_link_content', "$menu:$title", static fn () => ['menu_name' => $menu, 'title' => $title, 'link' => ['uri' => $link], 'weight' => $weight, 'expanded' => FALSE]);
    $weight++;
  }
}

foreach (['image' => 'media', 'term' => 'taxonomy_term', 'node' => 'node', 'canvas_page' => 'canvas_page', 'menu link' => 'menu_link_content'] as $label => $type) {
  echo str_pad($label, 12), 'created: ', $created[$type] ?? 0, "\n";
}
