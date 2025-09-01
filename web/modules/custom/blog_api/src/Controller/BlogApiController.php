<?php

namespace Drupal\blog_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for custom_api.
 */
class BlogApiController extends ControllerBase {
  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entity;

  public function __construct(EntityTypeManagerInterface $entity) {
    $this->entity = $entity;
  }

  /**
   * To fetch the json response.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The json api.
   */
  public function getContent() {

    $nodes = $this->entity->getStorage('node')->loadByProperties(['type' => 'blogs']);

    $data = [];
    foreach ($nodes as $node) {

      // to fetch the author of the blog.
      $author = $node->getOwner();
      $author_name = $author ? $author->getDisplayName() : '';

      // to fetch the tags.
      $tags = [];
      foreach ($node->get('field_news_tags')->referencedEntities() as $tag) {
        $tags[] = $tag->label();
      }

      $data[] = [
        'title' => $node->getTitle(),
        'body' => $node->get('body')->value,
        'published date' => $node->get('field_publish_date')->value,
        'author' => $author_name,
        'tags' => $tags,
      ];
    }

    return new JsonResponse($data);
  }

  /**
   * API endpoint to fetch blogs with configurable filters.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The JSON response.
   */
  public function getFilteredContent(Request $request) {
    $query = $this->entity->getStorage('node')->getQuery();
    $query->condition('type', 'blogs');

    // Date range filter.
    $start_date = $request->query->get('start_date');
    $end_date = $request->query->get('end_date');

    // dd($end_date);

    if ($start_date && $end_date) {
      $query->condition('field_publish_date', $start_date, '>=');
      $query->condition('field_publish_date', $end_date, '<=')
      ->accessCheck(TRUE);
    }

    $authors = $request->query->get('authors');
    // dd($authors);
    if ($authors) {
      $author_names = is_array($authors) ? $authors : explode(',', $authors);

      $user_storage = $this->entity->getStorage('user');
      $user_ids = [];
      foreach ($author_names as $name) {
        $users = $user_storage->loadByProperties(['name' => $name]);
        foreach ($users as $user) {
          $user_ids[] = $user->id();
        }
      }

      if (!empty($user_ids)) {
        $query->condition('uid', $user_ids, 'IN')
          ->accessCheck(TRUE);
      }
    }

    $tags = $request->query->get('tags');
    if ($tags) {
      $tag_labels = is_array($tags) ? $tags : explode(',', $tags);

      $term_storage = $this->entity->getStorage('taxonomy_term');
      $term_ids = [];
      foreach ($tag_labels as $label) {
        $terms = $term_storage->loadByProperties(['name' => $label]);
        foreach ($terms as $term) {
          $term_ids[] = $term->id();
        }
      }

      if (!empty($term_ids)) {
        $query->condition('field_news_tags', $term_ids, 'IN')
          ->accessCheck(TRUE);
      }
    }

    $nids = $query->execute();
    $nodes = $this->entity->getStorage('node')->loadMultiple($nids);

    $data = [];
    foreach ($nodes as $node) {
      $author = $node->getOwner();
      $author_name = $author ? $author->getDisplayName() : '';

      $tags_arr = [];
      foreach ($node->get('field_news_tags')->referencedEntities() as $tag) {
        $tags_arr[] = $tag->label();
      }

      $data[] = [
        'title' => $node->getTitle(),
        'body' => $node->get('body')->value,
        'published date' => $node->get('field_publish_date')->value,
        'author' => $author_name,
        'tags' => $tags_arr,
      ];

    }

    return new JsonResponse($data);
  }
}
