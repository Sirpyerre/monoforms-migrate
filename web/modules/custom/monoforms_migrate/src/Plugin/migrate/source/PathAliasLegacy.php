<?php

namespace Drupal\monoforms_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;
use Drupal\migrate\Row;

/**
 * Source plugin for path aliases from legacy database.
 *
 * @MigrateSource(
 *   id = "monoforms_path_alias_legacy",
 *   source_module = "monoforms_migrate"
 * )
 */
class PathAliasLegacy extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    $query = $this->select('path_alias', 'pa')
      ->fields('pa', [
        'id',
        'path',
        'alias',
        'langcode',
      ])
      ->condition('pa.path', '/node/%', 'LIKE');

    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    $fields = [
      'id' => $this->t('Path alias ID'),
      'path' => $this->t('Internal path'),
      'alias' => $this->t('URL alias'),
      'langcode' => $this->t('Language code'),
    ];
    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'id' => [
        'type' => 'integer',
        'alias' => 'pa',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function prepareRow(Row $row) {
    // Extract node ID from path.
    $path = $row->getSourceProperty('path');
    if (preg_match('/\/node\/(\d+)/', $path, $matches)) {
      $row->setSourceProperty('nid', $matches[1]);
    }

    // Convert 'und' (undefined) to 'en'.
    $langcode = $row->getSourceProperty('langcode');
    if ($langcode === 'und' || empty($langcode)) {
      $row->setSourceProperty('langcode', 'en');
    }

    return parent::prepareRow($row);
  }

}
