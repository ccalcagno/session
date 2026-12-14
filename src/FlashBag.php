<?php

declare(strict_types=1);

namespace CCalcagno\Session;

final class FlashBag
{
  private const STORAGE_KEY = '_flash';
  private const ALERTS_KEY = '_alerts';

  public function __construct()
  {
    if (!isset($_SESSION[self::STORAGE_KEY])) {
      $_SESSION[self::STORAGE_KEY] = [
        'old' => [],
        'new' => [],
      ];
    }
  }

  /**
   * Descarta os 'old' da requisição anterior e promove os 'new' para 'old'.
   */
  public function age(): void
  {
    $this->assertAvailable();

    $_SESSION[self::STORAGE_KEY]['old'] = $_SESSION[self::STORAGE_KEY]['new'] ?? [];
    $_SESSION[self::STORAGE_KEY]['new'] = [];
  }

  /**
   * Grava um dado flash para a PRÓXIMA requisição.
   */
  public function set(string $key, mixed $value): void
  {
    $this->assertAvailable();

    $_SESSION[self::STORAGE_KEY]['new'][$key] = $value;
  }

  /**
   * Adiciona um item a um array flash para a PRÓXIMA requisição.
   */
  public function add(string $key, mixed $value): void
  {
    $this->assertAvailable();

    $new = &$_SESSION[self::STORAGE_KEY]['new'];

    if (array_key_exists($key, $new) && !is_array($new[$key])) {
      throw new \UnexpectedValueException(
        sprintf('Flash value "%s" must be an array to append items.', $key)
      );
    }

    $new[$key] ??= [];
    $new[$key][] = $value;
  }

  /**
   * Verifica se existe o dado flash na requisição atual.
   */
  public function has(string $key): bool
  {
    $this->assertAvailable();

    return array_key_exists(
      $key,
      $_SESSION[self::STORAGE_KEY]['old']
    );
  }

  /**
   * Lê o dado flash quantas vezes precisar na requisição atual.
   */
  public function get(string $key, mixed $default = null): mixed
  {
    $this->assertAvailable();

    return $this->has($key)
      ? $_SESSION[self::STORAGE_KEY]['old'][$key]
      : $default;
  }

  /**
   * Remove um dado flash da requisição atual.
   */
  public function forget(string $key): void
  {
    $this->assertAvailable();

    unset($_SESSION[self::STORAGE_KEY]['old'][$key]);
  }

  /**
   * Remove todos os dados flash, mantendo a estrutura da sessão.
   */
  public function flush(): void
  {
    $this->assertAvailable();

    $_SESSION[self::STORAGE_KEY] = [
      'old' => [],
      'new' => [],
    ];
  }

  /**
   * Mantém os dados flash atuais vivos por mais um redirect.
   */
  public function reflash(): void
  {
    $this->assertAvailable();

    $_SESSION[self::STORAGE_KEY]['new'] = array_merge(
      $_SESSION[self::STORAGE_KEY]['old'] ?? [],
      $_SESSION[self::STORAGE_KEY]['new'] ?? []
    );
  }

  /**
   * Retorna todos os dados flash disponíveis na requisição atual.
   */
  public function all(): array
  {
    $this->assertAvailable();

    return $_SESSION[self::STORAGE_KEY]['old'] ?? [];
  }


  public function setErrors(array $value): void
  {
    $this->set('errors', $value);
  }

  public function getErrors(): array
  {
    return $this->get('errors', []);
  }

  public function setOldInput(array $value): void
  {
    $this->set('old', $value);
  }

  public function getOldInput(): array
  {
    return $this->get('old', []);
  }

  private function alert(FlashMessageType $type, string $message): void
  {
    $this->add(self::ALERTS_KEY, new FlashMessage($type, $message));
  }

  public function success(string $message): void
  {
    $this->alert(FlashMessageType::Success, $message);
  }

  public function danger(string $message): void
  {
    $this->alert(FlashMessageType::Danger, $message);
  }

  public function warning(string $message): void
  {
    $this->alert(FlashMessageType::Warning, $message);
  }

  public function info(string $message): void
  {
    $this->alert(FlashMessageType::Info, $message);
  }

  public function hasAlerts(): bool
  {
    return !empty($_SESSION[self::STORAGE_KEY]['old'][self::ALERTS_KEY]);
  }

  /**
   * Retorna a lista de alertas tipados da requisição atual.
   *
   * @return FlashMessage[]
   */
  public function alerts(): array
  {
    return $this->get(self::ALERTS_KEY, []);
  }

  private function assertAvailable(): void
  {
    if (!is_array($_SESSION[self::STORAGE_KEY] ?? null)) {
      throw new \LogicException(
        'As mensagens flash não estão disponíveis: a sessão não foi iniciada ou já foi destruída.'
      );
    }
  }
}
