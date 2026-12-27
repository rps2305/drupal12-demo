<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\Core\Url;

/**
 * Builds the preview cards used by the showcase page and the gallery block.
 */
final class GalleryBuilder {

  public function __construct(
    private readonly StyleRegistry $registry,
    private readonly ThemeManagerInterface $themeManager,
    private readonly ModuleExtensionList $moduleList,
  ) {}

  /**
   * A render array of cards; "detailed" adds palette and typography.
   */
  public function build(bool $detailed): array {
    $module = $this->moduleList->getPath('drupal12_theme_showcase');
    $styles = $this->registry->styles();
    $libraries = ['drupal12_theme_showcase/showcase'];
    foreach ($styles as $id => &$style) {
      // Screenshot of this site in the style; the theme's own as a fallback.
      $shot = "$module/images/previews/$id.jpg";
      $style['image'] = base_path() . (is_file(DRUPAL_ROOT . "/$shot") ? $shot : $style['path'] . '/screenshot.jpg');
      $style['preview'] = Url::fromRoute('<front>', [], ['query' => ['style' => $id]])->toString();
      $style['compare'] = Url::fromRoute('drupal12_theme_showcase.compare', [], ['query' => ['left' => $id]])->toString();
      if ($detailed) {
        // Loads the style's @font-face rules for the typography sample.
        $libraries[] = "drupal12_theme_showcase/fonts-$id";
      }
    }
    unset($style);
    return [
      '#theme' => 'd12_gallery',
      '#styles' => $styles,
      '#active' => preg_replace('/^mercury_/', '', $this->themeManager->getActiveTheme()->getName()),
      '#detailed' => $detailed,
      '#attached' => ['library' => $libraries],
      '#cache' => ['contexts' => ['theme'], 'tags' => ['config:core.extension']],
    ];
  }

}
