<?php

/**
 * @file
 * Demonstration pages. Component trees are [component, inputs, slots].
 */

$html = static fn (string $value): array => ['value' => $value, 'format' => 'canvas_html_block'];
$text = static fn (string $value, string $size = 'normal'): array => ['sdc.mercury.text', ['text' => $html($value), 'text_size' => $size, 'text_color' => 'default']];
$heading = static fn (string $value, int $level = 2, string $size = 'default', string $align = 'left'): array => ['sdc.mercury.heading', ['heading_text' => $value, 'level' => $level, 'text_size' => $size, 'text_color' => 'default', 'align' => $align]];
$button = static fn (string $label, string $href, string $variant = 'primary'): array => ['sdc.mercury.button', ['label' => $label, 'href' => ['uri' => "internal:$href", 'options' => []], 'variant' => $variant, 'size' => 'medium', 'icon' => 'arrow-right']];
$group = static fn (array $children, string $direction = 'column', string $align = 'start'): array => ['sdc.mercury.group', ['flex_direction' => $direction, 'flex_gap' => 'md', 'items_align' => $align, 'flex_align' => 'start'], ['group_slot' => $children]];
$section = static function (array $main, string $columns = '100', array $header = [], ?string $background = NULL): array {
  $inputs = ['width' => '90%', 'columns' => $columns, 'mobile_columns' => '1', 'margin_block_start' => '0', 'margin_block_end' => '0', 'padding_block_start' => '64', 'padding_block_end' => '64', 'section_header' => (bool) $header, 'section_footer' => FALSE];
  if ($background) {
    $inputs['background_color'] = $background;
  }
  return ['sdc.mercury.section', $inputs, ['main_slot' => $main] + ($header ? ['header_slot' => $header] : [])];
};
$side = static fn (string $image, array $content, string $position = 'right'): array => ['sdc.mercury.hero-side-by-side', ['media' => ['$media' => $image], 'image_position' => $position, 'image_size' => '4:3', 'image_radius' => 'large', 'padding_block_start' => '32', 'padding_block_end' => '32', 'justify_content' => 'center', 'hero_flex_gap' => 'extra-large', 'hero_flex_direction_mobile' => 'vertical'], ['hero_slot' => $content]];
$wrapped = static fn (array $hero) => $section([$hero]);
$feature = static fn (string $icon, string $title, string $body): array => ['sdc.mercury.card-icon', ['icon' => $icon, 'text' => $title, 'description' => "<p>$body</p>", 'background_color' => 'muted', 'text_align' => 'left', 'icon_align' => 'left']];
$card = static fn (string $image, string $title, string $body, string $url): array => ['sdc.mercury.card', ['heading_text' => $title, 'text' => $body, 'media' => ['$media' => $image], 'url' => "internal:$url", 'orientation' => 'vertical', 'style' => 'framed', 'level' => 3]];
$grid = static fn (array $items, string $columns = '3 columns'): array => ['sdc.mercury.grid', ['width' => '100%', 'columns' => $columns, 'mobile_columns' => '1'], ['main_slot' => $items]];
$cta = static fn (string $title, string $body, array $actions): array => ['sdc.mercury.cta', ['heading_text' => $title, 'level' => 2, 'text' => $body, 'text_align' => 'center', 'background_color' => 'primary'], ['actions' => $actions]];
$faq = static fn (string $title, string $body): array => ['sdc.mercury.accordion', ['title' => $title, 'heading_level' => 3], ['accordion_content' => [$text("<p>$body</p>")]]];
$block = static fn (string $id, string $label): array => [$id, ['label' => $label, 'label_display' => '0']];
$intro = static fn (string $image, string $title, string $lead) => $wrapped($side($image, [$heading($title, 1, 'heading-responsive-6xl'), $text("<p>$lead</p>", 'text-xl')]));

