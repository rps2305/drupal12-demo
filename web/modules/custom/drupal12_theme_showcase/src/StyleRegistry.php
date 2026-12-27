<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase;

use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Extension\ThemeHandlerInterface;
use Drupal\Core\Serialization\Yaml;

/**
 * Describes the installed styles, read from the theme files themselves.
 */
final class StyleRegistry {

  public function __construct(
    private readonly ThemeHandlerInterface $themeHandler,
    private readonly ThemeExtensionList $themeList,
    private readonly string $appRoot,
  ) {}

  /**
   * Whether a theme is installed.
   */
  public function isInstalled(string $theme): bool {
    return $this->themeHandler->themeExists($theme);
  }

  /**
   * Installed styles keyed by style ID.
   */
  public function styles(): array {
    $styles = [];
    foreach (StyleRequest::STYLES as $id) {
      $theme = "mercury_$id";
      if (!$this->isInstalled($theme)) {
        continue;
      }
      $path = $this->themeList->getPath($theme);
      // Mercury Styler's own definition: description and fonts.
      $source = "$this->appRoot/" . $this->moduleStylePath($id);
      $definition = is_file($source) ? Yaml::decode(file_get_contents($source)) : [];
      $css = (string) file_get_contents("$this->appRoot/$path/src/theme.css");
      $styles[$id] = [
        'id' => $id,
        'theme' => $theme,
        'name' => ucfirst($id),
        'description' => $definition['description'] ?? '',
        'scheme' => $definition['color_scheme'] ?? 'light',
        'fonts' => $definition['fonts'] ?? [],
        'colors' => $this->palette($css),
        'path' => $path,
      ];
    }
    return $styles;
  }

  /**
   * Path of a style definition inside the Mercury Styler module.
   */
  private function moduleStylePath(string $id): string {
    return "modules/contrib/mercury_styler/styles/$id/style.yml";
  }

  /**
   * The main color tokens of the light or default scheme.
   */
  private function palette(string $css): array {
    $colors = [];
    foreach (['background', 'foreground', 'primary', 'secondary', 'accent'] as $token) {
      if (preg_match('/--' . $token . ':\s*([^;]+);/', $css, $match)) {
        $value = trim($match[1]);
        // Only literal colors are safe to print in a style attribute.
        if (preg_match('/^(#[0-9a-f]{3,8}|(oklch|oklab|rgb|hsl)a?\([0-9a-z%.,\/\s-]+\))$/i', $value)) {
          $colors[$token] = $value;
        }
      }
    }
    return $colors;
  }

}
