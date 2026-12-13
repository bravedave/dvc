<?php
/*
 * Copyright (c) 2026 David Bray
 * Licensed under the MIT License. See LICENSE file for details.
*/

namespace bravedave\dvc;

use sys;
use DateInterval;
use DateTime;
use RuntimeException;

class bwui extends dao {
  const version = 3;

  protected $_db_name = 'bwui';

  protected static $_db_allways_check_bwui = true;

  protected function structure($name = null) {

    $cache = null;
    $key = '';
    if (cache::enabled()) {

      $cache = cache::instance();
      $key = $this->cacheKey(0, $this->_db_name . '_version');

      if ($version = $cache->get($key)) {

        if ($version >= self::version) return false;
      }
    }

    if (self::$_db_allways_check_bwui) {

      self::$_db_allways_check_bwui = false;
      $this->_db_allways_check_structure = false;

      $dbc = sys::dbCheck($this->_db_name);
      $dbc->defineField('created', 'datetime');
      $dbc->defineField('updated', 'datetime');
      $dbc->defineField('key', 'varchar', 32);
      $dbc->defineField('username', 'varchar', 32);
      $dbc->defineField('hash', 'varchar', 255);
      $dbc->defineField('location', 'varchar', 255);
      $dbc->defineField('user_id', 'bigint');
      $dbc->defineField('bygoogle', 'tinyint');
      $dbc->defineField('creds', 'blob');
      $dbc->defineField('auth_expires', 'bigint', null, null, 0);
      $dbc->defineField('strong_auth_user_id', 'bigint', null, null, 0);

      $dbc->defineIndex('idx_bwui_key', '`key`');

      if ($cache) $cache->set($key, self::version);

      return $dbc;
    }

    return false;
  }

  public function garbageCollection() {

    $dt = new DateTime;
    $dt->sub(new DateInterval('P7D'));

    $sql = sprintf('DELETE FROM bwui WHERE DATE( `updated`) < %s', $this->quote($dt->format('Y-m-d')));
    $this->Q($sql);
  }

  public function getByUID(string $uid, $fields = '*') {

    if (strings::isValidMd5($uid)) {

      $key = $this->escape($uid);
      if ($key == $uid) {

        $sql = sprintf(
          'SELECT %s FROM %s WHERE `key` = %s',
          $fields,
          $this->_db_name,
          $this->quote($uid)
        );

        if ($res = $this->Result($sql)) {

          if ($dto = $res->dto()) return $dto;
        }

        if ($id = $this->Insert(['key' => $uid])) return $this->getByID($id);
      } else {

        throw new Exceptions\SecurityViolation;
      }
    } else {

      throw new Exceptions\SecurityViolationMD5;
    }

    return null;
  }

  /**
   * Lookup without creating a record. Authentication restoration must use this
   * method so a missing or revoked credential cannot be recreated.
   */
  public function getByUIDExisting(string $uid, $fields = '*') {
    if (!strings::isValidMd5($uid)) {
      throw new Exceptions\SecurityViolationMD5;
    }

    $sql = sprintf(
      'SELECT %s FROM %s WHERE `key` = %s',
      $fields,
      $this->_db_name,
      $this->quote($uid)
    );

    if ($res = $this->Result($sql)) {
      if ($dto = $res->dto()) return $dto;
    }

    return null;
  }

  public function setAuthExpires(string $uid, int $expires): bool {
    if (!strings::isValidMd5($uid) || $expires < 0) {
      throw new RuntimeException('Invalid BWUI authentication expiry.');
    }

    if ($dto = $this->getByUIDExisting($uid)) {
      return false !== $this->UpdateByID(['auth_expires' => $expires], (int)$dto->id);
    }

    return false;
  }

  /**
   * Bind a BWUI credential together with its fixed expiry and optional strong
   * authentication evidence. The caller should hold withAuthLock().
   */
  public function bindUserAuthentication(
    string $uid,
    int $userId,
    string $username,
    string $location,
    string $hash,
    int $expires,
    int $strongAuthUserId = 0,
    bool $create = true
  ): bool {
    if (!strings::isValidMd5($uid) || $userId <= 0 || $expires <= 0) {
      throw new RuntimeException('Invalid BWUI authentication binding.');
    }

    $dto = $create
      ? $this->getByUID($uid)
      : $this->getByUIDExisting($uid);

    if (!$dto) return false;

    $strongAuthUserId = $strongAuthUserId === $userId
      ? $userId
      : 0;

    return false !== $this->UpdateByID([
      'user_id' => $userId,
      'username' => $username,
      'location' => $location,
      'hash' => $hash,
      'auth_expires' => $expires,
      'strong_auth_user_id' => $strongAuthUserId
    ], (int)$dto->id);
  }

  public function getAuthExpires(string $uid): ?int {
    if ($dto = $this->getByUIDExisting($uid)) {
      return isset($dto->auth_expires) ? (int)$dto->auth_expires : null;
    }

    return null;
  }

  public function revoke(string $uid): bool {
    if (!strings::isValidMd5($uid)) {
      throw new RuntimeException('Invalid BWUI identifier.');
    }

    if ($dto = $this->getByUIDExisting($uid)) {
      return false !== $this->delete((int)$dto->id);
    }

    return true;
  }

  /**
   * Serialize authentication coordination for MariaDB/MyISAM.
   * This opt-in method is not available to SQLite or legacy database paths.
   */
  public function withAuthLock(string $uid, callable $callback): mixed {
    if (!$uid || !strings::isValidMd5($uid)) {
      throw new RuntimeException('Invalid BWUI identifier.');
    }

    if (!($this->db instanceof db)) {
      throw new RuntimeException('BWUI authentication coordination requires MariaDB/MyISAM.');
    }

    $database = $this->Result('SELECT DATABASE() AS `name`')->dto();
    if (!$database || !$database->name) {
      throw new RuntimeException('BWUI authentication coordination could not identify the database.');
    }

    $name = 'bwui-auth:' . substr(hash('sha256', $database->name . ':' . $uid), 0, 40);
    $acquired = $this->Result(sprintf('SELECT GET_LOCK(%s, 5) AS `acquired`', $this->quote($name)))->dto();
    if (!$acquired || (int)$acquired->acquired !== 1) {
      throw new RuntimeException('BWUI authentication coordination is busy.');
    }

    try {
      return $callback($this);
    } finally {
      $released = $this->Result(sprintf('SELECT RELEASE_LOCK(%s) AS `released`', $this->quote($name)))->dto();
      if (!$released || (int)$released->released !== 1) {
        throw new RuntimeException('BWUI authentication lock release could not be verified.');
      }
    }
  }

  /** @disregard P1132 */
  public function Insert($a) {

    $a['created'] = $a['updated'] = self::dbTimeStamp();
    return parent::Insert($a);
  }

  /** @disregard P1132 */
  public function UpdateByID($a, $id) {

    $a['updated'] = self::dbTimeStamp();
    return parent::UpdateByID($a, $id);
  }
}
