<?php

declare(strict_types=1);

namespace CCalcagno\Session;

use CCalcagno\Session\Flash\AlertType;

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

    public function alertClass(AlertType $type): string
    {
        return $this->alertPrefix . $type->value;
    }

    public function toastClass(AlertType $type): string
    {
        return $this->toastPrefix . $type->value;
    }
}
