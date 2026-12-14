<?php

declare(strict_types=1);

namespace CCalcagno\Session\Alert;

/**
 * Um alerta exibido na próxima requisição.
 */
final class Alert
{
    public function __construct(
        public readonly AlertType $type,
        public readonly string $text,
        public readonly string $class = '',
    ) {}
}
