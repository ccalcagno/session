<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\Security\CsrfManager;
use CCalcagno\Session\Storage\AttributeStorage;
use PHPUnit\Framework\TestCase;

final class CsrfManagerTest extends TestCase
{
    private CsrfManager $csrf;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->csrf = new CsrfManager(new AttributeStorage());
    }

    public function testTokenIsStableUntilRegenerated(): void
    {
        $token = $this->csrf->token();

        self::assertSame($token, $this->csrf->token());
        self::assertSame(64, strlen($token));
    }

    public function testValidatesCurrentToken(): void
    {
        $token = $this->csrf->token();

        self::assertTrue($this->csrf->validate($token));
        self::assertFalse($this->csrf->validate('outro'));
        self::assertFalse($this->csrf->validate(null));
        self::assertFalse($this->csrf->validate(''));
    }

    public function testRegenerateInvalidatesPreviousToken(): void
    {
        $old = $this->csrf->token();
        $this->csrf->regenerate();

        self::assertFalse($this->csrf->validate($old));
    }
}
