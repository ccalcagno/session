<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests;

use CCalcagno\Session\Session;
use CCalcagno\Session\SessionConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Session::class)]
final class SessionIdleTimeoutTest extends TestCase
{
  private string $savePath;

  protected function setUp(): void
  {
    $this->savePath = sys_get_temp_dir()
      . DIRECTORY_SEPARATOR
      . 'session-tests-'
      . bin2hex(random_bytes(8));

    mkdir($this->savePath, 0700, true);
  }

  protected function tearDown(): void
  {
    foreach (glob($this->savePath . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
      if (is_file($file)) {
        unlink($file);
      }
    }

    if (is_dir($this->savePath)) {
      rmdir($this->savePath);
    }
  }

  public function testExpiredSessionIsDiscarded(): void
  {
    $first = $this->request([
      'timeout' => 60,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 60,
      'id' => $first['id'],
      'action' => 'expire',
    ]);

    self::assertNotSame($first['id'], $second['id']);
    self::assertNull($second['user_id']);
    self::assertIsInt($second['last_activity']);
  }

  public function testActiveSessionPreservesData(): void
  {
    $first = $this->request([
      'timeout' => 60,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 60,
      'id' => $first['id'],
      'action' => 'normal',
    ]);

    self::assertSame($first['id'], $second['id']);
    self::assertSame(123, $second['user_id']);
  }

  public function testIdleTimeoutDisabledPreservesData(): void
  {
    $first = $this->request([
      'timeout' => 0,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 0,
      'id' => $first['id'],
      'action' => 'expire',
    ]);

    self::assertSame($first['id'], $second['id']);
    self::assertSame(123, $second['user_id']);
  }

  private function request(array $data): array
  {
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';

    $script = <<<'PHP'
      <?php

      require $argv[1];

      use CCalcagno\Session\Session;
      use CCalcagno\Session\SessionConfig;

      ini_set('session.use_cookies', '0');
      ini_set('session.use_strict_mode', '0');
      ini_set('session.gc_probability', '0');

      $config = new SessionConfig(
          idleTimeout: (int) $argv[3],
          absoluteTimeout: (int) $argv[6],
          bindUserAgent: $argv[7] === '1',
          savePath: $argv[2],
          secure: false
      );

      $_SERVER['HTTP_USER_AGENT'] = $argv[8];

      $action = $argv[5];

      if ($argv[4] !== '') {
          session_id($argv[4]);
      }

      // Prepara uma sessão antiga antes de inicializar a biblioteca.
      if ($action === 'expire') {
          session_name($config->name);
          session_save_path($config->savePath);

          if (!session_start()) {
              throw new RuntimeException('Falha ao preparar a sessão de teste.');
          }

          $_SESSION['_last_activity'] = time() - 100;

          session_write_close();
      }

      if ($action === 'absolute_expire') {
        session_name($config->name);
        session_save_path($config->savePath);

        if (!session_start()) {
            throw new RuntimeException('Falha ao preparar a sessão de teste.');
        }

        $_SESSION['_created_at'] = time() - 100;
        $_SESSION['_last_activity'] = time();

        session_write_close();
      }

      if (in_array($action, ['missing', 'invalid'], true)) {
        session_name($config->name);
        session_save_path($config->savePath);

        if (!session_start()) {
            throw new RuntimeException('Falha ao preparar a sessão de teste.');
        }

        if ($action === 'missing') {
            unset($_SESSION['_last_activity']);
        } else {
            $_SESSION['_last_activity'] = 'invalid';
        }

        session_write_close();
      }

      // Inicializa a biblioteca normalmente.
      $session = Session::start($config);

      if ($action === 'initialize') {
          $session->attributes->set('user_id', 123);
      }

      echo json_encode([
          'id' => session_id(),
          'user_id' => $session->attributes->get('user_id'),
          'last_activity' => $_SESSION['_last_activity'] ?? null,
          'created_at' => $_SESSION['_created_at'] ?? null,
      ], JSON_THROW_ON_ERROR);
      PHP;

    $scriptPath = $this->savePath . DIRECTORY_SEPARATOR . 'request.php';

    file_put_contents($scriptPath, $script);

    $command = [
      PHP_BINARY,
      $scriptPath,
      $autoload,
      $this->savePath,
      (string) $data['timeout'],
      $data['id'] ?? '',
      $data['action'],
      (string) ($data['absolute_timeout'] ?? 28800),
      ($data['bind_user_agent'] ?? true) ? '1' : '0',
      $data['user_agent'] ?? 'TestBrowser/1.0',
    ];

    $process = proc_open(
      $command,
      [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
      ],
      $pipes
    );

    if (!is_resource($process)) {
      throw new \RuntimeException('Não foi possível iniciar o processo PHP.');
    }

    fclose($pipes[0]);

    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);

    fclose($pipes[1]);
    fclose($pipes[2]);

    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
      throw new \RuntimeException($error);
    }

