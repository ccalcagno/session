<?php

declare(strict_types=1);

namespace CCalcagno\Session;

/**
 * Dados que ficam na sessão até serem removidos
 * (usuário logado, preferências...).
 */
final class AttributeBag
{
  private const STORAGE_KEY = '_attributes';

  public function __construct()
  {
    if (!isset($_SESSION[self::STORAGE_KEY])) {
      $_SESSION[self::STORAGE_KEY] = [];
    }
  }

  public function set(string $key, mixed $value): void
  {
    $_SESSION[self::STORAGE_KEY][$key] = $value;
  }

  public function get(string $key, mixed $default = null): mixed
  {
    return $this->has($key)
      ? $_SESSION[self::STORAGE_KEY][$key]
      : $default;
  }

  public function has(string $key): bool
  {
    return array_key_exists($key, $_SESSION[self::STORAGE_KEY]);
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
    unset($_SESSION[self::STORAGE_KEY][$key]);
  }

  public function all(): array
  {
    return $_SESSION[self::STORAGE_KEY];
  }

  public function clear(): void
  {
    $_SESSION[self::STORAGE_KEY] = [];
  }
}
