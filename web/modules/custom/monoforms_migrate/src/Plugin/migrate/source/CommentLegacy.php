<?php

namespace Drupal\monoforms_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;
use Drupal\migrate\Row;

/**
 * Source plugin for comments from legacy database.
 *
 * @MigrateSource(
 *   id = "monoforms_comment_legacy",
 *   source_module = "monoforms_migrate"
 * )
 */
class CommentLegacy extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    $query = $this->select('comment_field_data', 'c')
      ->fields('c', [
        'cid',
        'comment_type',
        'entity_id',
        'entity_type',
        'field_name',
        'uid',
        'pid',
        'subject',
        'name',
        'mail',
        'homepage',
        'hostname',
        'created',
        'changed',
        'status',
        'thread',
        'langcode',
      ])
      ->condition('c.comment_type', $this->configuration['comment_type'], '=');

    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'cid' => $this->t('Comment ID'),
      'comment_type' => $this->t('Comment type'),
      'entity_id' => $this->t('Entity ID'),
      'entity_type' => $this->t('Entity type'),
      'field_name' => $this->t('Field name'),
      'uid' => $this->t('User ID'),
      'pid' => $this->t('Parent comment ID'),
      'subject' => $this->t('Subject'),
      'name' => $this->t('Name'),
      'mail' => $this->t('Email'),
      'homepage' => $this->t('Homepage'),
      'hostname' => $this->t('Hostname'),
      'created' => $this->t('Created timestamp'),
      'changed' => $this->t('Changed timestamp'),
      'status' => $this->t('Status'),
      'thread' => $this->t('Thread'),
      'langcode' => $this->t('Language code'),
      'comment_body_value' => $this->t('Comment body value'),
      'comment_body_format' => $this->t('Comment body format'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'cid' => [
        'type' => 'integer',
        'alias' => 'c',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function prepareRow(Row $row) {
    $cid = $row->getSourceProperty('cid');

    // Get comment body field.
    $body_query = $this->select('comment__comment_body', 'b')
      ->fields('b', ['comment_body_value', 'comment_body_format'])
      ->condition('b.entity_id', $cid, '=')
      ->execute();

    $body = $body_query->fetchAssoc();
    if ($body) {
      // Set comment_body as an array structure Drupal expects
      $row->setSourceProperty('comment_body', [[
        'value' => $body['comment_body_value'],
        'format' => $body['comment_body_format'],
      ]]);
    }

    return parent::prepareRow($row);
  }

}
