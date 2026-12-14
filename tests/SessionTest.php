<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests;

use CCalcagno\Session\Session;
use CCalcagno\Session\SessionConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;

#[CoversClass(Session::class)]
final class SessionTest extends TestCase
{
  protected function setUp(): void
  {
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_write_close();
    }

    $_SESSION = [];
  }

  protected function tearDown(): void
  {
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_destroy();
    }

    $_SESSION = [];
  }
  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testStartInitializesSession(): void
  {
    $session = Session::start(new SessionConfig());

    self::assertSame(PHP_SESSION_ACTIVE, session_status());
    self::assertInstanceOf(Session::class, $session);
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testInstanceReturnsStartedSession(): void
  {
    $session = Session::start(new SessionConfig());

    self::assertSame($session, Session::instance());
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testStartCannotBeCalledTwice(): void
  {
    Session::start(new SessionConfig());

    $this->expectException(\LogicException::class);

    Session::start(new SessionConfig());
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testInstanceThrowsWhenSessionIsNotStarted(): void
  {
    $this->expectException(\LogicException::class);

    Session::instance();
  }


  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testStartRegistersLastActivity(): void
  {
    $session = Session::start(new SessionConfig());

    $this->assertArrayHasKey('_last_activity', $_SESSION);
    $this->assertIsInt($_SESSION['_last_activity']);
    $this->assertLessThanOrEqual(time(), $_SESSION['_last_activity']);
    $this->assertGreaterThanOrEqual(time() - 2, $_SESSION['_last_activity']);
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testIdleTimeoutCanBeDisabled(): void
  {
    $config = new SessionConfig(idleTimeout: 0);

    Session::start($config);

    $this->assertSame(0, $config->idleTimeout);
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testIdleTimeoutConfigurationIsPreserved(): void
  {
    $config = new SessionConfig(idleTimeout: 900);

    $session = Session::start($config);

    $this->assertSame(900, $session->config->idleTimeout);
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testRegenerateChangesSessionId(): void
  {
    $session = Session::start(SessionConfig::defaults());

    $originalId = session_id();

    $session->regenerate();

    self::assertNotSame($originalId, session_id());
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testRegeneratePreservesSessionData(): void
  {
    $session = Session::start(SessionConfig::defaults());

    $session->attributes->set('user_id', 123);
    $session->flash->add('success', 'Operação realizada.');
    $session->flash->age();

    $session->regenerate();

    self::assertSame(123, $session->attributes->get('user_id'));
    self::assertTrue($session->flash->has('success'));
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testRegeneratePreservesTimeoutTimestamps(): void
  {
    $session = Session::start(SessionConfig::defaults());

    $lastActivity = $_SESSION['_last_activity'];
    $createdAt = $_SESSION['_created_at'];

    $session->regenerate();

    self::assertSame($lastActivity, $_SESSION['_last_activity']);
    self::assertSame($createdAt, $_SESSION['_created_at']);
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testRegenerateCanBeCalledMultipleTimes(): void
  {
    $session = Session::start(SessionConfig::defaults());

    $firstId = session_id();

    $session->regenerate();
    $secondId = session_id();

    $session->regenerate();
    $thirdId = session_id();

    self::assertNotSame($firstId, $secondId);
    self::assertNotSame($secondId, $thirdId);
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testDestroyClosesSession(): void
  {
    $session = Session::start(SessionConfig::defaults());

    $session->destroy();

    self::assertSame(PHP_SESSION_NONE, session_status());
  }


  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testDestroyRemovesSessionData(): void
  {
    $session = Session::start(SessionConfig::defaults());

    $session->attributes->set('user_id', 123);

    $session->destroy();

    self::assertSame([], $_SESSION);
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testDestroyInvalidatesInstance(): void
  {
    $session = Session::start(SessionConfig::defaults());

    $session->destroy();

    $this->expectException(\LogicException::class);

    Session::instance();
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testCanStartNewSessionAfterDestroy(): void
  {
    $first = Session::start(SessionConfig::defaults());

    $first->attributes->set('user_id', 123);

    $first->destroy();

    $second = Session::start(SessionConfig::defaults());

    self::assertNotSame($first, $second);
    self::assertNull($second->attributes->get('user_id'));
    self::assertSame(PHP_SESSION_ACTIVE, session_status());
  }

  #[RunInSeparateProcess]
  #[PreserveGlobalState(false)]
  public function testDestroyThrowsWhenSessionIsNotActive(): void
  {
    $session = Session::start(SessionConfig::defaults());

    session_write_close();

    $this->expectException(\LogicException::class);

    $session->destroy();
  }
}
