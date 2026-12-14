<?php

declare(strict_types=1);

namespace CCalcagno\Session\Storage;

/**
 * Dados genéricos que vivem até a próxima requisição.
 */
final class FlashStorage
{
    private const STORAGE_KEY = '_flash';

    public function __construct()
    {
        if (!isset($_SESSION[self::STORAGE_KEY])) {
            $_SESSION[self::STORAGE_KEY] = [
                'old' => [],
                'new' => [],
            ];
        }
    }

    /**
     * Descarta os 'old' da requisição anterior e promove os 'new' para 'old'.
     */
    public function age(): void
    {
        $this->assertAvailable();

        $_SESSION[self::STORAGE_KEY]['old'] = $_SESSION[self::STORAGE_KEY]['new'] ?? [];
        $_SESSION[self::STORAGE_KEY]['new'] = [];
    }

    /**
     * Grava um dado flash para a PRÓXIMA requisição.
     */
    public function set(string $key, mixed $value): void
    {
        $this->assertAvailable();

        $_SESSION[self::STORAGE_KEY]['new'][$key] = $value;
    }

    /**
     * Adiciona um item a um array flash para a PRÓXIMA requisição.
     *
     * @throws \UnexpectedValueException se a chave já tiver um valor que não é array
     */
    public function add(string $key, mixed $value): void
    {
        $this->assertAvailable();

        $new = &$_SESSION[self::STORAGE_KEY]['new'];

        if (array_key_exists($key, $new) && !is_array($new[$key])) {
            throw new \UnexpectedValueException(
                sprintf(
                    'O valor flash "%s" precisa ser um array para receber novos itens.',
                    $key
                )
            );
        }

        $new[$key] ??= [];
        $new[$key][] = $value;
    }

    /**
     * Verifica se existe o dado flash na requisição atual.
     */
    public function has(string $key): bool
    {
        $this->assertAvailable();

        return array_key_exists(
            $key,
            $_SESSION[self::STORAGE_KEY]['old']
        );
    }

    /**
     * Lê o dado flash quantas vezes precisar na requisição atual.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->has($key)
            ? $_SESSION[self::STORAGE_KEY]['old'][$key]
            : $default;
    }

    /**
     * Remove um dado flash da requisição atual.
     */
    public function forget(string $key): void
    {
        $this->assertAvailable();

        unset($_SESSION[self::STORAGE_KEY]['old'][$key]);
    }

    /**
     * Remove todos os dados flash, mantendo a estrutura da sessão.
     */
    public function flush(): void
    {
        $this->assertAvailable();

        $_SESSION[self::STORAGE_KEY] = [
            'old' => [],
            'new' => [],
        ];
    }

    /**
     * Mantém os dados flash atuais vivos por mais um redirect.
     */
    public function reflash(): void
    {
        $this->assertAvailable();

        $_SESSION[self::STORAGE_KEY]['new'] = array_merge(
            $_SESSION[self::STORAGE_KEY]['old'] ?? [],
            $_SESSION[self::STORAGE_KEY]['new'] ?? []
        );
    }

    /**
     * Retorna todos os dados flash disponíveis na requisição atual.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $this->assertAvailable();

        return $_SESSION[self::STORAGE_KEY]['old'] ?? [];
    }

    private function assertAvailable(): void
    {
        if (!is_array($_SESSION[self::STORAGE_KEY] ?? null)) {
            throw new \LogicException(
                'As mensagens flash não estão disponíveis: a sessão não foi iniciada ou já foi destruída.'
            );
        }
    }
}
