<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\FlashBag;
use CCalcagno\Session\FlashMessage;
use CCalcagno\Session\FlashMessageType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FlashBag::class)]
final class FlashBagTest extends TestCase
{
  private FlashBag $flash;

  protected function setUp(): void
  {
    $_SESSION = [];

    $this->flash = new FlashBag();
  }

  protected function tearDown(): void
  {
    unset($_SESSION);
  }

  public function testConstructorInitializesStorage(): void
  {
    self::assertSame([
      'old' => [],
      'new' => [],
    ], $_SESSION['_flash']);
  }

  public function testSetStoresValueForNextRequest(): void
  {
    $this->flash->set('status', 'Salvo');

    self::assertSame(
      'Salvo',
      $_SESSION['_flash']['new']['status']
    );
  }

  public function testGetReturnsDefaultBeforeAging(): void
  {
    $this->flash->set('status', 'Salvo');

    self::assertSame('default', $this->flash->get('status', 'default'));
  }

  public function testAgeMakesNewValuesAvailable(): void
  {
    $this->flash->set('status', 'Salvo');

    $this->flash->age();

    self::assertSame('Salvo', $this->flash->get('status'));
  }

  public function testAgeDiscardsPreviousOldValues(): void
  {
    $this->flash->set('first', 'Primeiro');
    $this->flash->age();

    $this->flash->set('second', 'Segundo');
    $this->flash->age();

    self::assertFalse($this->flash->has('first'));
    self::assertSame('Segundo', $this->flash->get('second'));
  }

  public function testHasReturnsTrueForExistingValue(): void
  {
    $this->flash->set('status', 'Salvo');
    $this->flash->age();

    self::assertTrue($this->flash->has('status'));
  }

  public function testHasReturnsFalseForMissingValue(): void
  {
    self::assertFalse($this->flash->has('status'));
  }

  public function testHasReturnsTrueWhenValueIsNull(): void
  {
    $this->flash->set('status', null);
    $this->flash->age();

    self::assertTrue($this->flash->has('status'));
  }

  public function testGetReturnsNullWhenValueIsNullEvenWithDefault(): void
  {
    $this->flash->set('status', null);
    $this->flash->age();

    self::assertNull($this->flash->get('status', 'default'));
  }

  public function testAddAppendsValuesForNextRequest(): void
  {
    $this->flash->add('messages', 'Primeira');
    $this->flash->add('messages', 'Segunda');

    $this->flash->age();

    self::assertSame([
      'Primeira',
      'Segunda',
    ], $this->flash->get('messages'));
  }

  public function testReflashPreservesCurrentValuesForNextRequest(): void
  {
    $this->flash->set('status', 'Salvo');
    $this->flash->age();

    $this->flash->reflash();
    $this->flash->age();

    self::assertSame('Salvo', $this->flash->get('status'));
  }

  public function testAllReturnsCurrentValues(): void
  {
    $this->flash->set('status', 'Salvo');
    $this->flash->set('message', 'Sucesso');
    $this->flash->age();

    self::assertSame([
      'status' => 'Salvo',
      'message' => 'Sucesso',
    ], $this->flash->all());
  }

  public function testSetAndGetErrors(): void
  {
    $errors = [
      'email' => 'E-mail inválido.',
      'password' => 'Senha obrigatória.',
    ];

    $this->flash->setErrors($errors);
    $this->flash->age();

    self::assertSame($errors, $this->flash->getErrors());
  }

  public function testGetErrorsReturnsEmptyArrayByDefault(): void
  {
    self::assertSame([], $this->flash->getErrors());
  }

  public function testSetAndGetOldInput(): void
  {
    $input = [
      'name' => 'Cleber',
      'email' => 'cleber@example.com',
    ];

    $this->flash->setOldInput($input);
    $this->flash->age();

    self::assertSame($input, $this->flash->getOldInput());
  }

