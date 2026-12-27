<?php

/**
 * @file
 * Authoring tool: builds the site configuration that is then exported to
 * config/sync. Installs use the export, not this script.
 */

use Drupal\canvas\Entity\Component;
use Drupal\canvas\Entity\PageVariant;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\system\Entity\Menu;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\user\Entity\Role;
use Drupal\views\Entity\View;
use Drupal\image\Entity\ImageStyle;

foreach (['page' => 'Basic page', 'article' => 'Article'] as $id => $name) {
  NodeType::load($id) ?: NodeType::create(['type' => $id, 'name' => $name, 'display_submitted' => $id === 'article'])->save();
}
foreach (['category' => 'Category', 'tags' => 'Tags'] as $id => $name) {
  Vocabulary::load($id) ?: Vocabulary::create(['vid' => $id, 'name' => $name])->save();
}

$media_ref = ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['image' => 'image']]];
$term_ref = fn (string $vid): array => ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => [$vid => $vid], 'auto_create' => $vid === 'tags']];
// name => [type, label, bundles, cardinality, storage settings, field settings, widget, formatter].
$fields = [
  'field_summary' => ['string_long', 'Summary / introduction', ['page', 'article'], 1, [], [], 'string_textarea', ['basic_string', []]],
  'body' => ['text_long', 'Body', ['page', 'article'], 1, [], [], 'text_textarea', ['text_default', []]],
  'field_image' => ['entity_reference', 'Featured image', ['page', 'article'], 1, ['target_type' => 'media'], $media_ref, 'media_library_widget', ['entity_reference_entity_view', ['view_mode' => 'default']]],
  'field_gallery' => ['entity_reference', 'Media gallery', ['page'], -1, ['target_type' => 'media'], $media_ref, 'media_library_widget', ['entity_reference_entity_view', ['view_mode' => 'default']]],
  'field_cta' => ['link', 'Call to action', ['page'], 1, [], ['link_type' => 17, 'title' => 2], 'link_default', ['link', []]],
  'field_category' => ['entity_reference', 'Category', ['article'], 1, ['target_type' => 'taxonomy_term'], $term_ref('category'), 'options_select', ['entity_reference_label', ['link' => TRUE]]],
  'field_tags' => ['entity_reference', 'Tags', ['article'], -1, ['target_type' => 'taxonomy_term'], $term_ref('tags'), 'entity_reference_autocomplete_tags', ['entity_reference_label', ['link' => TRUE]]],
  'field_related' => ['entity_reference', 'Related articles', ['article'], -1, ['target_type' => 'node'], ['handler' => 'default:node', 'handler_settings' => ['target_bundles' => ['article' => 'article']]], 'entity_reference_autocomplete', ['entity_reference_label', ['link' => TRUE]]],
];
$order = ['field_image', 'field_summary', 'body', 'field_gallery', 'field_cta', 'field_category', 'field_tags', 'field_related'];
foreach (['page', 'article'] as $bundle) {
  $form = EntityFormDisplay::load("node.$bundle.default") ?: EntityFormDisplay::create(['targetEntityType' => 'node', 'bundle' => $bundle, 'mode' => 'default', 'status' => TRUE]);
  $view = EntityViewDisplay::load("node.$bundle.default") ?: EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => $bundle, 'mode' => 'default', 'status' => TRUE]);
  foreach ($fields as $name => [$type, $label, $bundles, $cardinality, $storage, $settings, $widget, $formatter]) {
    if (!in_array($bundle, $bundles, TRUE)) {
      continue;
    }
    FieldStorageConfig::loadByName('node', $name) ?: FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'node', 'type' => $type, 'cardinality' => $cardinality, 'settings' => $storage])->save();
    FieldConfig::loadByName('node', $bundle, $name) ?: FieldConfig::create(['field_name' => $name, 'entity_type' => 'node', 'bundle' => $bundle, 'label' => $label, 'settings' => $settings])->save();
    $weight = array_search($name, $order, TRUE);
    $form->setComponent($name, ['type' => $widget, 'weight' => $weight]);
    $view->setComponent($name, ['type' => $formatter[0], 'settings' => $formatter[1], 'label' => in_array($name, ['field_category', 'field_tags']) ? 'inline' : ($name === 'field_related' ? 'above' : 'hidden'), 'weight' => $weight]);
  }
  $form->save();
  $view->removeComponent('links')->save();
}

