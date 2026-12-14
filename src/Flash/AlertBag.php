<?php

declare(strict_types=1);

namespace CCalcagno\Session\Flash;

use CCalcagno\Session\PresentationConfig;

/**
 * Alertas tipados (sucesso, erro, aviso...), mantidos via flash.
 */
final class AlertBag
{
    private const KEY = '_alerts';

    public function __construct(
        private readonly FlashBag $flash,
        private readonly PresentationConfig $presentation,
    ) {}

    public function primary(string $message): void
    {
        $this->push(AlertType::Primary, $message);
    }

    public function success(string $message): void
    {
        $this->push(AlertType::Success, $message);
    }

    public function danger(string $message): void
    {
        $this->push(AlertType::Danger, $message);
    }

    public function warning(string $message): void
    {
        $this->push(AlertType::Warning, $message);
    }

    public function info(string $message): void
    {
        $this->push(AlertType::Info, $message);
    }

    public function any(): bool
    {
        return $this->all() !== [];
    }

    /**
     * Alertas da requisição atual.
     *
     * @return FlashMessage[]
     */
    public function all(): array
    {
        $alerts = $this->flash->get(self::KEY, []);

        return is_array($alerts) ? $alerts : [];
    }

    private function push(AlertType $type, string $message): void
    {
        $this->flash->add(
            self::KEY,
            new Alert(
                $type,
                $message,
                $this->presentation->alertClass($type),
            )
        );
    }
}