  public function testGetOldInputReturnsEmptyArrayByDefault(): void
  {
    self::assertSame([], $this->flash->getOldInput());
  }

  public function testSuccessCreatesTypedAlert(): void
  {
    $this->flash->success('Operação realizada.');
    $this->flash->age();

    $alerts = $this->flash->alerts();

    self::assertCount(1, $alerts);
    self::assertInstanceOf(FlashMessage::class, $alerts[0]);
    self::assertSame(FlashMessageType::Success, $alerts[0]->type);
    self::assertSame('Operação realizada.', $alerts[0]->text);
  }

  public function testDangerCreatesTypedAlert(): void
  {
    $this->flash->danger('Ocorreu um erro.');
    $this->flash->age();

    self::assertSame(
      FlashMessageType::Danger,
      $this->flash->alerts()[0]->type
    );
  }

  public function testWarningCreatesTypedAlert(): void
  {
    $this->flash->warning('Atenção.');
    $this->flash->age();

    self::assertSame(
      FlashMessageType::Warning,
      $this->flash->alerts()[0]->type
    );
  }

  public function testInfoCreatesTypedAlert(): void
  {
    $this->flash->info('Informação.');
    $this->flash->age();

    self::assertSame(
      FlashMessageType::Info,
      $this->flash->alerts()[0]->type
    );
  }

  public function testHasAlertsReturnsFalseWithoutAlerts(): void
  {
    $this->flash->age();

    self::assertFalse($this->flash->hasAlerts());
  }

  public function testHasAlertsReturnsTrueWhenAlertsExist(): void
  {
    $this->flash->success('Salvo.');
    $this->flash->age();

    self::assertTrue($this->flash->hasAlerts());
  }

  public function testAlertsReturnsEmptyArrayByDefault(): void
  {
    $this->flash->age();

    self::assertSame([], $this->flash->alerts());
  }

  public function testReflashPreservesNewValueWhenKeysCollide(): void
  {
    $this->flash->set('status', 'Processado');
    $this->flash->age();

    $this->flash->set('status', 'Atualizado');
    $this->flash->reflash();

    $this->flash->age();

    self::assertSame('Atualizado', $this->flash->get('status'));
  }

  public function testAddCreatesArrayWhenKeyDoesNotExist(): void
  {
    $this->flash->add('messages', 'Primeiro');

    self::assertSame(
      ['Primeiro'],
      $_SESSION['_flash']['new']['messages']
    );
  }

  public function testAddAppendsToExistingArray(): void
  {
    $this->flash->set('messages', ['Primeiro']);

    $this->flash->add('messages', 'Segundo');

    self::assertSame(
      ['Primeiro', 'Segundo'],
      $_SESSION['_flash']['new']['messages']
    );
  }

  public function testAddThrowsExceptionWhenExistingValueIsNotArray(): void
  {
    $this->flash->set('messages', 'Texto');

    $this->expectException(\UnexpectedValueException::class);

    $this->flash->add('messages', 'Segundo');
  }

  public function testForgetRemovesExistingKey(): void
  {
    $this->flash->set('status', 'Sucesso');
    $this->flash->age();

    $this->flash->forget('status');

    self::assertFalse($this->flash->has('status'));
  }

  public function testForgetDoesNotThrowWhenKeyDoesNotExist(): void
  {
    $this->flash->forget('inexistente');

    self::assertSame([], $this->flash->all());
  }

  public function testForgetPreservesOtherKeys(): void
  {
    $this->flash->set('status', 'Sucesso');
    $this->flash->set('message', 'Operação concluída');
    $this->flash->age();

    $this->flash->forget('status');

    self::assertSame(
      ['message' => 'Operação concluída'],
      $this->flash->all()
    );
  }

  public function testFlushRemovesAllFlashData(): void
  {
    $this->flash->set('status', 'Sucesso');
    $this->flash->age();
    $this->flash->set('message', 'Nova mensagem');

    $this->flash->flush();

    self::assertSame([], $this->flash->all());
    self::assertSame([], $_SESSION['_flash']['new']);
  }