    return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
  }

  public function testSessionWithoutLastActivityIsDiscarded(): void
  {
    $first = $this->request([
      'timeout' => 60,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 60,
      'id' => $first['id'],
      'action' => 'missing',
    ]);

    self::assertNotSame($first['id'], $second['id']);
    self::assertNull($second['user_id']);
    self::assertIsInt($second['last_activity']);
  }

  public function testSessionWithInvalidLastActivityIsDiscarded(): void
  {
    $first = $this->request([
      'timeout' => 60,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 60,
      'id' => $first['id'],
      'action' => 'invalid',
    ]);

    self::assertNotSame($first['id'], $second['id']);
    self::assertNull($second['user_id']);
    self::assertIsInt($second['last_activity']);
  }

  public function testExpiredAbsoluteTimeoutDiscardsSession(): void
  {
    $first = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 60,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 60,
      'id' => $first['id'],
      'action' => 'absolute_expire',
    ]);

    self::assertNotSame($first['id'], $second['id']);
    self::assertNull($second['user_id']);
    self::assertIsInt($second['created_at']);
  }

  public function testActiveAbsoluteTimeoutPreservesSession(): void
  {
    $first = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 60,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 60,
      'id' => $first['id'],
      'action' => 'normal',
    ]);

    self::assertSame($first['id'], $second['id']);
    self::assertSame(123, $second['user_id']);
    self::assertSame($first['created_at'], $second['created_at']);
  }

  public function testAbsoluteTimeoutCanBeDisabled(): void
  {
    $first = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 0,
      'action' => 'initialize',
    ]);

    $second = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 0,
      'id' => $first['id'],
      'action' => 'absolute_expire',
    ]);

    self::assertSame($first['id'], $second['id']);
    self::assertSame(123, $second['user_id']);
  }

  public function testDifferentUserAgentDiscardsSession(): void
  {
    $first = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 600,
      'action' => 'initialize',
      'user_agent' => 'Browser A',
    ]);

    $second = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 600,
      'id' => $first['id'],
      'action' => 'normal',
      'user_agent' => 'Browser B',
    ]);

    self::assertNotSame($first['id'], $second['id']);
    self::assertNull($second['user_id']);
  }

  public function testSameUserAgentPreservesSession(): void
  {
    $first = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 600,
      'action' => 'initialize',
      'user_agent' => 'Browser A',
    ]);

    $second = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 600,
      'id' => $first['id'],
      'action' => 'normal',
      'user_agent' => 'Browser A',
    ]);

    self::assertSame($first['id'], $second['id']);
    self::assertSame(123, $second['user_id']);
  }

  public function testUserAgentBindingCanBeDisabled(): void
  {
    $first = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 600,
      'bind_user_agent' => false,
      'action' => 'initialize',
      'user_agent' => 'Browser A',
    ]);

    $second = $this->request([
      'timeout' => 300,
      'absolute_timeout' => 600,
      'bind_user_agent' => false,
      'id' => $first['id'],
      'action' => 'normal',
      'user_agent' => 'Browser B',
    ]);

    self::assertSame($first['id'], $second['id']);
    self::assertSame(123, $second['user_id']);
  }
}
