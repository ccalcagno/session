<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\Config\SessionConfig;
use CCalcagno\Session\Security\Authenticator;
use CCalcagno\Session\Security\CsrfManager;
use CCalcagno\Session\Storage\AttributeStorage;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AuthenticatorTest extends TestCase
{
    private Authenticator $auth;

    private int $renewals = 0;

    protected function setUp(): void
    {
        $_SESSION = [];

        $attributes = new AttributeStorage();

        $this->auth = new Authenticator(
            $attributes,
            new CsrfManager($attributes),
            new SessionConfig(),
            function (): void {
                $this->renewals++;
            },
        );
    }

    public function testGuestByDefault(): void
    {
        self::assertTrue($this->auth->guest());
        self::assertNull($this->auth->user());
        self::assertNull($this->auth->id());
    }

    public function testLoginStoresUserAndRenewsId(): void
    {
        $this->auth->login(['id' => 7, 'name' => 'Ana']);

        self::assertTrue($this->auth->check());
        self::assertSame(['id' => 7, 'name' => 'Ana'], $this->auth->user());
        self::assertSame(7, $this->auth->id());
        self::assertSame(1, $this->renewals);
    }

    public function testLogoutRemovesUserAndRenewsId(): void
    {
        $this->auth->login(['id' => 7]);

        $this->auth->logout();

        self::assertTrue($this->auth->guest());
        self::assertSame(2, $this->renewals);
    }

    public function testLoginRejectsEmptyUser(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->auth->login([]);
    }
}
