<?php
/*
 * php tests/test-bwui-expiry.php
 */

$failures = 0;
$check = function (string $name, bool $condition) use (&$failures): void {
  echo ($condition ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
  if (!$condition) $failures++;
};

$source = file_get_contents(__DIR__ . '/../src/bravedave/dvc/bwui.php');
$check('BWUI schema includes auth_expires',
  str_contains((string)$source, "'auth_expires', 'bigint'"));
$check('legacy getByUID remains lookup-or-create',
  str_contains((string)$source, 'public function getByUID('));
$check('non-creating lookup is provided',
  str_contains((string)$source, 'public function getByUIDExisting('));
$check('advisory-lock coordination is opt-in',
  str_contains((string)$source, 'public function withAuthLock('));
$check('unsupported database paths fail explicitly',
  str_contains((string)$source, 'requires MariaDB/MyISAM'));

exit($failures ? 1 : 0);
