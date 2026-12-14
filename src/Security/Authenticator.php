<?php

declare(strict_types=1);

namespace CCalcagno\Session\Security;

use CCalcagno\Session\Config\SessionConfig;
use CCalcagno\Session\Storage\AttributeStorage;

/**
 * Login: guarda os dados do usuário logado na sessão e os recupera depois.
 *
 * Depende só do que usa: os atributos, o CSRF, a configuração e uma função para
 * renovar o ID da sessão. Não conhece a classe Session.
 *
 * Login e logout renovam o ID da sessão (contra session fixation) e o token CSRF.
 */
final class Authenticator
{
    /**
     * @param \Closure(): void $renewId função que renova o ID da sessão
     */
    public function __construct(
        private readonly AttributeStorage $attributes,
        private readonly CsrfManager $csrf,
        private readonly SessionConfig $config,
        private readonly \Closure $renewId,
    ) {}

    /**
     * Registra o usuário como logado nesta sessão.
     *
     * Não guarde segredos (como hash de senha) nos dados: eles ficam no armazenamento da sessão.
     *
     * @param array<string, mixed> $user dados do usuário
     *
     * @throws \InvalidArgumentException se os dados estiverem vazios
     */
    public function login(array $user): void
    {
        if ($user === []) {
            throw new \InvalidArgumentException('Os dados do usuário não podem estar vazios.');
        }

        ($this->renewId)();
        $this->csrf->regenerate();
        $this->attributes->set($this->config->authKey, $user);
    }

    /**
     * Remove o usuário da sessão e renova o ID e o token CSRF.
     * Para encerrar a sessão por completo, use Session::destroy().
     */
    public function logout(): void
    {
        $this->attributes->forget($this->config->authKey);

        ($this->renewId)();
        $this->csrf->regenerate();
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    /**
     * Dados do usuário logado, ou null se ninguém estiver logado.
     *
     * @return array<string, mixed>|null
     */
    public function user(): ?array
    {
        $user = $this->attributes->get($this->config->authKey);

        return is_array($user) ? $user : null;
    }

    /**
     * Identificador do usuário logado (campo definido em SessionConfig::$userIdKey).
     */
    public function id(): int|string|null
    {
        $id = $this->user()[$this->config->userIdKey] ?? null;

        return is_int($id) || is_string($id) ? $id : null;
    }
}
