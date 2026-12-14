<?php

declare(strict_types=1);

namespace CCalcagno\Session\Traits;

use CCalcagno\Session\Storage\AttributeStorage;

/**
 * Atalhos para os atributos da sessão, usados diretamente em Session.
 *
 * @property-read AttributeStorage $attributes
 */
trait HasAttributes
{
    public function set(string $key, mixed $value): void
    {
        $this->attributes->set($key, $value);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->attributes->get($key, $default);
    }

    public function has(string $key): bool
    {
        return $this->attributes->has($key);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        return $this->attributes->pull($key, $default);
    }

    public function forget(string $key): void
    {
        $this->attributes->forget($key);
    }

    public function all(): array
    {
        return $this->attributes->all();
    }

    public function clear(): void
    {
        $this->attributes->clear();
    }
}
