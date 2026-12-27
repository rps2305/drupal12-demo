<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\drupal12_theme_showcase\GalleryBuilder;
use Drupal\drupal12_theme_showcase\StyleRegistry;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * The showcase and comparison pages.
 */
final class ShowcaseController extends ControllerBase {

  public function __construct(
    private readonly GalleryBuilder $gallery,
    private readonly StyleRegistry $registry,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self($container->get(GalleryBuilder::class), $container->get(StyleRegistry::class));
  }

  /**
   * All styles as cards.
   */
  public function showcase(): array {
    return $this->gallery->build(TRUE);
  }

  /**
   * Two styles side by side, each in its own frame.
   */
  public function compare(Request $request): array {
    $styles = $this->registry->styles();
    $pick = static function (string $key, string $fallback) use ($request, $styles): array {
      $value = $request->query->all()[$key] ?? NULL;
      $style = $styles[is_string($value) && isset($styles[$value]) ? $value : $fallback] ?? reset($styles);
      $style['frame'] = Url::fromRoute('<front>', [], ['query' => ['preview_style' => $style['id']]])->toString();
      return $style;
    };
    return [
      '#theme' => 'd12_compare',
      '#left' => $pick('left', 'meadow'),
      '#right' => $pick('right', 'orbit'),
      '#styles' => $styles,
      '#attached' => ['library' => ['drupal12_theme_showcase/showcase']],
      '#cache' => ['contexts' => ['url.query_args', 'theme'], 'tags' => ['config:core.extension']],
    ];
  }

}
