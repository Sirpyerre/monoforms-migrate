<?php

namespace Drupal\monoforms_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;
use Drupal\migrate\Row;

/**
 * Source plugin for nodes from legacy database.
 *
 * @MigrateSource(
 *   id = "monoforms_node_legacy",
 *   source_module = "monoforms_migrate"
 * )
 */
class NodeLegacy extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    $query = $this->select('node_field_data', 'n')
      ->fields('n', [
        'nid',
        'vid',
        'type',
        'langcode',
        'title',
        'uid',
        'status',
        'created',
        'changed',
        'promote',
        'sticky',
      ])
      ->condition('n.type', $this->configuration['bundle'], '=');

    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'nid' => $this->t('Node ID'),
      'vid' => $this->t('Revision ID'),
      'type' => $this->t('Content type'),
      'langcode' => $this->t('Language code'),
      'title' => $this->t('Title'),
      'uid' => $this->t('Author ID'),
      'status' => $this->t('Published status'),
      'created' => $this->t('Created timestamp'),
      'changed' => $this->t('Changed timestamp'),
      'promote' => $this->t('Promoted to front page'),
      'sticky' => $this->t('Sticky at top of lists'),
      'body_value' => $this->t('Body value'),
      'body_summary' => $this->t('Body summary'),
      'body_format' => $this->t('Body format'),
      'field_tags' => $this->t('Tags'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'nid' => [
        'type' => 'integer',
        'alias' => 'n',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function prepareRow(Row $row) {
    $nid = $row->getSourceProperty('nid');

    // Get body field.
    $body_query = $this->select('node__body', 'b')
      ->fields('b', ['body_value', 'body_summary', 'body_format', 'langcode'])
      ->condition('b.entity_id', $nid, '=')
      ->execute();

    $body = $body_query->fetchAssoc();
    if ($body) {
      // Set body as an array structure Drupal expects
      $row->setSourceProperty('body', [[
        'value' => $body['body_value'],
        'summary' => $body['body_summary'],
        'format' => $body['body_format'],
      ]]);
    }

    // Get tags.
    $tags_query = $this->select('node__field_tags', 't')
      ->fields('t', ['field_tags_target_id'])
      ->condition('t.entity_id', $nid, '=')
      ->execute();

    $tags = [];
    foreach ($tags_query as $tag) {
      if (is_array($tag)) {
        $tags[] = ['target_id' => $tag['field_tags_target_id']];
      }
      else {
        $tags[] = ['target_id' => $tag->field_tags_target_id];
      }
    }
    if (!empty($tags)) {
      $row->setSourceProperty('field_tags', $tags);
    }

    return parent::prepareRow($row);
  }

}
