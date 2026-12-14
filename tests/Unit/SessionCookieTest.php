<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\Config\SessionConfig;
use CCalcagno\Session\Security\SessionCookie;
use LogicException;
use PHPUnit\Framework\TestCase;

final class SessionCookieTest extends TestCase
{
    public function testParamsReflectConfig(): void
    {
        $cookie = new SessionCookie(new SessionConfig(secure: true, sameSite: 'Strict', path: '/app'));

        self::assertSame(
            [
                'lifetime' => 0,
                'path' => '/app',
                'domain' => '',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Strict',
            ],
            $cookie->params()
        );
    }

    public function testExpiredParamsRemoveLifetimeAndSetPastExpiry(): void
    {
        $params = (new SessionCookie(new SessionConfig(secure: true)))->expiredParams();

        self::assertArrayNotHasKey('lifetime', $params);
        self::assertLessThan(time(), $params['expires']);
    }

    public function testSameSiteNoneRequiresSecure(): void
    {
        $this->expectException(LogicException::class);

        (new SessionCookie(new SessionConfig(sameSite: 'None', secure: false)))->params();
    }
}
