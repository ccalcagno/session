<?php

declare(strict_types=1);

namespace CCalcagno\Session;

final class FlashMessage
{
  public function __construct(
    public FlashMessageType $type,
    public string $text,
  ) {}
}
