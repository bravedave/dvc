<?php
namespace dvc\dao {
  class bwui {
    public function getByUID(string $uid): object {
      return (object)['key' => $uid];
    }
  }
}

namespace bravedave\dvc {
  function setcookie(string $name, string $value, array $options): bool {
    $GLOBALS['bwuiCookie'] = [$name, $value, $options];
    return true;
  }
}

namespace {
/*
 * php tests/test-bwui-expiry.php
 */

class config {
  public static float $COOKIE_AUTHENTICATION_EXPIRES_DAYS = 1;
  public static string $SAMESITE_POLICY = 'Lax';
}

$failures = 0;
$check = function (string $name, bool $condition) use (&$failures): void {
  echo ($condition ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
  if (!$condition) $failures++;
};

$source = file_get_contents(__DIR__ . '/../src/bravedave/dvc/bwui.php');
$check('BWUI schema includes auth_expires',
  str_contains((string)$source, "'auth_expires', 'bigint'"));
$check('BWUI schema includes strong_auth_user_id',
  str_contains((string)$source, "'strong_auth_user_id', 'bigint'"));
$check('coordinated binding writes strong evidence',
  str_contains((string)$source, "'strong_auth_user_id' => \$strongAuthUserId"));
$check('legacy getByUID remains lookup-or-create',
  str_contains((string)$source, 'public function getByUID('));
$check('non-creating lookup is provided',
  str_contains((string)$source, 'public function getByUIDExisting('));
$check('advisory-lock coordination is opt-in',
  str_contains((string)$source, 'public function withAuthLock('));
$check('unsupported database paths fail explicitly',
  str_contains((string)$source, 'requires MariaDB/MyISAM'));

require __DIR__ . '/../src/bravedave/dvc/user.php';
$_COOKIE['_bwui'] = str_repeat('a', 32);
$before = time();
$uid = \bravedave\dvc\user::uid();
[$name, $value, $options] = $GLOBALS['bwuiCookie'];
$check('BWUI cookie uses the existing identifier', $name === '_bwui' && $uid === $_COOKIE['_bwui'] && $value === $uid);
$check('BWUI cookie is HttpOnly and Secure', $options['httponly'] === true && (bool)$options['secure']);
$check('BWUI cookie retains its path and SameSite policy', $options['path'] === '/' && $options['samesite'] === 'Lax');
$check('BWUI cookie retains its configured lifetime', $options['expires'] >= $before + 86400 && $options['expires'] <= time() + 86400);

exit($failures ? 1 : 0);
}
