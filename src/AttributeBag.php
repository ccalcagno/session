<?php

declare(strict_types=1);

namespace CCalcagno\Session;

/** Dados que ficam na sessão até serem removidos (usuário logado, preferências...). */
final class AttributeBag
{
  public function __construct() {}

  public function set(string $key, mixed $value): void
  {
    $_SESSION[$key] = $value;
  }

  public function get(string $key, mixed $default = null): mixed
  {
    return $_SESSION[$key] ?? $default;
  }

  public function has(string $key): bool
  {
    return array_key_exists($key, $_SESSION[$key]);
  }

  /** Lê e remove. */
  public function pull(string $key, mixed $default = null): mixed
  {
    $value = $this->get($key, $default);
    $this->forget($key);
    return $value;
  }

  public function forget(string $key): void
  {
    unset($_SESSION[$key]);
  }

  public function all(): array
  {
    return $_SESSION;
  }

  public function clear(): void
  {
    $_SESSION = [];
  }
}