// Responsive, WebP derivatives for the media image.
foreach (ImageStyle::loadMultiple() as $style) {
  $has = array_filter($style->getEffects()->getConfiguration(), fn ($e) => $e['id'] === 'image_convert');
  if (!$has) {
    $style->addImageEffect(['id' => 'image_convert', 'data' => ['extension' => 'webp'], 'weight' => 10]);
    $style->save();
  }
}
$responsive = \Drupal::entityTypeManager()->getStorage('responsive_image_style')->loadMultiple();
$responsive_id = isset($responsive['wide']) ? 'wide' : array_key_first($responsive);
EntityViewDisplay::load('media.image.default')
  ?->setComponent('field_media_image', ['type' => 'responsive_image', 'label' => 'hidden', 'settings' => ['responsive_image_style' => $responsive_id, 'image_link' => '', 'image_loading' => ['attribute' => 'lazy']]])
  ->save();

foreach (['field_photographer' => ['string', 'Photographer'], 'field_source_url' => ['link', 'Source URL'], 'field_license' => ['string', 'Licence']] as $name => [$type, $label]) {
  FieldStorageConfig::loadByName('media', $name) ?: FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'media', 'type' => $type])->save();
  FieldConfig::loadByName('media', 'image', $name) ?: FieldConfig::create(['field_name' => $name, 'entity_type' => 'media', 'bundle' => 'image', 'label' => $label] + ($type === 'link' ? ['settings' => ['link_type' => 16, 'title' => 0]] : []))->save();
  EntityFormDisplay::load('media.image.default')?->setComponent($name, ['type' => $type === 'link' ? 'link_default' : 'string_textfield', 'weight' => 20])->save();
}

$contact = \Drupal::entityTypeManager()->getStorage('contact_form');
$contact->load('feedback') ?: $contact->create(['id' => 'feedback', 'label' => 'Contact', 'recipients' => ['admin@drupal12.thuis.ronaldpunt.nl'], 'reply' => '', 'weight' => 0])->save();
\Drupal::configFactory()->getEditable('contact.settings')->set('default_form', 'feedback')->save();
\Drupal::configFactory()->getEditable('metatag.metatag_defaults.node')->set('tags.description', '[node:field_summary]')->save();
\Drupal::configFactory()->getEditable('metatag.metatag_defaults.global')->set('tags.description', 'A Drupal 12 demonstration site showing twelve Mercury Styler themes.')->save();

foreach (['footer' => 'Footer'] as $id => $label) {
  Menu::load($id) ?: Menu::create(['id' => $id, 'label' => $label])->save();
}

