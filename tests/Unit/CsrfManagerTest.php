<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\AttributeBag;
use CCalcagno\Session\CsrfManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CsrfManager::class)]
final class CsrfManagerTest extends TestCase
{
  private AttributeBag $attributes;
  private CsrfManager $csrf;

  protected function setUp(): void
  {
    $_SESSION = [];

    $this->attributes = new AttributeBag();
    $this->csrf = new CsrfManager($this->attributes);
  }

  protected function tearDown(): void
  {
    unset($_SESSION);
  }

  public function testTokenIsGeneratedAsSixtyFourHexCharacters(): void
  {
    $token = $this->csrf->token();

    self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
  }

  public function testTokenIsStoredInTheAttributeBag(): void
  {
    $token = $this->csrf->token();

    self::assertContains($token, $this->attributes->all());
  }

  public function testTokenIsStableAcrossCalls(): void
  {
    self::assertSame($this->csrf->token(), $this->csrf->token());
  }

  public function testTokenIsSharedByManagersUsingTheSameBag(): void
  {
    $other = new CsrfManager($this->attributes);

    self::assertSame($this->csrf->token(), $other->token());
  }

  public function testTokenReplacesAnInvalidStoredValue(): void
  {
    $this->attributes->set('_csrf_token', 123);

    self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $this->csrf->token());
  }

  public function testTokenReplacesAnEmptyStoredValue(): void
  {
    $this->attributes->set('_csrf_token', '');

    self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $this->csrf->token());
  }

  public function testRegenerateReturnsANewToken(): void
  {
    $first = $this->csrf->token();
    $second = $this->csrf->regenerate();

    self::assertNotSame($first, $second);
    self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $second);
  }

  public function testRegenerateReplacesTheStoredToken(): void
  {
    $this->csrf->token();
    $new = $this->csrf->regenerate();

    self::assertSame($new, $this->csrf->token());
  }

  public function testValidateAcceptsTheCurrentToken(): void
  {
    $token = $this->csrf->token();

    self::assertTrue($this->csrf->validate($token));
  }

  public function testValidateRejectsAWrongToken(): void
  {
    $this->csrf->token();

    self::assertFalse($this->csrf->validate(str_repeat('a', 64)));
  }

  public function testValidateRejectsAPreviousTokenAfterRegenerate(): void
  {
    $old = $this->csrf->token();
    $this->csrf->regenerate();

    self::assertFalse($this->csrf->validate($old));
  }

  public function testValidateRejectsNull(): void
  {
    $this->csrf->token();

    self::assertFalse($this->csrf->validate(null));
  }

  public function testValidateRejectsAnEmptyString(): void
  {
    $this->csrf->token();

    self::assertFalse($this->csrf->validate(''));
  }

  public function testValidateRejectsWhenNoTokenIsStored(): void
  {
    self::assertFalse($this->csrf->validate('qualquer-valor'));
  }

  public function testValidateRejectsAnEmptyTokenWhenNothingIsStored(): void
  {
    self::assertFalse($this->csrf->validate(''));
  }

  public function testValidateRejectsAfterAttributesAreCleared(): void
  {
    $token = $this->csrf->token();

    $this->attributes->clear();

    self::assertFalse($this->csrf->validate($token));
  }
}
