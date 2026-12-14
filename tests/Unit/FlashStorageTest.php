<?php

declare(strict_types=1);

namespace CCalcagno\Session\Tests\Unit;

use CCalcagno\Session\Alert\AlertBag;
use CCalcagno\Session\Alert\AlertType;
use CCalcagno\Session\Config\PresentationConfig;
use CCalcagno\Session\Form\ErrorBag;
use CCalcagno\Session\Form\OldInput;
use CCalcagno\Session\Storage\FlashStorage;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class FlashStorageTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testValueSetInOneRequestIsReadInTheNext(): void
    {
        (new FlashStorage())->set('status', 'salvo');

        // Simula o início da próxima requisição.
        $next = new FlashStorage();
        $next->age();

        self::assertSame('salvo', $next->get('status'));
    }

    public function testValueDoesNotSurviveTwoRequests(): void
    {
        $flash = new FlashStorage();
        $flash->set('status', 'salvo');

        $flash->age();
        $flash->age();

        self::assertFalse($flash->has('status'));
    }

    public function testAddAppendsToList(): void
    {
        $flash = new FlashStorage();

        $flash->add('itens', 'a');
        $flash->add('itens', 'b');
        $flash->age();

        self::assertSame(['a', 'b'], $flash->get('itens'));
    }

    public function testAddRejectsNonListValue(): void
    {
        $flash = new FlashStorage();
        $flash->set('valor', 'texto');

        $this->expectException(UnexpectedValueException::class);

        $flash->add('valor', 'x');
    }

    public function testAlertsAreAvailableNextRequestWithCssClass(): void
    {
        $flash = new FlashStorage();
        $alerts = new AlertBag($flash, new PresentationConfig());
        $alerts->success('Salvo!');

        $flash->age();

        $all = $alerts->all();
        self::assertCount(1, $all);
        self::assertSame(AlertType::Success, $all[0]->type);
        self::assertSame('Salvo!', $all[0]->text);
        self::assertSame('alert alert-success', $all[0]->class);
    }

    public function testErrorsAndInvalidClass(): void
    {
        $presentation = new PresentationConfig();
        $flash = new FlashStorage();
        $errors = new ErrorBag($flash, $presentation);
        $errors->set(['email' => 'E-mail inválido.']);

        $flash->age();

        self::assertTrue($errors->has('email'));
        self::assertSame('E-mail inválido.', $errors->first('email'));
        self::assertSame('is-invalid', $errors->invalidClass('email'));
        self::assertSame('', $errors->invalidClass('nome'));
    }

    public function testOldInputRemovesSensitiveFields(): void
    {
        $flash = new FlashStorage();
        $old = new OldInput($flash);
        $old->set(['nome' => 'Ana', 'password' => 'segredo']);

        $flash->age();

        self::assertSame('Ana', $old->get('nome'));
        self::assertFalse($old->has('password'));
    }
}