  public function testFlushPreservesOtherSessionData(): void
  {
    $_SESSION['user_id'] = 123;

    $this->flash->set('status', 'Sucesso');
    $this->flash->age();

    $this->flash->flush();

    self::assertSame(123, $_SESSION['user_id']);
  }

  public function testFlushKeepsFlashStorageStructure(): void
  {
    $this->flash->flush();

    self::assertSame(
      ['old' => [], 'new' => []],
      $_SESSION['_flash']
    );
  }

  public function testAgePromotesNewDataToOld(): void
  {
    $this->flash->set('status', 'Sucesso');

    $this->flash->age();

    self::assertSame('Sucesso', $this->flash->get('status'));
    self::assertSame([], $_SESSION['_flash']['new']);
  }

  public function testAgeDiscardsPreviousOldData(): void
  {
    $this->flash->set('status', 'Antigo');
    $this->flash->age();

    $this->flash->set('message', 'Novo');
    $this->flash->age();

    self::assertFalse($this->flash->has('status'));
    self::assertSame('Novo', $this->flash->get('message'));
  }

  public function testAgeTwiceWithoutNewDataClearsOldData(): void
  {
    $this->flash->set('status', 'Sucesso');
    $this->flash->age();

    $this->flash->age();

    self::assertSame([], $this->flash->all());
  }

  public function testReflashPreservesAllOldData(): void
  {
    $this->flash->set('status', 'Sucesso');
    $this->flash->set('message', 'Operação concluída');
    $this->flash->age();

    $this->flash->reflash();
    $this->flash->age();

    self::assertSame('Sucesso', $this->flash->get('status'));
    self::assertSame('Operação concluída', $this->flash->get('message'));
  }

  public function testReflashPreservesExistingNewData(): void
  {
    $this->flash->set('status', 'Sucesso');
    $this->flash->age();

    $this->flash->set('message', 'Nova mensagem');
    $this->flash->reflash();
    $this->flash->age();

    self::assertSame('Sucesso', $this->flash->get('status'));
    self::assertSame('Nova mensagem', $this->flash->get('message'));
  }

  public function testHasAlertsReturnsFalseWhenAlertListIsEmpty(): void
  {
    $this->flash->age();

    self::assertFalse($this->flash->hasAlerts());
  }

  public function testHasAlertsReturnsFalseWhenAlertKeyIsMissing(): void
  {
    $this->flash->set('status', 'Sucesso');
    $this->flash->age();

    self::assertFalse($this->flash->hasAlerts());
  }

  public function testAlertsReturnsAllAlertMessages(): void
  {
    $this->flash->success('Salvo com sucesso.');
    $this->flash->danger('Ocorreu um erro.');
    $this->flash->age();

    $alerts = $this->flash->alerts();

    self::assertCount(2, $alerts);
    self::assertSame('Salvo com sucesso.', $alerts[0]->text);
    self::assertSame('Ocorreu um erro.', $alerts[1]->text);
  }

  public function testAlertsReturnsEmptyArrayBeforeAging(): void
  {
    $this->flash->success('Salvo com sucesso.');

    self::assertSame([], $this->flash->alerts());
  }

  public function testAddThrowsExceptionWhenExistingValueIsNull(): void
  {
    $this->flash->set('messages', null);

    $this->expectException(\UnexpectedValueException::class);

    $this->flash->add('messages', 'Segundo');
  }

  public function testSetThrowsWhenSessionStorageIsGone(): void
  {
    $flash = new FlashBag();
    $_SESSION = [];

    $this->expectException(\LogicException::class);

    $flash->set('a', 1);
  }

  public function testHasThrowsWhenSessionStorageIsGone(): void
  {
    $flash = new FlashBag();
    $_SESSION = [];

    $this->expectException(\LogicException::class);

    $flash->has('a');
  }
}
