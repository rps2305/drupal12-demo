<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase;

use Symfony\Component\HttpFoundation\Request;

/**
 * Reads the visitor's style choice from a request.
 *
 * Only the twelve known names are ever returned, so request input cannot pick
 * an arbitrary theme and the number of cache variants stays bounded.
 */
final class StyleRequest {

  public const COOKIE = 'd12_style';

  public const STYLES = [
    'encore', 'flatpack', 'hometown', 'junction', 'meadow', 'mixdown',
    'mosaic', 'orbit', 'plinth', 'tangram', 'vitrine', 'zine',
  ];

  /**
   * The style this request should render, or NULL for the site default.
   */
  public static function effective(Request $request): ?string {
    // "preview_style" applies to one response only (used by the comparison).
    foreach (['preview_style', 'style'] as $key) {
      $value = $request->query->all()[$key] ?? NULL;
      if ($value === 'default') {
        return NULL;
      }
      if (is_string($value) && in_array($value, self::STYLES, TRUE)) {
        return $value;
      }
    }
    $cookie = $request->cookies->all()[self::COOKIE] ?? NULL;
    return is_string($cookie) && in_array($cookie, self::STYLES, TRUE) ? $cookie : NULL;
  }

}
