<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\Storage\AttributeStorage;
use PHPUnit\Framework\TestCase;

final class AttributeStorageTest extends TestCase
{
    private AttributeStorage $attributes;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->attributes = new AttributeStorage();
    }

    public function testSetAndGet(): void
    {
        $this->attributes->set('tema', 'escuro');

        self::assertSame('escuro', $this->attributes->get('tema'));
        self::assertSame('padrao', $this->attributes->get('outro', 'padrao'));
    }

    public function testNullValueIsStoredAndReturned(): void
    {
        $this->attributes->set('vazio', null);

        self::assertTrue($this->attributes->has('vazio'));
        self::assertNull($this->attributes->get('vazio', 'padrao'));
    }

    public function testPullReadsAndRemoves(): void
    {
        $this->attributes->set('token', 'abc');

        self::assertSame('abc', $this->attributes->pull('token'));
        self::assertFalse($this->attributes->has('token'));
    }

    public function testForgetAndClear(): void
    {
        $this->attributes->set('a', 1);
        $this->attributes->set('b', 2);

        $this->attributes->forget('a');
        self::assertSame(['b' => 2], $this->attributes->all());

        $this->attributes->clear();
        self::assertSame([], $this->attributes->all());
    }
}
