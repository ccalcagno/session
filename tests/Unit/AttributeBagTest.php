<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\AttributeBag;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AttributeBag::class)]
final class AttributeBagTest extends TestCase
{
  private AttributeBag $attributes;

  protected function setUp(): void
  {
    $_SESSION = [];

    $this->attributes = new AttributeBag();
  }

  protected function tearDown(): void
  {
    unset($_SESSION);
  }

  public function testHasReturnsTrueWhenKeyExists(): void
  {
    $this->attributes->set('user_id', 10);

    self::assertTrue($this->attributes->has('user_id'));
  }

  public function testHasReturnsFalseWhenKeyDoesNotExist(): void
  {
    self::assertFalse($this->attributes->has('user_id'));
  }

  public function testHasReturnsTrueWhenValueIsNull(): void
  {
    $this->attributes->set('user_id', null);

    self::assertTrue($this->attributes->has('user_id'));
  }

  public function testSetStoresValue(): void
  {
    $this->attributes->set('user_id', 10);

    self::assertSame(10, $this->attributes->get('user_id'));
  }

  public function testGetReturnsStoredValue(): void
  {
    $this->attributes->set('user_id', 10);

    self::assertSame(10, $this->attributes->get('user_id'));
  }

  public function testGetReturnsDefaultWhenKeyDoesNotExist(): void
  {
    self::assertSame(
      'default',
      $this->attributes->get('user_id', 'default')
    );
  }

  public function testGetReturnsNullByDefaultWhenKeyDoesNotExist(): void
  {
    self::assertNull($this->attributes->get('user_id'));
  }

  public function testGetReturnsNullWhenStoredValueIsNull(): void
  {
    $this->attributes->set('user_id', null);

    self::assertNull($this->attributes->get('user_id'));
  }

  public function testPullReturnsStoredValueAndRemovesKey(): void
  {
    $this->attributes->set('user_id', 10);

    self::assertSame(10, $this->attributes->pull('user_id'));
    self::assertFalse($this->attributes->has('user_id'));
  }

  public function testPullReturnsDefaultWhenKeyDoesNotExist(): void
  {
    self::assertSame(
      'default',
      $this->attributes->pull('user_id', 'default')
    );
  }

  public function testPullReturnsNullWhenStoredValueIsNull(): void
  {
    $this->attributes->set('user_id', null);

    self::assertNull($this->attributes->pull('user_id'));
    self::assertFalse($this->attributes->has('user_id'));
  }

  public function testForgetRemovesKey(): void
  {
    $this->attributes->set('user_id', 10);

    $this->attributes->forget('user_id');

    self::assertFalse($this->attributes->has('user_id'));
  }

  public function testForgetDoesNothingWhenKeyDoesNotExist(): void
  {
    $this->attributes->forget('user_id');

    self::assertSame([], $this->attributes->all());
  }

  public function testAllReturnsAllSessionAttributes(): void
  {
    $this->attributes->set('user_id', 10);
    $this->attributes->set('user_name', 'Cleber');

    self::assertSame([
      'user_id' => 10,
      'user_name' => 'Cleber',
    ], $this->attributes->all());
  }

  public function testAllReturnsEmptyArrayWhenSessionIsEmpty(): void
  {
    self::assertSame([], $this->attributes->all());
  }

  public function testClearRemovesOnlyAttributes(): void
  {
    $_SESSION['_flash'] = ['old' => [], 'new' => []];
    $_SESSION['_alerts'] = ['success' => 'Operação realizada'];

    $this->attributes->set('user_id', 10);
    $this->attributes->set('user_name', 'Cleber');

    $this->attributes->clear();

    self::assertSame([], $this->attributes->all());

    self::assertSame(
      ['old' => [], 'new' => []],
      $_SESSION['_flash']
    );

    self::assertSame(
      ['success' => 'Operação realizada'],
      $_SESSION['_alerts']
    );
  }

  public function testAllReturnsOnlyAttributes(): void
  {
    $_SESSION['_flash'] = ['old' => [], 'new' => []];

    $this->attributes->set('user_id', 10);

    self::assertSame([
      'user_id' => 10,
    ], $this->attributes->all());
  }

  public function testGetReturnsNullWhenValueIsNullEvenWithDefault(): void
  {
    $this->attributes->set('user_id', null);

    self::assertNull($this->attributes->get('user_id', 10));
  }

  public function testPullReturnsNullWhenValueIsNullEvenWithDefault(): void
  {
    $this->attributes->set('user_id', null);

    self::assertNull($this->attributes->pull('user_id', 10));
    self::assertFalse($this->attributes->has('user_id'));
  }

  public function testSetThrowsWhenSessionStorageIsGone(): void
  {
    $bag = new AttributeBag();
    $_SESSION = [];

    $this->expectException(\LogicException::class);

    $bag->set('a', 1);
  }

  public function testHasThrowsWhenSessionStorageIsGone(): void
  {
    $bag = new AttributeBag();
    $_SESSION = [];

    $this->expectException(\LogicException::class);

    $bag->has('a');
  }
}
