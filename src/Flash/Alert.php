<?php

declare(strict_types=1);

namespace CCalcagno\Session\Flash;

final class Alert
{
    public function __construct(
        public readonly AlertType $type,
        public readonly string $text,
        public readonly string $class = '',
    ) {}
}
