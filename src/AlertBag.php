<?php

declare(strict_types=1);

namespace CCalcagno\Session;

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
        $this->push(FlashMessageType::Primary, $message);
    }

    public function success(string $message): void
    {
        $this->push(FlashMessageType::Success, $message);
    }

    public function danger(string $message): void
    {
        $this->push(FlashMessageType::Danger, $message);
    }

    public function warning(string $message): void
    {
        $this->push(FlashMessageType::Warning, $message);
    }

    public function info(string $message): void
    {
        $this->push(FlashMessageType::Info, $message);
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

    private function push(FlashMessageType $type, string $message): void
    {
        $this->flash->add(
            self::KEY,
            new FlashMessage(
                $type,
                $message,
                $this->presentation->alertClass($type),
            )
        );
    }
}
