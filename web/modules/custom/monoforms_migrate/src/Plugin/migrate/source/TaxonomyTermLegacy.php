<?php

namespace Drupal\monoforms_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;
use Drupal\migrate\Row;

/**
 * Source plugin for taxonomy terms from legacy database.
 *
 * @MigrateSource(
 *   id = "monoforms_taxonomy_term_legacy",
 *   source_module = "monoforms_migrate"
 * )
 */
class TaxonomyTermLegacy extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    $query = $this->select('taxonomy_term_field_data', 't')
      ->fields('t', [
        'tid',
        'vid',
        'name',
        'description__value',
        'description__format',
        'weight',
        'changed',
        'langcode',
      ])
      ->condition('t.vid', $this->configuration['bundle'], '=');

    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'tid' => $this->t('Term ID'),
      'vid' => $this->t('Vocabulary ID'),
      'name' => $this->t('Term name'),
      'description__value' => $this->t('Term description'),
      'description__format' => $this->t('Term description format'),
      'weight' => $this->t('Weight'),
      'changed' => $this->t('Changed timestamp'),
      'langcode' => $this->t('Language code'),
      'parent_target_id' => $this->t('Parent term ID'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'tid' => [
        'type' => 'integer',
        'alias' => 't',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function prepareRow(Row $row) {
    // Get parent term if exists.
    $tid = $row->getSourceProperty('tid');
    $parent_query = $this->select('taxonomy_term__parent', 'p')
      ->fields('p', ['parent_target_id'])
      ->condition('p.entity_id', $tid, '=')
      ->execute();

    $parent = $parent_query->fetchField();
    if ($parent) {
      $row->setSourceProperty('parent_target_id', $parent);
    }

    return parent::prepareRow($row);
  }

}
