<?php

use bravedave\dvc\session;

class config {
  public static $SAMESITE_POLICY = 'Strict';
  public static $SESSION_CACHE_EXPIRE = 180;
}

require __DIR__ . '/../../src/bravedave/dvc/Request.php';
require __DIR__ . '/../../src/bravedave/dvc/session.php';

$_SERVER['SERVER_NAME'] = 'localhost';
ini_set('session.save_path', sys_get_temp_dir());
ini_set('session.cookie_lifetime', '600');
session_id(bin2hex(random_bytes(16)));

function check(bool $condition, string $message): void {
  if (!$condition) throw new RuntimeException($message);
}

try {
  session::set('item', 'first');
  $cookieParams = session_get_cookie_params();
  check($cookieParams['lifetime'] === 600, 'session start must preserve the PHP cookie lifetime');
  check($cookieParams['samesite'] === 'Strict', 'session start must preserve the configured SameSite policy');
  check(session::get('item') === 'first', 'set must update get before close');
  check(session::all()['item'] === 'first', 'set must update all before close');
  check($_SESSION['item'] === 'first', 'set must update the PHP session');

  session::set('item', false);
  check(session::get('item', 'missing') === false, 'set must preserve false values');
  session::set('item', 0);
  check(session::get('item', 'missing') === 0, 'set must preserve zero values');

  session::set('item', null);
  check(session::get('item', 'missing') === 'missing', 'null must immediately remove the value');
  check(!array_key_exists('item', session::all()), 'null must remove the value from all');
  check(!array_key_exists('item', $_SESSION), 'null must remove the value from the PHP session');

  session::set('persisted', 'value');
  session::close();
  session::edit();
  check($_SESSION['persisted'] === 'value', 'set must persist after close and reopen');
  check(!array_key_exists('item', $_SESSION), 'deletion must persist after close and reopen');
} finally {
  session::close();
  session_start();
  session_destroy();
}

echo "PASS: session set regression tests\n";
