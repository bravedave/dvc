<?php
/*
 * Copyright (c) 2026 David Bray
 * Licensed under the MIT License. See LICENSE file for details.
*/

namespace bravedave\dvc;

use config;

class session {

  // THE only instance of the class
  protected static self $instance;
  protected $__session = [];
  protected $open = false;
  protected ?string $domain = null;

  protected function __construct() {

    $CookieParams = session_get_cookie_params();

    if (!is_null($this->domain)) $CookieParams['domain'] = $this->domain;

    $CookieParams['secure'] = !(Request::get()->ServerIsLocal() || Request::get()->ClientIsLocal());

    if ((float)phpversion() < 7.3) {

      $CookieParams['path'] = '/; samesite=' . config::$SAMESITE_POLICY;

      session_set_cookie_params(
        $CookieParams['lifetime'],
        $CookieParams['path'],
        $CookieParams['domain'],
        $CookieParams['secure'],
        $CookieParams['httponly']
      );
    } else {

      $CookieParams['path'] = '/';
      $CookieParams['samesite'] = config::$SAMESITE_POLICY;
      $CookieParams['secure'] = 1;

      session_set_cookie_params($CookieParams);
    }

    session_cache_expire(config::$SESSION_CACHE_EXPIRE);
    self::_session_start();
    $this->_session_regenerate();

    $this->__session = $_SESSION;

    session_write_close();
  }

  protected function __destroy() {

    if ($this->open) session_write_close();
  }

  protected static function _session_start(): bool {

    $previousHandler = null;
    $previousHandler = set_error_handler(function ($severity, $message, $file, $line) use (&$previousHandler) {

      if (str_contains($message, 'session_start(): Session ID is too long or contains illegal characters')) {

        $sessionId = session_id();
        logger::warn(sprintf(
          'Invalid session ID: name=%s length=%d value=%s',
          session_name(),
          strlen($sessionId),
          json_encode($sessionId, JSON_INVALID_UTF8_SUBSTITUTE)
        ));

        sys::notifySupport('Invalid session ID', sprintf('check the server logs for details (%s)', Request::get()->getServerName()));
      }

      return $previousHandler ? $previousHandler($severity, $message, $file, $line) : false;
    });

    try {

      session_set_cookie_params([
        'lifetime' => 0,
        'samesite' => 'Lax'
      ]);

      return session_start();
    } finally {

      restore_error_handler();
    }
  }

  protected function _session_regenerate(): void {

    if (!isset($_SESSION['_last_regen'])) {

      $_SESSION['_last_regen'] = time();
      session_regenerate_id(true);
    } elseif (time() - $_SESSION['_last_regen'] > 300) {

      $_SESSION['_last_regen'] = time();
      session_regenerate_id(true);
    }
  }

  protected function _all() : array {

    return $this->__session;
  }

  protected function _edit() {

    if (!$this->open) {

      session_cache_expire(config::$SESSION_CACHE_EXPIRE);
      self::_session_start();
      $this->_session_regenerate();
      $this->open = true;
    }
  }

  protected function _get(string $var, $default = '') {

    if (isset($this->__session[$var])) return $this->__session[$var];
    return $default;
  }

  protected function _set(string $var, $val = null): void {

    $this->_edit();
    if (is_null($val)) {

      unset($_SESSION[$var], $this->__session[$var]);
    } else {

      $_SESSION[$var] = $val;
      $this->__session[$var] = $val;
    }
  }

  protected function _close() {

    if (!isset(self::$instance)) self::$instance = new self;

    if ($this->open) {

      $this->__session = $_SESSION;  // re-read session
      $this->open = false;
      session_write_close();
    }
  }

  public static function all() : array {

    if (!isset(self::$instance)) self::$instance = new self;
    return self::$instance->_all();
  }

  public static function get(string $var, $default = '') {

    if (!isset(self::$instance)) self::$instance = new self;
    return self::$instance->_get($var, $default);
  }

  public static function set(string $var, $val = null) {

    if (!isset(self::$instance)) self::$instance = new self;
    self::$instance->_set($var, $val);
  }

  public static function edit(): void {

    if (!isset(self::$instance)) self::$instance = new self;
    self::$instance->_edit();
  }

  public static function close(): void {

    if (!isset(self::$instance)) self::$instance = new self;
    self::$instance->_close();
  }

  public static function destroy(string $msg = ''): void {

    self::close();

    self::_session_start();
    session_destroy();

    if ($msg) logger::info(sprintf('<%s> %s', $msg, logger::caller()));
  }

  public function domain($domain = null) {

    $ret =  $this->domain;
    if (!is_null($domain)) $this->domain = $domain;
    return ($ret);
  }
}
