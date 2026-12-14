<?php

declare(strict_types=1);

namespace CCalcagno\Session\Config;

use CCalcagno\Session\Alert\AlertType;

/**
 * Configurações de apresentação dos componentes da sessão.
 */
final class PresentationConfig
{
    public function __construct(
        public readonly string $invalidFieldClass = 'is-invalid',
        private readonly string $alertPrefix = 'alert alert-',
        private readonly string $toastPrefix = 'toast text-bg-',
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
