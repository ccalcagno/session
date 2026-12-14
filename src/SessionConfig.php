<?php

declare(strict_types=1);

namespace CCalcagno\Session;

/**
 * Configuração imutável da sessão. Os padrões já são seguros;
 * ajuste só o que precisar com with() ou fromEnv().
 *
 * Em tempos (segundos), 0 = desativado.
 */
final class SessionConfig
{
  public function __construct(
    public readonly string $name = 'app_sid',
    public readonly int $idleTimeout = 1800,        // 30 min sem atividade
    public readonly int $absoluteTimeout = 28800,   // 8 h desde o login
    public readonly int $cookieLifetime = 0,        // 0 = cookie de sessão (fecha com o navegador)
    public readonly string $path = '/',
    public readonly ?string $domain = null,
    public readonly ?bool $secure = null,           // null = detecta HTTPS automaticamente
    public readonly bool $httpOnly = true,
    public readonly string $sameSite = 'Lax',       // Lax | Strict | None
    public readonly ?string $savePath = null,       // ideal: pasta fora do document root
    public readonly bool $bindUserAgent = true,     // invalida se o User-Agent mudar
  ) {
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,63}$/', $name)) {
      throw new \InvalidArgumentException('Nome de sessão inválido.');
    }
    if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
      throw new \InvalidArgumentException('SameSite deve ser Lax, Strict ou None.');
    }
    if ($idleTimeout < 0 || $absoluteTimeout < 0 || $cookieLifetime < 0) {
      throw new \InvalidArgumentException('Os tempos da sessão não podem ser negativos.');
    }
    if ($path === '' || $path[0] !== '/') {
      throw new \InvalidArgumentException('O path do cookie deve começar com "/".');
    }

    if ($savePath !== null && (!is_dir($savePath) || !is_writable($savePath))) {
      throw new \RuntimeException('savePath da sessão não existe ou não é gravável.');
    }
  }

  public static function defaults(): self
  {
    return new self();
  }

  /**
   * Lê SESSION_NAME, SESSION_IDLE_TIMEOUT, SESSION_ABSOLUTE_TIMEOUT,
   * SESSION_SECURE (true|false|auto), SESSION_SAMESITE e SESSION_SAVE_PATH.
   */
  public static function fromEnv(array $env): self
  {
    $o = [];

    if (isset($env['SESSION_NAME']))             $o['name'] = (string) $env['SESSION_NAME'];
    if (isset($env['SESSION_IDLE_TIMEOUT']))     $o['idleTimeout'] = (int) $env['SESSION_IDLE_TIMEOUT'];
    if (isset($env['SESSION_ABSOLUTE_TIMEOUT'])) $o['absoluteTimeout'] = (int) $env['SESSION_ABSOLUTE_TIMEOUT'];
    if (isset($env['SESSION_SAMESITE']))         $o['sameSite'] = ucfirst(strtolower((string) $env['SESSION_SAMESITE']));
    if (isset($env['SESSION_SAVE_PATH']))        $o['savePath'] = (string) $env['SESSION_SAVE_PATH'];
    if (isset($env['SESSION_SECURE'])) {
      $o['secure'] = strtolower((string) $env['SESSION_SECURE']) === 'auto'
        ? null
        : filter_var($env['SESSION_SECURE'], FILTER_VALIDATE_BOOLEAN);
    }

    return new self(...$o);
  }

  /** Devolve uma cópia alterada: $config->with(idleTimeout: 900, sameSite: 'Strict') */
  public function with(mixed ...$overrides): self
  {
    return new self(...[...get_object_vars($this), ...$overrides]);
  }

  public function isSecure(): bool
  {
    if ($this->secure !== null) {
      return $this->secure;
    }

    // Atrás de proxy/balanceador o PHP não vê o HTTPS: defina secure: true.
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

    return ($https !== '' && $https !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
  }

  public function cookieParams(): array
  {
    $secure = $this->isSecure();

    if ($this->sameSite === 'None' && !$secure) {
      throw new \LogicException('SameSite=None exige cookie Secure (HTTPS).');
    }

    return [
      'lifetime' => $this->cookieLifetime,
      'path'     => $this->path,
      'domain'   => $this->domain ?? '',
      'secure'   => $secure,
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
