<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests;

use CCalcagno\Session\Session;
use CCalcagno\Session\SessionConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Session::class)]
#[CoversClass(SessionConfig::class)]
final class SessionDestroyCookieTest extends TestCase
{
  private string $directory;
  private mixed $server = null;
  private string $address;

  protected function setUp(): void
  {
    $this->directory = sys_get_temp_dir()
      . DIRECTORY_SEPARATOR
      . 'session-cookie-tests-'
      . bin2hex(random_bytes(8));

    mkdir($this->directory, 0777, true);

    $socket = stream_socket_server(
      'tcp://127.0.0.1:0',
      $errno,
      $error
    );

    if ($socket === false) {
      self::fail("Não foi possível reservar uma porta: {$error}");
    }

    $socketName = stream_socket_get_name($socket, false);
    fclose($socket);

    $port = (int) substr($socketName, strrpos($socketName, ':') + 1);

    $this->address = "127.0.0.1:{$port}";

    $autoload = var_export(
      dirname(__DIR__) . '/vendor/autoload.php',
      true
    );

    $savePath = var_export($this->directory, true);

    $router = <<<PHP
        <?php

        require {$autoload};

        use CCalcagno\\Session\\Session;
        use CCalcagno\\Session\\SessionConfig;

        \$config = new SessionConfig(
            name: 'test_session',
            idleTimeout: 0,
            absoluteTimeout: 0,
            cookieLifetime: 3600,
            path: '/app',
            domain: 'example.test',
            secure: false,
            httpOnly: true,
            sameSite: 'Strict',
            savePath: {$savePath},
        );

        \$session = Session::start(\$config);

        \$action = \$_GET['action'] ?? 'destroy';

        if (\$action === 'destroy_after_output') {
            \$session->attributes->set('user_id', 123);

            echo 'output';

            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            flush();

            try {
                \$session->destroy();

                echo json_encode([
                    'destroyed' => true,
                ]);
            } catch (RuntimeException \$exception) {
                echo json_encode([
                    'exception' => get_class(\$exception),
                    'message' => \$exception->getMessage(),
                    'session_active' => session_status() === PHP_SESSION_ACTIVE,
                    'user_id' => \$session->attributes->get('user_id'),
                    'instance_valid' => Session::instance() === \$session,
                ]);
            }

            exit;
        }

        \$session->destroy();

        echo 'destroyed';
        PHP;

    file_put_contents(
      $this->directory . '/router.php',
      $router
    );

    $this->server = proc_open(
      [
        PHP_BINARY,
        '-d',
        'output_buffering=0',
        '-S',
        $this->address,
        '-t',
        $this->directory,
        $this->directory . '/router.php',
      ],
      [
        0 => ['pipe', 'r'],
        1 => ['file', $this->directory . '/server.log', 'a'],
        2 => ['file', $this->directory . '/server-error.log', 'a'],
      ],
      $pipes,
      $this->directory
    );

    if (!is_resource($this->server)) {
      self::fail('Não foi possível iniciar o servidor PHP.');
    }

    fclose($pipes[0]);

    $this->waitForServer();
  }

  protected function tearDown(): void
  {
    if (is_resource($this->server)) {
      proc_terminate($this->server);
      proc_close($this->server);
    }

    foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*') as $file) {
      if (is_file($file)) {
        unlink($file);
      }
    }

    rmdir($this->directory);
  }

  public function testDestroyExpiresSessionCookie(): void
  {
    $context = stream_context_create([
      'http' => [
        'ignore_errors' => true,
        'timeout' => 5,
      ],
    ]);

    $response = file_get_contents(
      'http://' . $this->address . '/',
      false,
      $context
    );

    self::assertSame('destroyed', $response);

    $cookieHeaders = array_values(array_filter(
      $http_response_header ?? [],
      static fn(string $header): bool =>
      stripos($header, 'Set-Cookie:') === 0
    ));

    self::assertNotEmpty(
      $cookieHeaders,
      'Nenhum cabeçalho Set-Cookie foi enviado.'
    );

    $expiredHeaders = array_values(array_filter(
      $cookieHeaders,
      static function (string $header): bool {
        if (!preg_match('/Expires=([^;]+)/i', $header, $matches)) {
          return false;
        }

        $expires = strtotime($matches[1]);

        return $expires !== false && $expires < time();
      }
    ));

    self::assertNotEmpty(
      $expiredHeaders,
      'O cookie não foi enviado com uma data de expiração passada.'
    );

    $cookie = implode('; ', $expiredHeaders);

    self::assertStringContainsString('test_session=', $cookie);
    self::assertMatchesRegularExpression('/;\s*path=\/app/i', $cookie);
    self::assertMatchesRegularExpression('/;\s*domain=example\.test/i', $cookie);
    self::assertMatchesRegularExpression('/;\s*httponly/i', $cookie);
    self::assertMatchesRegularExpression('/;\s*samesite=strict/i', $cookie);

    self::assertDoesNotMatchRegularExpression(
      '/;\s*Secure(?:;|$)/i',
      $cookie
    );
  }

  public function testDestroyThrowsWhenHeadersHaveBeenSent(): void
  {
    $context = stream_context_create([
      'http' => [
        'ignore_errors' => true,
        'timeout' => 5,
      ],
    ]);

    $response = file_get_contents(
      'http://' . $this->address . '/?action=destroy_after_output',
      false,
      $context
    );

    self::assertIsString($response);

    self::assertStringStartsWith('output', $response);

    $json = substr($response, strlen('output'));

    $result = json_decode(
      $json,
      true,
      512,
      JSON_THROW_ON_ERROR
    );

    self::assertSame(\RuntimeException::class, $result['exception']);

    self::assertStringContainsString(
      'Não é possível destruir a sessão: saída enviada em',
      $result['message']
    );

    self::assertTrue($result['session_active']);
    self::assertSame(123, $result['user_id']);
    self::assertTrue($result['instance_valid']);
  }

  private function waitForServer(): void
  {
    $deadline = microtime(true) + 5;

    do {
      $socket = @fsockopen(
        '127.0.0.1',
        (int) substr($this->address, strrpos($this->address, ':') + 1),
        $errno,
        $error,
        0.1
      );

      if ($socket !== false) {
        fclose($socket);
        return;
      }

      usleep(50_000);
    } while (microtime(true) < $deadline);

    self::fail('O servidor PHP não iniciou dentro do tempo esperado.');
  }
}
