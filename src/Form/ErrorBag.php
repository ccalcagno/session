<?php

declare(strict_types=1);

namespace CCalcagno\Session\Form;

use CCalcagno\Session\Config\PresentationConfig;
use CCalcagno\Session\Storage\FlashStorage;

/**
 * Erros de validação por campo, mantidos via flash (vivem até a próxima requisição).
 */
final class ErrorBag
{
    private const KEY = '_errors';

    public function __construct(
        private readonly FlashStorage $flash,
        private readonly PresentationConfig $presentation,
    ) {}

    /**
     * @param array<string, string|list<string>> $errors campo => mensagem(ns)
     */
    public function set(array $errors): void
    {
        $normalized = [];

        foreach ($errors as $field => $messages) {
            $normalized[(string) $field] = array_values(
                array_map(
                    static fn(mixed $message): string => (string) $message,
                    (array) $messages
                )
            );
        }

        $this->flash->set(self::KEY, $normalized);
    }

    /**
     * @return array<string, list<string>>
     */
    public function all(): array
    {
        $errors = $this->flash->get(self::KEY, []);

        return is_array($errors) ? $errors : [];
    }

    public function any(): bool
    {
        return $this->all() !== [];
    }

    public function has(string $field): bool
    {
        return !empty($this->all()[$field]);
    }

    /**
     * @return list<string>
     */
    public function get(string $field): array
    {
        return $this->all()[$field] ?? [];
    }

    public function first(string $field): ?string
    {
        return $this->get($field)[0] ?? null;
    }

    /**
     * Retorna a classe CSS de campo inválido,
     * ou '' se o campo não tem erro.
     */
    public function invalidClass(string $field): string
    {
        return $this->has($field)
            ? $this->presentation->invalidFieldClass
            : '';
    }
}
