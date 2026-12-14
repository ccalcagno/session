<?php

declare(strict_types=1);

namespace CCalcagno\Session\Storage;

/**
 * Dados que ficam na sessão até serem removidos
 * (usuário logado, preferências...).
 */
final class AttributeStorage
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
        $this->assertAvailable();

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
        $this->assertAvailable();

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
        $this->assertAvailable();

        unset($_SESSION[self::STORAGE_KEY][$key]);
    }

    public function all(): array
    {
        $this->assertAvailable();

        return $_SESSION[self::STORAGE_KEY];
    }

    public function clear(): void
    {
        $this->assertAvailable();

        $_SESSION[self::STORAGE_KEY] = [];
    }

    private function assertAvailable(): void
    {
        if (!is_array($_SESSION[self::STORAGE_KEY] ?? null)) {
            throw new \LogicException(
                'Os atributos da sessão não estão disponíveis: a sessão não foi iniciada ou já foi destruída.'
            );
        }
    }
}
