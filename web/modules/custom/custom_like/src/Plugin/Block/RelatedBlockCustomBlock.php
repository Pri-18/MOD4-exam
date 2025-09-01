<?php

declare(strict_types=1);

namespace Drupal\custom_like\Plugin\Block;

use Drupal\Core\Block\BlockBase;

/**
 * Provides a related block custom block.
 *
 * @Block(
 *   id = "custom_like_related_block_custom",
 *   admin_label = @Translation("related block custom"),
 *   category = @Translation("Custom"),
 * )
 */
final class RelatedBlockCustomBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];

    // Geting the current node from the route.
    $node = \Drupal::routeMatch()->getParameter('node');
    if ($node && $node->getType() === 'blogs') {
      $author_id = $node->getOwnerId();

      // getting the top 3 blogs by this author desc by likes couunt.
      $query = \Drupal::entityTypeManager()->getStorage('node')->getQuery();
      $nids = $query
      ->condition('type', 'blogs')
      ->condition('status', 1)
      ->condition('uid', $author_id, '=')
      ->condition('nid', $node->id(), '!=')
      ->accessCheck(TRUE) 
      ->sort('field_like_counts', 'DESC')
      ->range(0, 3)
      ->execute();

      if ($nids) {
        $nodes = \Drupal::entityTypeManager()->getStorage('node')->loadMultiple($nids);
        $items = [];
        foreach ($nodes as $related_node) {
          $items[] = [
          '#type' => 'link',
          '#title' => $related_node->label(),
          '#url' => $related_node->toUrl(),
          ];
        }

        $build['content'] = [
          '#theme' => 'item_list',
          '#title' => $this->t('Related Blogs'),
          '#items' => $items,
        ];

      }
      else {
        $build['content'] = [
          '#markup' => $this->t('No related blogs found.'),
        ];
      }
    }

    else {
      $build['content'] = [
      '#markup' => $this->t('Not a blog node.'),
      ];

    }

    return $build;

  }

}
