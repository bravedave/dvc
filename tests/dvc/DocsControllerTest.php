<?php
/*
 * Regression coverage for docs controller file containment.
 * run from the repository root: php tests/dvc/DocsControllerTest.php
 */

require __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../../src/bravedave/fallback/Controller.php';

use bravedave\dvc\controller\docs;

final class DocsControllerTest {

  private int $passed = 0;
  private array $failed = [];
  private string $base;
  private string $views;
  private string $evil;

  function __construct() {

    $this->base = sys_get_temp_dir() . '/dvc-docs-test-' . bin2hex(random_bytes(4));
    $this->views = $this->base . '/views/docs';
    $this->evil = $this->base . '/evil';

    self::must(mkdir($this->views, 0777, true), 'mkdir docs views');
    self::must(mkdir($this->evil, 0777, true), 'mkdir evil');
    self::must(file_put_contents($this->views . '/valid.php', '<?php echo "valid";'), 'valid.php');
    self::must(file_put_contents($this->views . '/valid.md', '# Valid'), 'valid.md');
    self::must(file_put_contents($this->evil . '/secret.php', '<?php echo "secret";'), 'secret.php');
    self::must(file_put_contents($this->evil . '/secret.md', '# Secret'), 'secret.md');

    if (!symlink($this->evil . '/secret.php', $this->views . '/escape.php')) {
      throw new RuntimeException('test setup failed: escape.php symlink');
    }

    if (!symlink($this->evil . '/secret.md', $this->views . '/escape.md')) {
      throw new RuntimeException('test setup failed: escape.md symlink');
    }
  }

  private static function must(mixed $result, string $what): void {

    if ($result === false) throw new RuntimeException('test setup failed: ' . $what);
  }

  private function assertTrue(bool $condition, string $message): void {

    if ($condition) {
      $this->passed++;
    } else {
      $this->failed[] = $message;
    }
  }

  function testValidPhpAndMarkdownAreAllowed(): void {

    $this->assertTrue(
      docs::isAllowedDocFile($this->views . '/valid.php', $this->base, []),
      'valid in-root php file should be allowed'
    );
    $this->assertTrue(
      docs::isAllowedDocFile($this->views . '/valid.md', $this->base, []),
      'valid in-root markdown file should be allowed'
    );
  }

  function testTraversalOutsideRootIsRejected(): void {

    $candidate = $this->views . '/../../evil/secret.php';
    $this->assertTrue(
      !docs::isAllowedDocFile($candidate, $this->base, []),
      'direct traversal candidate should be rejected'
    );

    $candidate = $this->evil . '/secret.md';
    $this->assertTrue(
      !docs::isAllowedDocFile($candidate, $this->base, []),
      'arbitrary markdown outside allowed roots should be rejected'
    );

    $this->assertTrue(
      !docs::isAllowedDocFile('/etc/hostname', $this->base, []),
      'absolute file outside allowed roots should be rejected'
    );
  }

  function testSymlinkEscapeIsRejected(): void {

    $this->assertTrue(
      !docs::isAllowedDocFile($this->views . '/escape.php', $this->base, []),
      'php symlink resolving outside allowed roots should be rejected'
    );
    $this->assertTrue(
      !docs::isAllowedDocFile($this->views . '/escape.md', $this->base, []),
      'markdown symlink resolving outside allowed roots should be rejected'
    );
  }

  private function cleanup(string $path): void {

    if (is_link($path) || is_file($path)) {
      unlink($path);
    } elseif (is_dir($path)) {
      foreach (scandir($path) as $entry) {
        if ($entry !== '.' && $entry !== '..') $this->cleanup($path . '/' . $entry);
      }
      rmdir($path);
    }
  }

  function run(): int {

    foreach (get_class_methods($this) as $method) {

      if (!str_starts_with($method, 'test')) continue;

      try {
        $this->$method();
      } catch (\Throwable $e) {
        $this->failed[] = sprintf('%s threw: %s', $method, $e->getMessage());
      }
    }

    $this->cleanup($this->base);

    printf("%d passed, %d failed\n", $this->passed, count($this->failed));
    foreach ($this->failed as $message) printf("FAIL: %s\n", $message);

    return $this->failed ? 1 : 0;
  }
}

exit((new DocsControllerTest)->run());
