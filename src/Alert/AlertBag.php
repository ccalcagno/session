<?php

declare(strict_types=1);

namespace CCalcagno\Session\Alert;

use CCalcagno\Session\Config\PresentationConfig;
use CCalcagno\Session\Storage\FlashStorage;

/**
 * Alertas tipados (sucesso, erro, aviso...), mantidos via flash.
 */
final class AlertBag
{
    private const KEY = '_alerts';

    public function __construct(
        private readonly FlashStorage $flash,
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
     * @return list<Alert>
     */
    public function all(): array
    {
        $alerts = $this->flash->get(self::KEY, []);

        if (!is_array($alerts)) {
            return [];
        }

        return array_values(
            array_filter($alerts, static fn(mixed $alert): bool => $alert instanceof Alert)
        );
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
