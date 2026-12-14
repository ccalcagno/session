<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests;

use CCalcagno\Session\FlashMessageType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FlashMessageType::class)]
final class FlashMessageTypeTest extends TestCase
{
  public function testEnumValues(): void
  {
    self::assertSame('primary', FlashMessageType::Primary->value);
    self::assertSame('success', FlashMessageType::Success->value);
    self::assertSame('danger', FlashMessageType::Danger->value);
    self::assertSame('warning', FlashMessageType::Warning->value);
    self::assertSame('info', FlashMessageType::Info->value);
  }

  public function testCssClass(): void
  {
    self::assertSame('alert-success', FlashMessageType::Success->cssClass());
    self::assertSame('alert-danger', FlashMessageType::Danger->cssClass());
    self::assertSame('alert-warning', FlashMessageType::Warning->cssClass());
    self::assertSame('alert-info', FlashMessageType::Info->cssClass());
    self::assertSame('alert-primary', FlashMessageType::Primary->cssClass());
  }

  public function testToastClass(): void
  {
    self::assertSame('text-bg-success', FlashMessageType::Success->toastClass());
    self::assertSame('text-bg-danger', FlashMessageType::Danger->toastClass());
    self::assertSame('text-bg-warning', FlashMessageType::Warning->toastClass());
    self::assertSame('text-bg-info', FlashMessageType::Info->toastClass());
    self::assertSame('text-bg-primary', FlashMessageType::Primary->toastClass());
  }
}
