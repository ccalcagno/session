<?php

declare(strict_types=1);

namespace CCalcagno\Session;

/**
 * Configuração imutável da sessão.
 * Os padrões já são seguros; informe apenas o que precisar
 * por meio dos argumentos do construtor.
 *
 * Em tempos (segundos), 0 = desativado.
 */
final class SessionConfig
{
    public function __construct(
        public readonly string $name = 'app_sid',
        public readonly int $idleTimeout = 1800,       // 30 min sem atividade
        public readonly int $absoluteTimeout = 28800,  // 8 h desde o login
        public readonly int $cookieLifetime = 0,       // 0 = cookie de sessão
        public readonly string $path = '/',
        public readonly ?string $domain = null,        // null = só o host atual
        public readonly ?bool $secure = null,          // null = detecta HTTPS automaticamente
        public readonly bool $httpOnly = true,
        public readonly string $sameSite = 'Lax',      // Lax | Strict | None
        public readonly ?string $savePath = null,      // ideal: pasta fora do document root
        public readonly bool $bindUserAgent = true,    // invalida se o User-Agent mudar
    ) {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,63}$/', $name)) {
            throw new \InvalidArgumentException('Nome de sessão inválido.');
        }

        if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
            throw new \InvalidArgumentException(
                'SameSite deve ser Lax, Strict ou None.'
            );
        }

        if (
            $idleTimeout < 0
            || $absoluteTimeout < 0
            || $cookieLifetime < 0
        ) {
            throw new \InvalidArgumentException(
                'Os tempos da sessão não podem ser negativos.'
            );
        }

        if (
            $path === ''
            || $path[0] !== '/'
            || preg_match('/[\x00-\x1F\x7F;]/', $path)
        ) {
            throw new \InvalidArgumentException('Path do cookie inválido.');
        }

        if ($domain !== null) {
            $host = ltrim($domain, '.');

            if (
                strlen($host) > 253
                || !preg_match(
                    '/^\.?(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*$/D',
                    $domain
                )
            ) {
                throw new \InvalidArgumentException(
                    'Domain do cookie inválido.'
                );
            }

            // Navegadores ignoram/rejeitam Domain com IP ou localhost: use null.
            if (
                filter_var($host, FILTER_VALIDATE_IP) !== false
                || strtolower($host) === 'localhost'
            ) {
                throw new \InvalidArgumentException(
                    'Domain do cookie não pode ser IP nem localhost: use null.'
                );
            }
        }

        $lowerName = strtolower($name);

        if (str_starts_with($lowerName, '__host-')) {
            if ($secure === false || $path !== '/' || $domain !== null) {
                throw new \InvalidArgumentException(
                    'O prefixo __Host- exige secure ativo, path "/" e nenhum domain.'
                );
            }
        } elseif (
            str_starts_with($lowerName, '__secure-')
            && $secure === false
        ) {
            throw new \InvalidArgumentException(
                'O prefixo __Secure- exige cookie Secure.'
            );
        }

        if (
            $savePath !== null
            && (!is_dir($savePath) || !is_writable($savePath))
        ) {
            throw new \RuntimeException(
                'savePath da sessão não existe ou não é gravável.'
            );
        }
    }

    public static function defaults(): self
    {
        return new self();
    }

    public function isSecure(): bool
    {
        if ($this->secure !== null) {
            return $this->secure;
        }

        // Atrás de proxy/balanceador o PHP não vê o HTTPS: defina secure: true.
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

        return ($https !== '' && $https !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public function cookieParams(): array
    {
        $secure = $this->isSecure();

        if ($this->sameSite === 'None' && !$secure) {
            throw new \LogicException(
                'SameSite=None exige cookie Secure (HTTPS).'
            );
        }

        $lowerName = strtolower($this->name);

        if (
            (
                str_starts_with($lowerName, '__host-')
                || str_starts_with($lowerName, '__secure-')
            )
            && !$secure
        ) {
            throw new \LogicException(
                'Cookies com prefixo __Host-/__Secure- exigem HTTPS.'
            );
        }

        return [
            'lifetime' => $this->cookieLifetime,
            'path' => $this->path,
            'domain' => $this->domain ?? '',
            'secure' => $secure,
            'httponly' => $this->httpOnly,
            'samesite' => $this->sameSite,
        ];
    }

    public function expiredCookieParams(): array
    {
        $params = $this->cookieParams();

        unset($params['lifetime']);

        $params['expires'] = time() - 1;

        return $params;
    }
}
