<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Core elements that Mercury has no component for, as the theme renders them.
 */
#[Block(
  id: 'd12_elements',
  admin_label: new TranslatableMarkup('Core elements showcase'),
)]
final class ElementsBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $tokens = ['background', 'foreground', 'card', 'primary', 'secondary', 'accent', 'muted', 'border', 'destructive'];
    return [
      '#type' => 'inline_template',
      '#template' => <<<'TWIG'
        <div class="d12-elements">
          <h3>Colour tokens</h3>
          <ul class="d12-tokens">{% for t in tokens %}<li><span style="background: var(--{{ t }})"></span>{{ t }}</li>{% endfor %}</ul>
          <h3>Tabs</h3>
          <nav aria-label="Example tabs"><ul class="d12-tabs"><li><a href="#tab-one" aria-current="true">Overview</a></li><li><a href="#tab-two">Details</a></li></ul></nav>
          <h3>Alerts</h3>
          <p class="d12-alert" role="note">An informative message in the current style.</p>
          <p class="d12-alert d12-alert--error" role="note">An error message in the current style.</p>
          <h3>Table</h3>
          <div class="d12-scroll"><table class="d12-table"><caption>Versions in this demo</caption><thead><tr><th scope="col">Project</th><th scope="col">Version</th></tr></thead><tbody><tr><td>Drupal</td><td>12</td></tr><tr><td>Drupal Canvas</td><td>1.14</td></tr></tbody></table></div>
          <h3>Form</h3>
          <form class="d12-form" onsubmit="return false">
            <label for="d12-name">Name</label><input id="d12-name" type="text" autocomplete="off">
            <label for="d12-topic">Topic</label><select id="d12-topic"><option>Drupal</option><option>Canvas</option></select>
            <label for="d12-note">Message</label><textarea id="d12-note" rows="3"></textarea>
            <label><input type="checkbox"> Send me a copy</label>
            <button class="d12-button" type="button">Example only</button>
          </form>
          <h3>Pagination</h3>
          <nav aria-label="Example pagination"><ul class="d12-tabs"><li><a href="#p1" aria-current="page">1</a></li><li><a href="#p2">2</a></li><li><a href="#p3">Next</a></li></ul></nav>
        </div>
        TWIG,
      '#context' => ['tokens' => $tokens],
      '#attached' => ['library' => ['drupal12_theme_showcase/showcase']],
    ];
  }

}
