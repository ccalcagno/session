<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\Config\SessionConfig;
use CCalcagno\Session\Security\SessionLifetime;
use PHPUnit\Framework\TestCase;

final class SessionLifetimeTest extends TestCase
{
    private const NOW = 1_800_000_000;
    private const HASH = 'hash-atual';

    public function testNewSessionIsNotExpired(): void
    {
        $lifetime = new SessionLifetime(new SessionConfig());

        self::assertFalse($lifetime->isExpired([], self::NOW, self::HASH));
    }

    public function testTouchCreatesTimestampsAndHash(): void
    {
        $lifetime = new SessionLifetime(new SessionConfig());

        $session = $lifetime->touch([], self::NOW, self::HASH);

        self::assertSame(self::NOW, $session[SessionLifetime::CREATED_AT_KEY]);
        self::assertSame(self::NOW, $session[SessionLifetime::LAST_ACTIVITY_KEY]);
        self::assertSame(self::HASH, $session[SessionLifetime::USER_AGENT_KEY]);
    }

    public function testIdleTimeoutExpiresSession(): void
    {
        $lifetime = new SessionLifetime(new SessionConfig(idleTimeout: 60));
        $session = $lifetime->touch([], self::NOW, self::HASH);

        self::assertFalse($lifetime->isExpired($session, self::NOW + 60, self::HASH));
        self::assertTrue($lifetime->isExpired($session, self::NOW + 61, self::HASH));
    }

    public function testAbsoluteTimeoutExpiresSessionEvenWithActivity(): void
    {
        $lifetime = new SessionLifetime(new SessionConfig(idleTimeout: 0, absoluteTimeout: 100));
        $session = $lifetime->touch([], self::NOW, self::HASH);
        $session = $lifetime->touch($session, self::NOW + 99, self::HASH);

        self::assertTrue($lifetime->isExpired($session, self::NOW + 101, self::HASH));
    }

    public function testChangedUserAgentExpiresSession(): void
    {
        $lifetime = new SessionLifetime(new SessionConfig());
        $session = $lifetime->touch([], self::NOW, self::HASH);

        self::assertTrue($lifetime->isExpired($session, self::NOW, 'outro-hash'));
    }

    public function testUserAgentIgnoredWhenBindingDisabled(): void
    {
        $lifetime = new SessionLifetime(new SessionConfig(bindUserAgent: false));
        $session = $lifetime->touch([], self::NOW, self::HASH);

        self::assertFalse($lifetime->isExpired($session, self::NOW, 'outro-hash'));
    }
}
