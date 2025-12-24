<?php

namespace Drupal\monoforms_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;
use Drupal\migrate\Row;

/**
 * Source plugin for users from legacy database.
 *
 * @MigrateSource(
 *   id = "monoforms_user_legacy",
 *   source_module = "monoforms_migrate"
 * )
 */
class UserLegacy extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    $query = $this->select('users_field_data', 'u')
      ->fields('u', [
        'uid',
        'name',
        'pass',
        'mail',
        'status',
        'created',
        'changed',
        'access',
        'login',
        'timezone',
        'langcode',
        'preferred_langcode',
        'preferred_admin_langcode',
        'init',
      ])
      ->condition('u.uid', 0, '>');

    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'uid' => $this->t('User ID'),
      'name' => $this->t('Username'),
      'pass' => $this->t('Password'),
      'mail' => $this->t('Email'),
      'status' => $this->t('Status'),
      'created' => $this->t('Created timestamp'),
      'changed' => $this->t('Changed timestamp'),
      'access' => $this->t('Access timestamp'),
      'login' => $this->t('Login timestamp'),
      'timezone' => $this->t('Timezone'),
      'langcode' => $this->t('Language code'),
      'preferred_langcode' => $this->t('Preferred language code'),
      'preferred_admin_langcode' => $this->t('Preferred admin language code'),
      'init' => $this->t('Initial email'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'uid' => [
        'type' => 'integer',
        'alias' => 'u',
      ],
    ];
  }

}