// Article listings: the /articles page, and a three item block for Canvas.
if (!View::load('articles')) {
  $display = fn (string $plugin, string $id, int $position, array $options): array => ['display_plugin' => $plugin, 'id' => $id, 'display_title' => $id, 'position' => $position, 'display_options' => $options];
  View::create([
    'id' => 'articles',
    'label' => 'Articles',
    'base_table' => 'node_field_data',
    'base_field' => 'nid',
    'display' => [
      'default' => $display('default', 'default', 0, [
        'title' => 'Articles',
        'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
        'cache' => ['type' => 'tag'],
        'pager' => ['type' => 'full', 'options' => ['items_per_page' => 9]],
        'style' => ['type' => 'default'],
        'row' => ['type' => 'entity:node', 'options' => ['view_mode' => 'teaser']],
        'filters' => [
          'status' => ['id' => 'status', 'table' => 'node_field_data', 'field' => 'status', 'value' => '1', 'entity_type' => 'node', 'entity_field' => 'status', 'plugin_id' => 'boolean'],
          'type' => ['id' => 'type', 'table' => 'node_field_data', 'field' => 'type', 'value' => ['article' => 'article'], 'entity_type' => 'node', 'entity_field' => 'type', 'plugin_id' => 'bundle'],
        ],
        'sorts' => ['created' => ['id' => 'created', 'table' => 'node_field_data', 'field' => 'created', 'order' => 'DESC', 'entity_type' => 'node', 'entity_field' => 'created', 'plugin_id' => 'date']],
      ]),
      'page_1' => $display('page', 'page_1', 1, ['path' => 'articles', 'css_class' => 'd12-teasers']),
      'block_1' => $display('block', 'block_1', 2, ['defaults' => ['pager' => FALSE, 'title' => FALSE, 'css_class' => FALSE], 'title' => '', 'css_class' => 'd12-teasers', 'pager' => ['type' => 'some', 'options' => ['items_per_page' => 3]], 'block_description' => 'Latest articles']),
    ],
  ])->save();
}
$teaser = EntityViewDisplay::load('node.article.teaser') ?: EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => 'article', 'mode' => 'teaser', 'status' => TRUE]);
$teaser->setComponent('field_image', ['type' => 'entity_reference_entity_view', 'label' => 'hidden', 'weight' => 0])
  ->setComponent('field_summary', ['type' => 'basic_string', 'label' => 'hidden', 'weight' => 1])
  ->removeComponent('body')->removeComponent('links')->save();

// Roles, least privilege. None may administer modules, users or security.
$content = ['access content', 'access content overview', 'view own unpublished content', 'view media', 'create media', 'access media overview', 'use text format basic_html', 'access navigation', 'view the administration theme'];
foreach (['page', 'article'] as $b) {
  $content = array_merge($content, ["create $b content", "edit any $b content", "delete own $b content"]);
}
$content = array_merge($content, ['edit any image media', 'create image media', 'create terms in tags', 'edit terms in tags', 'access navigation', 'create url aliases']);
$canvas = ['create canvas_page', 'edit canvas_page'];
$roles = [
  'content_editor' => ['Content Editor', array_merge($content, $canvas)],
  'site_builder' => ['Site Builder', array_merge($content, $canvas, ['delete canvas_page', 'administer components', 'administer page template', 'publish auto-saves', 'administer menu', 'administer code components', 'administer brand kit'])],
  'demo_user' => ['Demo User', ['access content', 'view media', 'access navigation', 'view the administration theme', 'access content overview']],
];
$available = array_keys(\Drupal::service('user.permissions')->getPermissions());
foreach ($roles as $id => [$label, $permissions]) {
  $role = Role::load($id) ?: Role::create(['id' => $id, 'label' => $label]);
  $role->set('label', $label);
  foreach (array_intersect($permissions, $available) as $permission) {
    $role->grantPermission($permission);
  }
  $role->save();
  echo "$id skipped: ", implode(', ', array_diff($permissions, $available)), "\n";
}
foreach (['anonymous', 'authenticated'] as $rid) {
  user_role_grant_permissions($rid, ['access content', 'view media', 'access site-wide contact form']);
}

\Drupal::configFactory()->getEditable('system.site')->set('page.front', '/home')->set('name', 'Drupal 12 Demo Site')->save();
\Drupal::configFactory()->getEditable('system.date')->set('timezone.default', 'Europe/Amsterdam')->set('timezone.user.configurable', FALSE)->save();
\Drupal::configFactory()->getEditable('user.settings')->set('register', 'admin_only')->save();
\Drupal::configFactory()->getEditable('system.theme')->set('default', 'mercury_meadow')->set('admin', 'default_admin')->save();
\Drupal::configFactory()->getEditable('node.settings')->set('use_admin_theme', TRUE)->save();

