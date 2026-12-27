<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\drupal12_theme_showcase\GalleryBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The twelve style cards, placeable on any Canvas page.
 */
#[Block(
  id: 'd12_style_gallery',
  admin_label: new TranslatableMarkup('Style gallery'),
)]
final class StyleGalleryBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(array $configuration, $plugin_id, $plugin_definition, private readonly GalleryBuilder $gallery) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self($configuration, $plugin_id, $plugin_definition, $container->get(GalleryBuilder::class));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    return $this->gallery->build(FALSE);
  }

}
