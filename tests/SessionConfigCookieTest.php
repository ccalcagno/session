<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests;

use CCalcagno\Session\SessionConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SessionConfig::class)]
final class SessionConfigCookieTest extends TestCase
{
  public function testExpiredCookieParamsReturnsCorrectConfiguration(): void
  {
    $config = new SessionConfig(
      name: 'test_session',
      cookieLifetime: 3600,
      path: '/app',
      domain: 'example.test',
      secure: false,
      httpOnly: false,
      sameSite: 'Strict',
    );

    $params = $config->expiredCookieParams();

    self::assertSame(
      ['path', 'domain', 'secure', 'httponly', 'samesite', 'expires'],
      array_keys($params)
    );

    self::assertSame('/app', $params['path']);
    self::assertSame('example.test', $params['domain']);
    self::assertFalse($params['secure']);
    self::assertFalse($params['httponly']);
    self::assertSame('Strict', $params['samesite']);

    self::assertIsInt($params['expires']);
    self::assertLessThanOrEqual(time(), $params['expires']);
  }
}
