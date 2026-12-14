<?php

declare(strict_types=1);

namespace CCalcagno\Session\Config;

use CCalcagno\Session\Security\SessionCookie;
use InvalidArgumentException;

/**
 * Configuração imutável da sessão.
 * Os padrões já são seguros; informe apenas o que precisar
 * por meio dos argumentos do construtor.
 *
 * Em tempos (segundos), 0 = desativado.
 */
final class SessionConfig
{
    private const NAME_PATTERN = '/^[A-Za-z_][A-Za-z0-9_-]{0,63}$/';

    private const DOMAIN_PATTERN = '/^\.?(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)'
        . '(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*$/D';

    private const SAME_SITE_VALUES = ['Lax', 'Strict', 'None'];

    public function __construct(
        public readonly string $name = 'app_sid',
        public readonly int $idleTimeout = 1800,        // 30 min sem atividade
        public readonly int $absoluteTimeout = 28800,   // 8 h desde o login
        public readonly int $cookieLifetime = 0,        // 0 = cookie de sessão
        public readonly string $path = '/',
        public readonly ?string $domain = null,         // null = só o host atual
        public readonly ?bool $secure = null,           // null = detecta HTTPS automaticamente
        public readonly bool $httpOnly = true,
        public readonly string $sameSite = 'Lax',       // Lax | Strict | None
        public readonly ?string $savePath = null,       // ideal: pasta fora do document root
        public readonly bool $bindUserAgent = true,     // invalida se o User-Agent mudar
        public readonly string $authKey = '_auth_user', // chave com os dados do usuário logado
        public readonly string $userIdKey = 'id',       // campo com o identificador do usuário
    ) {
        $this->assertName($name);
        $this->assertSameSite($sameSite);
        $this->assertTimes($idleTimeout, $absoluteTimeout, $cookieLifetime);
        $this->assertPath($path);

        if ($domain !== null) {
            $this->assertDomain($domain);
        }

        $this->assertPrefixRules($name, $secure, $path, $domain);

        if ($authKey === '' || $userIdKey === '') {
            throw new InvalidArgumentException('As chaves de autenticação não podem ser vazias.');
        }
    }

    /**
     * Configuração com todos os padrões seguros.
     */
    public static function defaults(): self
    {
        return new self();
    }

    /**
     * @deprecated use SessionCookie::isSecure()
     */
    public function isSecure(): bool
    {
        return (new SessionCookie($this))->isSecure();
    }

    /**
     * @return array<string, mixed>
     *
     * @deprecated use SessionCookie::params()
     */
    public function cookieParams(): array
    {
        return (new SessionCookie($this))->params();
    }

    /**
     * @return array<string, mixed>
     *
     * @deprecated use SessionCookie::expiredParams()
     */
    public function expiredCookieParams(): array
    {
        return (new SessionCookie($this))->expiredParams();
    }

    private function assertName(string $name): void
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidArgumentException('Nome de sessão inválido.');
        }
    }

    private function assertSameSite(string $sameSite): void
    {
        if (!in_array($sameSite, self::SAME_SITE_VALUES, true)) {
            throw new InvalidArgumentException('SameSite deve ser Lax, Strict ou None.');
        }
    }

    private function assertTimes(int $idleTimeout, int $absoluteTimeout, int $cookieLifetime): void
    {
        if ($idleTimeout < 0 || $absoluteTimeout < 0 || $cookieLifetime < 0) {
            throw new InvalidArgumentException('Os tempos da sessão não podem ser negativos.');
        }
    }

    private function assertPath(string $path): void
    {
        if ($path === '' || $path[0] !== '/' || preg_match('/[\x00-\x1F\x7F;]/', $path) === 1) {
            throw new InvalidArgumentException('Path do cookie inválido.');
        }
    }

    private function assertDomain(string $domain): void
    {
        $host = ltrim($domain, '.');

        if (strlen($host) > 253 || preg_match(self::DOMAIN_PATTERN, $domain) !== 1) {
            throw new InvalidArgumentException('Domain do cookie inválido.');
        }

        // Navegadores rejeitam Domain com IP ou localhost: use null.
        if (filter_var($host, FILTER_VALIDATE_IP) !== false || strtolower($host) === 'localhost') {
            throw new InvalidArgumentException('Domain do cookie não pode ser IP nem localhost: use null.');
        }
    }

    /**
     * Os prefixos __Host- e __Secure- exigem atributos específicos do cookie.
     */
    private function assertPrefixRules(string $name, ?bool $secure, string $path, ?string $domain): void
    {
        $lowerName = strtolower($name);

        if (str_starts_with($lowerName, '__host-')) {
            if ($secure === false || $path !== '/' || $domain !== null) {
                throw new InvalidArgumentException(
                    'O prefixo __Host- exige secure ativo, path "/" e nenhum domain.'
                );
            }
        } elseif (str_starts_with($lowerName, '__secure-') && $secure === false) {
            throw new InvalidArgumentException('O prefixo __Secure- exige cookie Secure.');
        }
    }
}
