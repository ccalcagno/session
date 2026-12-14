<?php

declare(strict_types=1);

namespace CCalcagno\Session;

use CCalcagno\Session\Concerns\HasAttributes;
use CCalcagno\Session\Flash\AlertBag;
use CCalcagno\Session\Flash\FlashBag;
use CCalcagno\Session\Storage\AttributeBag;

final class Session
{
    use HasAttributes;

    public readonly AttributeBag $attributes;
    public readonly FlashBag $flash;
    public readonly AlertBag $alerts;
    public readonly ErrorBag $errors;
    public readonly OldInput $old;
    public readonly CsrfManager $csrf;

    public readonly SessionConfig $config;
    public readonly PresentationConfig $presentation;

    private const LAST_ACTIVITY_KEY = '_last_activity';
    private const CREATED_AT_KEY = '_created_at';
    private const USER_AGENT_KEY = '_user_agent_hash';

    private static ?self $instance = null;

    private function __construct(
        SessionConfig $config,
        PresentationConfig $presentation
    ) {
        $this->config = $config;
        $this->presentation = $presentation;
    }

    private function __clone() {}

    public static function start(
        SessionConfig $config,
        PresentationConfig $presentation
    ): self {
        if (self::$instance !== null) {
            throw new \LogicException(
                'A sessão já foi iniciada. Use Session::instance() para obtê-la.'
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            throw new \LogicException(
                'A sessão já foi iniciada fora de Session::start().'
            );
        }

        if (headers_sent($file, $line)) {
            throw new \RuntimeException(
                "Não é possível iniciar a sessão: saída enviada em {$file}:{$line}."
            );
        }

        $settings = [
            'session.use_strict_mode' => '1',
            'session.use_cookies' => '1',
            'session.use_only_cookies' => '1',
            'session.use_trans_sid' => '0',
        ];

        if ($config->idleTimeout > 0) {
            $settings['session.gc_maxlifetime'] = (string) $config->idleTimeout;
        }

        foreach ($settings as $setting => $value) {
            if (ini_set($setting, $value) === false) {
                throw new \RuntimeException(
                    "Não foi possível configurar {$setting}."
                );
            }
        }

        // session_save_path() devolve o caminho ANTERIOR (pode ser ''), só false indica falha.
        if (
            $config->savePath !== null
            && session_save_path($config->savePath) === false
        ) {
            throw new \RuntimeException(
                'Não foi possível configurar o diretório de armazenamento da sessão.'
            );
        }

        if (!session_name($config->name)) {
            throw new \RuntimeException(
                'Não foi possível configurar o nome da sessão.'
            );
        }

        if (!session_set_cookie_params($config->cookieParams())) {
            throw new \RuntimeException(
                'Não foi possível configurar os parâmetros do cookie.'
            );
        }

        if (!session_start()) {
            throw new \RuntimeException('Falha ao iniciar a sessão.');
        }

        $session = new self($config, $presentation);

        try {
            $session->boot();
        } catch (\Throwable $exception) {
            $_SESSION = [];

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }

            session_id('');

            throw $exception;
        }

        return self::$instance = $session;
    }

    public static function instance(): self
    {
        return self::$instance
            ?? throw new \LogicException(
                'A sessão ainda não foi iniciada. Chame Session::start() no bootstrap.'
            );
    }

    /**
     * Renova o identificador da sessão (use após login/logout de privilégio).
     *
     * Não renova o token CSRF. Após o login, chame também:
     * $session->csrf->regenerate();
     */
    public function regenerate(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new \LogicException(
                'Não é possível regenerar o ID: a sessão não está ativa.'
            );
        }

        if (!session_regenerate_id(true)) {
            throw new \RuntimeException(
                'Falha ao renovar o identificador da sessão.'
            );
        }
    }

    public function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new \LogicException(
                'Não é possível destruir a sessão: ela não está ativa.'
            );
        }

        if (headers_sent($file, $line)) {
            throw new \RuntimeException(
                "Não é possível destruir a sessão: saída enviada em {$file}:{$line}."
            );
        }

        $cookieParams = $this->config->expiredCookieParams();

        $_SESSION = [];

        if (!session_destroy()) {
            throw new \RuntimeException('Falha ao destruir a sessão.');
        }

        session_id('');

        self::$instance = null;

        if (!setcookie($this->config->name, '', $cookieParams)) {
            throw new \RuntimeException(
                'Falha ao remover o cookie da sessão.'
            );
        }
    }

    private function boot(): void
    {
        $this->validateTimeouts();

        $this->attributes = new AttributeBag();
        $this->csrf = new CsrfManager($this->attributes);
        $this->flash = new FlashBag();
        $this->alerts = new AlertBag($this->flash, $this->presentation);
        $this->errors = new ErrorBag($this->flash, $this->presentation);
        $this->old = new OldInput($this->flash);

        $this->flash->age();

        $_SESSION[self::LAST_ACTIVITY_KEY] = time();
        $_SESSION[self::CREATED_AT_KEY] ??= time();

        if ($this->config->bindUserAgent) {
            $_SESSION[self::USER_AGENT_KEY] = $this->currentUserAgentHash();
        }
    }

    private function validateTimeouts(): void
    {
        $now = time();

        $lastActivity = $_SESSION[self::LAST_ACTIVITY_KEY] ?? null;
        $createdAt = $_SESSION[self::CREATED_AT_KEY] ?? null;

        $idleExpired = $this->config->idleTimeout > 0 && (
            !is_int($lastActivity)
            || ($now - $lastActivity) > $this->config->idleTimeout
        );

        $absoluteExpired = $this->config->absoluteTimeout > 0 && (
            !is_int($createdAt)
            || ($now - $createdAt) > $this->config->absoluteTimeout
        );

        $userAgentChanged = false;

        if ($this->config->bindUserAgent) {
            $storedHash = $_SESSION[self::USER_AGENT_KEY] ?? null;

            $userAgentChanged = !is_string($storedHash)
                || !hash_equals($storedHash, $this->currentUserAgentHash());
        }

        if ($idleExpired || $absoluteExpired || $userAgentChanged) {
            $_SESSION = [];

            if (!session_regenerate_id(true)) {
                throw new \RuntimeException(
                    'Falha ao renovar o identificador da sessão.'
                );
            }
        }
    }

    private function currentUserAgentHash(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    }
}
