<?php

declare(strict_types=1);

namespace CCalcagno\Session\Security;

use CCalcagno\Session\Config\SessionConfig;
use LogicException;

/**
 * Monta os parâmetros do cookie da sessão (HttpOnly, Secure, SameSite, prefixos).
 *
 * Responsabilidade única: traduzir a configuração em opções de cookie.
 */
final class SessionCookie
{
    public function __construct(
        private readonly SessionConfig $config,
    ) {}

    /**
     * Indica se o cookie deve usar o atributo Secure.
     *
     * Atrás de proxy o PHP não enxerga o HTTPS: defina secure: true na configuração.
     */
    public function isSecure(): bool
    {
        if ($this->config->secure !== null) {
            return $this->config->secure;
        }

        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

        return ($https !== '' && $https !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    /**
     * Opções no formato de session_set_cookie_params().
     *
     * @return array<string, mixed>
     *
     * @throws LogicException quando a combinação de opções não é permitida em HTTP
     */
    public function params(): array
    {
        $secure = $this->isSecure();

        if ($this->config->sameSite === 'None' && !$secure) {
            throw new LogicException('SameSite=None exige cookie Secure (HTTPS).');
        }

        $lowerName = strtolower($this->config->name);

        if (
            (str_starts_with($lowerName, '__host-') || str_starts_with($lowerName, '__secure-'))
            && !$secure
        ) {
            throw new LogicException('Cookies com prefixo __Host-/__Secure- exigem HTTPS.');
        }

        return [
            'lifetime' => $this->config->cookieLifetime,
            'path' => $this->config->path,
            'domain' => $this->config->domain ?? '',
            'secure' => $secure,
            'httponly' => $this->config->httpOnly,
            'samesite' => $this->config->sameSite,
        ];
    }

    /**
     * Opções que expiram o cookie no navegador (usadas ao destruir a sessão).
     *
     * @return array<string, mixed>
     */
    public function expiredParams(): array
    {
        $params = $this->params();

        unset($params['lifetime']);

        $params['expires'] = time() - 1;

        return $params;
    }
}
