<?php

declare(strict_types=1);

namespace CCalcagno\Session\Security;

use CCalcagno\Session\Config\SessionConfig;

/**
 * Política de validade da sessão: expiração por inatividade, tempo absoluto e User-Agent.
 *
 * As funções recebem e devolvem o array da sessão, sem tocar em $_SESSION nem em
 * funções session_*. Por isso são puras e fáceis de testar.
 */
final class SessionLifetime
{
    public const LAST_ACTIVITY_KEY = '_last_activity';
    public const CREATED_AT_KEY = '_created_at';
    public const USER_AGENT_KEY = '_user_agent_hash';

    public function __construct(
        private readonly SessionConfig $config,
    ) {}

    /**
     * Indica se a sessão deve ser descartada. Uma sessão recém-criada
     * (sem registro de criação) nunca é considerada expirada.
     *
     * @param array<string, mixed> $session
     */
    public function isExpired(array $session, int $now, string $userAgentHash): bool
    {
        if (!array_key_exists(self::CREATED_AT_KEY, $session)) {
            return false;
        }

        $lastActivity = $session[self::LAST_ACTIVITY_KEY] ?? null;
        $createdAt = $session[self::CREATED_AT_KEY];

        if (
            $this->config->idleTimeout > 0
            && (!is_int($lastActivity) || ($now - $lastActivity) > $this->config->idleTimeout)
        ) {
            return true;
        }

        if (
            $this->config->absoluteTimeout > 0
            && (!is_int($createdAt) || ($now - $createdAt) > $this->config->absoluteTimeout)
        ) {
            return true;
        }

        if ($this->config->bindUserAgent) {
            $stored = $session[self::USER_AGENT_KEY] ?? null;

            return !is_string($stored) || !hash_equals($stored, $userAgentHash);
        }

        return false;
    }

    /**
     * Registra a atividade desta requisição.
     *
     * @param array<string, mixed> $session
     *
     * @return array<string, mixed> sessão atualizada
     */
    public function touch(array $session, int $now, string $userAgentHash): array
    {
        $session[self::LAST_ACTIVITY_KEY] = $now;
        $session[self::CREATED_AT_KEY] ??= $now;

        if ($this->config->bindUserAgent) {
            $session[self::USER_AGENT_KEY] = $userAgentHash;
        }

        return $session;
    }

    /**
     * Hash do User-Agent da requisição atual.
     */
    public static function userAgentHash(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }
}
