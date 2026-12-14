<?php

declare(strict_types=1);

namespace CCalcagno\Session;

final class FlashMessage
{
    public function __construct(
        public readonly FlashMessageType $type,
        public readonly string $text,
        public readonly string $class = '',
    ) {}
}
