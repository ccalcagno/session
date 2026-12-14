<?php

declare(strict_types=1);

namespace CCalcagno\Session;

use CCalcagno\Session\Concerns\HasAttributes;

final class Session
{
  use HasAttributes;

  public readonly AttributeBag $attributes;
  public readonly FlashBag $flash;
  public readonly SessionConfig $config;

  private static ?self $instance = null;

  private function __construct(SessionConfig $config)
  {
    $this->config = $config;;
  }

  private function __clone() {}

  public static function start(SessionConfig $config): self
  {
    if (self::$instance !== null) {
      throw new \LogicException('A sessão já foi iniciada. Use Session::instance() para obtê-la;');
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
      throw new \LogicException('A sessão já foi iniciada fora de Session::start().');
    }

    if (headers_sent($file, $line)) {
      throw new \RuntimeException("Não é possível iniciar a sessão: saída enviada em {$file}:{$line}.");
    }

    ini_set('session.use_strict_mode', '1');   // recusa IDs que o servidor não criou
    ini_set('session.use_cookies', '1');
    ini_set('session.use_only_cookies', '1');  // nunca aceita ID pela URL
    ini_set('session.use_trans_sid', '0');

    if ($config->idleTimeout > 0) {
      ini_set('session.gc_maxlifetime', (string) $config->idleTimeout);
    }

    if ($config->savePath !== null) {
      session_save_path($config->savePath);
    }

    session_name($config->name);
    session_set_cookie_params($config->cookieParams());

    if (!session_start()) {
      throw new \RuntimeException('Falha ao iniciar a sessão.');
    }

    $session = new self($config);
    $session->boot();

    return self::$instance = $session;
  }

  public static function instance(): self
  {
    return self::$instance
      ?? throw new \LogicException('A sessão ainda não foi iniciada. Chame Session::start() no bootstrap.');
  }

  private function boot(): void
  {
    $this->attributes = new AttributeBag();
    $this->flash = new FlashBag();
    $this->flash->age();
  }
}
