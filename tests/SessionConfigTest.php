<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests;

use CCalcagno\Session\SessionConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SessionConfig::class)]
final class SessionConfigTest extends TestCase
{
  public function testDefaults(): void
  {
    $config = SessionConfig::defaults();

    self::assertSame('app_sid', $config->name);
    self::assertSame(1800, $config->idleTimeout);
    self::assertSame(28800, $config->absoluteTimeout);
    self::assertSame(0, $config->cookieLifetime);
    self::assertSame('/', $config->path);
    self::assertNull($config->domain);
    self::assertNull($config->secure);
    self::assertTrue($config->httpOnly);
    self::assertSame('Lax', $config->sameSite);
    self::assertNull($config->savePath);
    self::assertTrue($config->bindUserAgent);
  }

  public function testCookieParams(): void
  {
    $config = new SessionConfig(
      secure: true,
      path: '/app',
      domain: 'example.test',
      sameSite: 'Strict'
    );

    self::assertSame([
      'lifetime' => 0,
      'path' => '/app',
      'domain' => 'example.test',
      'secure' => true,
      'httponly' => true,
      'samesite' => 'Strict',
    ], $config->cookieParams());
  }

  public function testExpiredCookieParams(): void
  {
    $config = new SessionConfig(
      secure: true,
      path: '/app',
      domain: 'example.test',
      sameSite: 'Strict'
    );

    $params = $config->expiredCookieParams();

    self::assertArrayNotHasKey('lifetime', $params);
    self::assertArrayHasKey('expires', $params);
    self::assertLessThan(time(), $params['expires']);
    self::assertSame('/app', $params['path']);
    self::assertSame('example.test', $params['domain']);
    self::assertTrue($params['secure']);
    self::assertTrue($params['httponly']);
    self::assertSame('Strict', $params['samesite']);
  }

  public function testSameSiteNoneRequiresSecure(): void
  {
    $config = new SessionConfig(
      secure: false,
      sameSite: 'None'
    );

    $this->expectException(\LogicException::class);

    $config->cookieParams();
  }

  public function testInvalidNameThrows(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new SessionConfig(name: 'invalid name');
  }

  public function testInvalidSameSiteThrows(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new SessionConfig(sameSite: 'Invalid');
  }

  public function testNegativeTimeoutThrows(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new SessionConfig(idleTimeout: -1);
  }

  public function testInvalidPathThrows(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new SessionConfig(path: 'app');
  }

  public function testInvalidSavePathThrows(): void
  {
    $this->expectException(\RuntimeException::class);

    new SessionConfig(savePath: 'C:\\path-that-does-not-exist\\session');
  }

  public function testPathRejectsControlCharacters(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new SessionConfig(path: "/app\nSet-Cookie: injected=true");
  }

  public function testPathRejectsSemicolon(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new SessionConfig(path: '/app;injected=true');
  }

  public function testDomainRejectsInvalidValue(): void
  {
    $this->expectException(\InvalidArgumentException::class);

    new SessionConfig(domain: 'invalid domain');
  }

  public function testDomainAcceptsValidHostname(): void
  {
    $config = new SessionConfig(domain: 'app.example.com');

    self::assertSame(
      'app.example.com',
      $config->cookieParams()['domain']
    );
  }

  public function testDomainAcceptsNull(): void
  {
    $config = new SessionConfig(domain: null);

    self::assertSame('', $config->cookieParams()['domain']);
  }


  public function testIsSecureReturnsTrueWhenHttpsIsOn(): void
  {
    $_SERVER['HTTPS'] = 'on';

    try {
      $config = new SessionConfig(secure: null);

      self::assertTrue($config->isSecure());
    } finally {
      unset($_SERVER['HTTPS']);
    }
  }

  public function testIsSecureReturnsFalseWhenHttpsIsOff(): void
  {
    $_SERVER['HTTPS'] = 'off';
    $_SERVER['SERVER_PORT'] = '80';

    try {
      $config = new SessionConfig(secure: null);

      self::assertFalse($config->isSecure());
    } finally {
      unset($_SERVER['HTTPS'], $_SERVER['SERVER_PORT']);
    }
  }

  public function testIsSecureReturnsTrueWhenServerPortIs443(): void
  {
    unset($_SERVER['HTTPS']);
    $_SERVER['SERVER_PORT'] = '443';

    try {
      $config = new SessionConfig(secure: null);

      self::assertTrue($config->isSecure());
    } finally {
      unset($_SERVER['SERVER_PORT']);
    }
  }

  public function testIsSecureRespectsExplicitTrue(): void
  {
    $_SERVER['HTTPS'] = 'off';
    $_SERVER['SERVER_PORT'] = '80';

    try {
      $config = new SessionConfig(secure: true);

      self::assertTrue($config->isSecure());
    } finally {
      unset($_SERVER['HTTPS'], $_SERVER['SERVER_PORT']);
    }
  }

  public function testIsSecureRespectsExplicitFalse(): void
  {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = '443';

    try {
      $config = new SessionConfig(secure: false);

      self::assertFalse($config->isSecure());
    } finally {
      unset($_SERVER['HTTPS'], $_SERVER['SERVER_PORT']);
    }
  }


  public function testSameSiteNoneWithSecureTrueIsAccepted(): void
  {
    $config = new SessionConfig(
      secure: true,
      sameSite: 'None'
    );

    self::assertTrue($config->cookieParams()['secure']);
    self::assertSame('None', $config->cookieParams()['samesite']);
  }

  public function testSameSiteNoneWithAutomaticSecureOnHttpsIsAccepted(): void
  {
    $_SERVER['HTTPS'] = 'on';

    try {
      $config = new SessionConfig(
        secure: null,
        sameSite: 'None'
      );

      self::assertTrue($config->cookieParams()['secure']);
    } finally {
      unset($_SERVER['HTTPS']);
    }
  }

  public function testExpiredCookieParamsPreservesCookieConfiguration(): void
  {
    $config = new SessionConfig(
      cookieLifetime: 3600,
      path: '/app',
      domain: 'example.com',
      secure: true,
      httpOnly: false,
      sameSite: 'Strict'
    );

    $params = $config->expiredCookieParams();

    self::assertArrayNotHasKey('lifetime', $params);
    self::assertArrayHasKey('expires', $params);
    self::assertLessThan(time(), $params['expires']);

    self::assertSame('/app', $params['path']);
    self::assertSame('example.com', $params['domain']);
    self::assertTrue($params['secure']);
    self::assertFalse($params['httponly']);
    self::assertSame('Strict', $params['samesite']);
  }
}