// Page layouts, built from the shared "mercury" components so one layout
// renders under whichever of the twelve themes is active.
drupal_flush_all_caches();
$uuid = \Drupal::service('uuid');
$build = function (array $spec) use ($uuid): array {
  $tree = [];
  $add = function (array $node, ?string $parent = NULL, ?string $slot = NULL) use (&$add, &$tree, $uuid): void {
    [$id, $inputs, $slots] = $node + [1 => [], 2 => []];
    $component = Component::load($id) ?: throw new \RuntimeException("Missing component $id");
    $item = ['uuid' => $uuid->generate(), 'component_id' => $id, 'component_version' => $component->getActiveVersion(), 'inputs' => $inputs];
    if ($parent) {
      $item += ['parent_uuid' => $parent, 'slot' => $slot];
    }
    $tree[] = $item;
    foreach ($slots as $name => $children) {
      foreach ($children as $child) {
        $add($child, $item['uuid'], $name);
      }
    }
  };
  foreach ($spec as $node) {
    $add($node);
  }
  return $tree;
};
$block = fn (string $label, array $extra = []): array => ['label' => $label, 'label_display' => '0'] + $extra;
$menu = fn (string $label): array => $block($label, ['level' => 1, 'depth' => NULL, 'expand_all_items' => FALSE]);
$branding = ['block.system_branding_block', $block('Site branding', ['use_site_logo' => TRUE, 'use_site_name' => FALSE, 'use_site_slogan' => FALSE])];
$text = fn (string $html, string $size = 'text-sm'): array => ['sdc.mercury.text', ['text' => ['value' => $html, 'format' => 'canvas_html_block'], 'text_size' => $size, 'text_color' => 'default']];
$header = ['sdc.mercury.navbar', ['menu_align' => 'center'], [
  'logo' => [$branding],
  'navigation' => [['block.system_menu_block.main', $menu('Main navigation')]],
]];
$footer = ['sdc.mercury.footer', ['align' => TRUE], [
  'footer_first' => [$branding, $text('<p>Drupal 12 Demo Site: one set of content, twelve Mercury Styler themes.</p>')],
  'footer_last' => [['block.system_menu_block.footer', $menu('Footer')]],
  'footer_utility_first' => [$text('<p>Photography from Unsplash, credited in the media library. See <a href="/about">About this project</a>.</p>', 'text-xs')],
  'footer_utility_last' => [$text('<p>Powered by <a href="https://www.drupal.org">Drupal 12</a> and <a href="https://www.drupal.org/project/canvas">Drupal Canvas</a>.</p>', 'text-xs')],
]];
$wrap = fn (array $children): array => ['sdc.mercury.section', ['width' => '90%', 'columns' => '100', 'mobile_columns' => '1', 'margin_block_start' => '0', 'margin_block_end' => '0', 'padding_block_start' => '32', 'padding_block_end' => '32', 'section_header' => FALSE, 'section_footer' => FALSE], ['main_slot' => $children]];
$messages = ['block.system_messages_block', $block('Status messages')];
$tabs = ['block.local_tasks_block', $block('Tabs', ['primary' => TRUE, 'secondary' => TRUE])];
$variants = [
  'site' => ['Standard page', [$header, $wrap([
    $messages,
    ['block.system_breadcrumb_block', $block('Breadcrumbs')],
    ['block.page_title_block', $block('Page title')],
    $tabs,
    ['marker.page_content'],
  ]), $footer]],
  'landing' => ['Landing page (no title)', [$header, $messages, $wrap([$tabs]), ['marker.page_content'], $footer]],
];
foreach (['block.page_title_block', 'block.local_tasks_block'] as $id) {
  Component::load($id)?->enable()->save();
}
foreach ($variants as $id => [$label, $spec]) {
  PageVariant::load($id)?->delete();
  PageVariant::create(['id' => $id, 'label' => $label, 'component_tree' => $build($spec)])->save();
}
\Drupal::configFactory()->getEditable('canvas.settings')->set('default_page_variant', 'site')->save();
echo "Configuration built.\n";
