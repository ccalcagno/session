<?php

declare(strict_types=1);

namespace CCalcagno\Session;

use CCalcagno\Session\Alert\AlertBag;
use CCalcagno\Session\Config\PresentationConfig;
use CCalcagno\Session\Config\SessionConfig;
use CCalcagno\Session\Form\ErrorBag;
use CCalcagno\Session\Form\OldInput;
use CCalcagno\Session\Security\Authenticator;
use CCalcagno\Session\Security\CsrfManager;
use CCalcagno\Session\Security\SessionCookie;
use CCalcagno\Session\Security\SessionLifetime;
use CCalcagno\Session\Storage\AttributeStorage;
use CCalcagno\Session\Storage\FlashStorage;
use CCalcagno\Session\Traits\HasAttributes;

/**
 * Ciclo de vida da sessão: cria, valida, renova e encerra a sessão PHP.
 *
 * Os componentes (atributos, mensagens, erros, CSRF e login) ficam em suas
 * próprias classes; Session apenas os monta sobre a mesma sessão.
 */
final class Session
{
    use HasAttributes;

    public readonly AttributeStorage $attributes;
    public readonly FlashStorage $flash;
    public readonly AlertBag $alerts;
    public readonly ErrorBag $errors;
    public readonly OldInput $old;
    public readonly CsrfManager $csrf;
    public readonly Authenticator $auth;

    public readonly SessionConfig $config;
    public readonly PresentationConfig $presentation;

    private static ?self $instance = null;

    private readonly SessionLifetime $lifetime;

    private function __construct(
        SessionConfig $config,
        PresentationConfig $presentation
    ) {
        $this->config = $config;
        $this->presentation = $presentation;
        $this->lifetime = new SessionLifetime($config);
    }

    private function __clone() {}

    /**
     * Inicia a sessão desta requisição.
     *
     * @throws \LogicException   se a sessão já tiver sido iniciada
     * @throws \RuntimeException se o PHP não conseguir iniciar a sessão
     */
    public static function start(
        SessionConfig $config = new SessionConfig(),
        PresentationConfig $presentation = new PresentationConfig()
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

        if ($config->savePath !== null && (!is_dir($config->savePath) || !is_writable($config->savePath))) {
            throw new \RuntimeException(
                'savePath da sessão não existe ou não é gravável.'
            );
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

        // session_name() devolve o nome ANTERIOR, só false indica falha.
        if (session_name($config->name) === false) {
            throw new \RuntimeException(
                'Não foi possível configurar o nome da sessão.'
            );
        }

        if (!session_set_cookie_params((new SessionCookie($config))->params())) {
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

    /**
     * Sessão iniciada nesta requisição.
     *
     * @throws \LogicException se Session::start() ainda não tiver sido chamado
     */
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

    /**
     * Encerra a sessão: apaga os dados e expira o cookie no navegador.
     *
     * @throws \LogicException   se a sessão não estiver ativa
     * @throws \RuntimeException se os headers já tiverem sido enviados
     */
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

        $cookieParams = (new SessionCookie($this->config))->expiredParams();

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

    /**
     * Monta os componentes sobre a sessão já validada.
     */
    private function boot(): void
    {
        $this->validateTimeouts();

        $this->attributes = new AttributeStorage();
        $this->csrf = new CsrfManager($this->attributes);
        $this->flash = new FlashStorage();
        $this->alerts = new AlertBag($this->flash, $this->presentation);
        $this->errors = new ErrorBag($this->flash, $this->presentation);
        $this->old = new OldInput($this->flash);
        $this->auth = new Authenticator(
            $this->attributes,
            $this->csrf,
            $this->config,
            $this->regenerate(...),
        );

        $this->flash->age();

        $_SESSION = $this->lifetime->touch($_SESSION, time(), SessionLifetime::userAgentHash());
    }

    /**
     * Descarta a sessão se a política de validade (SessionLifetime) a considerar expirada.
     */
    private function validateTimeouts(): void
    {
        if ($this->lifetime->isExpired($_SESSION, time(), SessionLifetime::userAgentHash())) {
            $_SESSION = [];

            $this->regenerate();
        }
    }
}
