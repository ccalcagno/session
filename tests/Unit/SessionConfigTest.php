<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\Config\SessionConfig;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SessionConfigTest extends TestCase
{
    public function testDefaultsAreSecure(): void
    {
        $config = SessionConfig::defaults();

        self::assertSame('app_sid', $config->name);
        self::assertTrue($config->httpOnly);
        self::assertTrue($config->bindUserAgent);
        self::assertSame('Lax', $config->sameSite);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNames(): array
    {
        return [
            'começa com número' => ['1sid'],
            'contém espaço' => ['app sid'],
            'vazio' => [''],
        ];
    }

    #[DataProvider('invalidNames')]
    public function testRejectsInvalidName(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SessionConfig(name: $name);
    }

    public function testRejectsUnknownSameSite(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SessionConfig(sameSite: 'lax');
    }

    public function testRejectsNegativeTimeouts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SessionConfig(idleTimeout: -1);
    }

    public function testRejectsIpAddressAsDomain(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SessionConfig(domain: '127.0.0.1');
    }

    public function testHostPrefixRequiresSecure(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SessionConfig(name: '__Host-sid', secure: false);
    }

    public function testHostPrefixAcceptsValidSettings(): void
    {
        $config = new SessionConfig(name: '__Host-sid', secure: true);

        self::assertSame('__Host-sid', $config->name);
    }

    public function testRejectsEmptyAuthKey(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SessionConfig(authKey: '');
    }
}