return [
  'home' => ['Home', [
    $wrapped($side('orbit-earthrise', [
      $heading('One Drupal. Twelve Experiences.', 1, 'heading-responsive-7xl'),
      $text('<p>Explore Drupal 12 through twelve distinctive visual styles. Discover modern content management, flexible design systems, Drupal Canvas and the possibilities of open-source digital experiences.</p>', 'text-xl'),
      $group([$button('Explore the styles', '/theme-showcase'), $button('About Drupal 12', '/about-drupal-12', 'secondary')], 'row', 'center'),
    ])),
    $section([$grid([
      $feature('rocket', 'Lean core', 'Drupal 12 starts blank, with PHP 8.5, Symfony 8 and hundreds of deprecated APIs removed.'),
      $feature('star', 'Visual editing', 'Drupal Canvas lets editors arrange real components and see the result at once.'),
      $feature('heart', 'Open source', 'Built in public by a community, free to use, study, change and share.'),
    ])], '100', [$heading('What Drupal 12 brings', 2, 'default', 'center')]),
    $section([$block('block.views_block.articles-block_1', 'Latest articles'), $group([$button('All articles', '/articles', 'secondary')])], '100', [$heading('Featured articles')], 'muted'),
    $wrapped($side('tangram-swatch-fan', [
      $heading('Meet Mercury Styler'),
      $text('<p>Mercury Styler generates a theme of your own from the Mercury component set, in one of twelve styles. Fonts, colours, shapes and logo change. Your content stays.</p>'),
      $group([$button('How it works', '/mercury-styler')], 'row'),
    ], 'left')),
    $section([$block('block.d12_style_gallery', 'Style gallery')], '100', [$heading('Twelve styles, one website', 2, 'default', 'center'), $text('<p>Preview any style. Your choice follows you around the site and affects nobody else.</p>')]),
    $wrapped($side('zine-cutting-mat', [
      $heading('Compose pages with Drupal Canvas'),
      $text('<p>This home page is a tree of components that an editor can rearrange without touching code.</p>'),
      $group([$button('Discover Canvas', '/drupal-canvas')], 'row'),
    ])),
    $section([$grid([
      $card('plinth-lattice', 'What is new', 'The changes that matter in Drupal 12.', '/whats-new'),
      $card('tangram-wood-blocks', 'Component library', 'See every component in the current style.', '/components'),
      $card('hometown-main-street', 'About this project', 'Why this demo exists and how it is built.', '/about'),
    ])]),
    $cta('Pick a style and look around', 'Twelve themes are one click away.', [$button('Open the Theme Showcase', '/theme-showcase', 'primary-inverted')]),
  ]],
  'about-drupal-12' => ['About Drupal 12', [
    $intro('plinth-diagonal-facade', 'About Drupal 12', 'A leaner, faster core that starts blank and leaves the look of your site to you.'),
    $section([
      $text('<h2>A platform for builders</h2><p>Drupal 12 concentrates on being an excellent framework. Core ships no front-end theme: only Default Admin, Stark and the Starterkit remain. Nine modules and three themes moved to contributed projects, and more than 400 deprecated APIs were removed.</p>'),
      $text('<h2>Modern foundations</h2><p>It requires PHP 8.5 and builds on Symfony 8. Developers get hooks as PHP classes, routes as attributes, native HTMX and the dr command line tool. A page on a cold cache needs less than half the database work of Drupal 11.0.</p><p><a href="https://www.drupal.org/about/12">Official Drupal 12 overview</a></p>'),
    ], '50-50'),
    $cta('Read further', 'Start with the introduction, then the full list of changes.', [$button('Introducing Drupal 12', '/articles/introducing-drupal-12', 'primary-inverted'), $button("What's new", '/whats-new', 'secondary-inverted')]),
  ]],
  'whats-new' => ["What's New in Drupal 12", [
    $intro('orbit-launch-tower', "What's New in Drupal 12", 'What is available now, and what is still on its way.'),
    $section([$grid([
      $feature('rocket', 'Blank start', 'A welcome page in the admin theme; you choose layout tool and components.'),
      $feature('star', 'dr command', 'Install, apply recipes, generate themes and rebuild caches from core.'),
      $feature('heart', 'PHP 8.5', 'With Symfony 8, attribute-based routes and class-based hooks.'),
    ])]),
    $section([
      $faq('Available now', 'Drupal 12 core, Drupal Canvas 1.14, Mercury 1.0.6 and Mercury Styler 1.0.'),
      $faq('Still in progress', 'Many contributed projects are preparing Drupal 12 releases. Drupal CMS was not yet compatible at release time.'),
      $faq('Treat as experimental', 'Some artificial intelligence and headless submodules around Canvas are still evolving.'),
    ], '100', [$heading('Status, plainly')]),
    $cta('Details', 'Each change, with upgrade notes.', [$button('Read the article', '/articles/what-is-new-in-drupal-12', 'primary-inverted')]),
  ]],
  'drupal-canvas' => ['Drupal Canvas', [
    $intro('tangram-paper-planes', 'Drupal Canvas', 'Visual page building with real components, inside Drupal.'),
    $wrapped($side('zine-squeegee', [$heading('Place, adjust, publish'), $text('<p>Drag components into sections, fill in their properties and preview before publishing. This page was composed that way, and can be edited in the Canvas editor.</p>')], 'left')),
    $section([$grid([
      $feature('star', 'Components', 'Single Directory Components from the Mercury theme.'),
      $feature('rocket', 'Page layouts', 'Header and footer are defined once, as page variants.'),
      $feature('heart', 'Drafts', 'Changes stay private until someone with permission publishes them.'),
    ])]),
    $cta('Try the guide', 'A first landing page in five steps.', [$button('Getting started', '/articles/getting-started-with-drupal-canvas', 'primary-inverted')]),
  ]],
  'mercury-styler' => ['Mercury Styler', [
    $intro('tangram-swatch-fan', 'Mercury Styler', 'A generator that turns Mercury into a theme of your own, in one of twelve styles.'),
    $section([
      $text('<h2>Generated, then yours</h2><p>Each style is applied to a copy of Mercury: design tokens, self-hosted fonts, logo and colour scheme. The result has no base theme and belongs to your site.</p>'),
      $text('<h2>On this site</h2><p>All twelve themes were generated with <code>dr mercury-styler:generate</code> and installed side by side. A small module selects one per visitor.</p><p><a href="https://www.drupal.org/project/mercury_styler">Mercury Styler project page</a></p>'),
    ], '50-50'),
    $section([$block('block.d12_style_gallery', 'Style gallery')], '100', [$heading('The twelve styles', 2, 'default', 'center')]),
  ]],
  'components' => ['Component Library', [
    $section([$heading('Component Library', 1, 'heading-responsive-6xl'), $text('<p>Every example uses the active style. Switch styles with the button in the corner and watch the same components change.</p>', 'text-xl')]),
    $section([$heading('Heading level two', 2, 'heading-responsive-5xl'), $heading('Heading level three', 3, 'heading-responsive-3xl'), $heading('Heading level four', 4, 'heading-responsive-xl'), $heading('Heading level five', 5), $heading('Heading level six', 6), $text('<p>Body text with a <a href="/articles">link to the articles</a>, <strong>strong</strong> and <em>emphasised</em> words.</p>'), $text('<p>Small text for captions and notes.</p>', 'text-sm')], '100', [$heading('Typography')]),
    $section([$group([$button('Primary', '/components'), $button('Secondary', '/components', 'secondary')], 'row', 'center'), $group([['sdc.mercury.badge', ['label' => 'Primary badge', 'style' => 'primary', 'icon' => 'star']], ['sdc.mercury.badge', ['label' => 'Secondary badge', 'style' => 'secondary', 'icon' => 'heart']]], 'row', 'center')], '100', [$heading('Buttons and badges')]),
    $section([$block('block.d12_elements', 'Core elements')], '100', [$heading('Design tokens, tabs, alerts, tables, forms and pagination')]),
    $section([$grid([
      $card('mosaic-color-blocks', 'Image card', 'A framed card with picture, title and text.', '/components'),
      $card('mosaic-window-grid', 'Second card', 'Cards share tokens with the rest of the theme.', '/components'),
      $card('mosaic-hexagon-glass', 'Third card', 'Three columns on wide screens, one on phones.', '/components'),
    ])], '100', [$heading('Cards')]),
    $wrapped($side('flatpack-showroom', [$heading('Hero, media and text'), $text('<p>A side by side hero pairs a picture with a heading, text and actions.</p>'), $button('Action', '/components')])),
    $section([$grid([['sdc.mercury.image', ['media' => ['$media' => 'meadow-glasshouse'], 'size' => '1:1', 'radius' => 'large']], ['sdc.mercury.image', ['media' => ['$media' => 'plinth-red-steel'], 'size' => '1:1', 'radius' => 'large']], ['sdc.mercury.image', ['media' => ['$media' => 'mixdown-knobs'], 'size' => '1:1', 'radius' => 'large']]])], '100', [$heading('Image gallery')]),
    $section([$grid([$feature('rocket', 'Feature one', 'Icon, title and a short description.'), $feature('star', 'Feature two', 'Arranged in a grid.'), $feature('heart', 'Feature three', 'Coloured by the style tokens.')])], '100', [$heading('Feature grid')]),
    $section([$group([$heading('12', 3, 'heading-responsive-6xl'), $text('<p>visual styles</p>')]), $group([$heading('20', 3, 'heading-responsive-6xl'), $text('<p>articles</p>')]), $group([$heading('1', 3, 'heading-responsive-6xl'), $text('<p>set of content</p>')])], '33-33-33', [$heading('Statistics')]),
    $section([['sdc.mercury.blockquote', ['text' => 'Structure your content once and let design change around it.', 'cite_name' => 'Demo editorial team', 'cite_text' => 'Fictional attribution']], ['sdc.mercury.card-testimonial', ['text' => 'An illustrative testimonial: switching styles showed us which decisions belong to content and which to design.', 'cite_name' => 'Sample Person', 'cite_text' => 'Fictional example', 'style' => 'default', 'align' => 'left', 'media' => ['$media' => 'hometown-paint-lids']]]], '50-50', [$heading('Quotes and testimonials')]),
    $section([['sdc.mercury.accordion-container', [], ['accordion_content' => [$faq('Can visitors change the site for others?', 'No. A style choice is stored in the visitor\'s own cookie.'), $faq('Is the content duplicated per style?', 'No. There is one set of content.')]]]], '100', [$heading('Accordion')]),
    $section([['sdc.mercury.card-pricing', ['heading_text' => 'Community', 'description' => 'Illustrative pricing card', 'price' => '0', 'currency_code' => 'EUR', 'currency_symbol' => '€', 'symbol_position' => 'before', 'text' => '<ul><li>Open source</li><li>Twelve styles</li></ul>', 'button_label' => 'Read more', 'button_url' => 'internal:/about']]], '33-33-33', [$heading('Pricing card')]),
    $cta('Call to action', 'The closing band of a landing page.', [$button('Back to the showcase', '/theme-showcase', 'primary-inverted')]),
  ]],
];
