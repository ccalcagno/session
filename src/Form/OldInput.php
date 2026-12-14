<?php

declare(strict_types=1);

namespace CCalcagno\Session\Form;

use CCalcagno\Session\Storage\FlashStorage;

/**
 * Valores enviados no formulário anterior, mantidos via flash.
 */
final class OldInput
{
    private const KEY = '_old_input';

    public function __construct(
        private readonly FlashStorage $flash
    ) {}

    /**
     * Guarda os dados para a PRÓXIMA requisição, sem os campos sensíveis.
     *
     * @param array<string, mixed> $input
     * @param list<string>         $except campos que nunca devem voltar ao formulário
     */
    public function set(
        array $input,
        array $except = ['password', 'password_confirmation', '_token']
    ): void {
        $this->flash->set(
            self::KEY,
            array_diff_key($input, array_flip($except))
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $input = $this->flash->get(self::KEY, []);

        return is_array($input) ? $input : [];
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $input = $this->all();

        return array_key_exists($key, $input) ? $input[$key] : $default;
    }
}
