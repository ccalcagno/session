<?php

declare(strict_types=1);

namespace CCalcagno\Session;

/**
 * Configurações de apresentação dos componentes da sessão.
 */
final class PresentationConfig
{
    public function __construct(
        public readonly string $invalidFieldClass,
        private readonly string $alertPrefix,
        private readonly string $toastPrefix,
    ) {}

    public function alertClass(FlashMessageType $type): string
    {
        return $this->alertPrefix . $type->value;
    }

    public function toastClass(FlashMessageType $type): string
    {
        return $this->toastPrefix . $type->value;
    }
}
